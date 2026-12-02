(function () {
	'use strict';

	var cfg = window.tibbwAdmin || {};
	var statusEl = document.getElementById('tibbw-admin-status');
	var previewStage = document.getElementById('tibbw-admin-preview-stage');
	var timer = null;
	var sampleBusy = false;

	function setStatus(msg, kind) {
		if (!statusEl) {
			return;
		}
		statusEl.textContent = msg || '';
		statusEl.classList.remove('is-ok', 'is-err');
		if (kind) {
			statusEl.classList.add(kind);
		}
	}

	function lockSingle() {
		var form = document.getElementById('tibbw-admin-templates-form');
		if (!form) {
			return;
		}
		var mode = (form.querySelector('input[name="mode"]:checked') || {}).value || 'show';
		var wrap = form.querySelector('[data-tibbw-lock-single]');
		var help = document.getElementById('tibbw-pack-help');
		var boxes = form.querySelectorAll('input[name="enabled[]"]');
		if (wrap) {
			wrap.setAttribute('data-tibbw-lock-single', mode === 'lock' ? '1' : '0');
		}
		if (help) {
			help.textContent =
				mode === 'lock'
					? 'Lock mode: only one template can be ticked.'
					: 'Show mode: tick every template writers may choose.';
		}
		var checked = Array.prototype.slice.call(boxes).filter(function (b) {
			return b.checked;
		});
		if (mode === 'lock' && checked.length > 1) {
			checked.slice(1).forEach(function (b) {
				b.checked = false;
			});
		}
		if (checked.length === 0 && boxes[0]) {
			boxes[0].checked = true;
		}
	}

	function collectTemplatesPayload(form) {
		var mode = (form.querySelector('input[name="mode"]:checked') || {}).value || 'show';
		var enabled = Array.prototype.slice
			.call(form.querySelectorAll('input[name="enabled[]"]:checked'))
			.map(function (el) {
				return el.value;
			});
		if (mode === 'lock' && enabled.length > 1) {
			enabled = [enabled[0]];
		}
		if (!enabled.length) {
			enabled = ['t1'];
		}
		var autosave = form.querySelector('input[name="autosave"]');
		return {
			mode: mode,
			enabled: enabled,
			autosave: autosave && autosave.checked ? '1' : '0',
		};
	}

	function hexFromRgb(rgb) {
		if (!rgb) {
			return '';
		}
		var raw = String(rgb).trim();
		if (raw === 'transparent') {
			return '';
		}
		var m = raw.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([0-9.]+))?\s*\)/i);
		if (!m) {
			if (raw.charAt(0) === '#') {
				return raw.length === 4
					? '#' + raw[1] + raw[1] + raw[2] + raw[2] + raw[3] + raw[3]
					: raw;
			}
			return '';
		}
		if (m[4] !== undefined && Number(m[4]) < 0.12) {
			return '';
		}
		var h = function (n) {
			var s = Number(n).toString(16);
			return s.length === 1 ? '0' + s : s;
		};
		return '#' + h(m[1]) + h(m[2]) + h(m[3]);
	}

	function luminance(hex) {
		if (!hex || hex.charAt(0) !== '#' || hex.length < 7) {
			return 0;
		}
		var toLin = function (c) {
			c = c / 255;
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		};
		var r = toLin(parseInt(hex.slice(1, 3), 16));
		var g = toLin(parseInt(hex.slice(3, 5), 16));
		var b = toLin(parseInt(hex.slice(5, 7), 16));
		return 0.2126 * r + 0.7152 * g + 0.0722 * b;
	}

	function contrastRatio(a, b) {
		var l1 = luminance(a);
		var l2 = luminance(b);
		var hi = Math.max(l1, l2);
		var lo = Math.min(l1, l2);
		return (hi + 0.05) / (lo + 0.05);
	}

	function contrastText(hex) {
		if (!hex || hex.charAt(0) !== '#' || hex.length < 7) {
			return '#fff8f0';
		}
		var r = parseInt(hex.slice(1, 3), 16);
		var g = parseInt(hex.slice(3, 5), 16);
		var b = parseInt(hex.slice(5, 7), 16);
		var y = (r * 299 + g * 587 + b * 114) / 1000;
		return y >= 150 ? '#1c1917' : '#fff8f0';
	}

	function solidBg(win, doc) {
		var root = doc.documentElement;
		var candidates = [doc.body, root];
		var sel = doc.querySelector('.site, #page, #content, main, .wp-site-blocks');
		if (sel) {
			candidates.push(sel);
		}
		for (var i = 0; i < candidates.length; i++) {
			if (!candidates[i]) {
				continue;
			}
			var hex = hexFromRgb(win.getComputedStyle(candidates[i]).backgroundColor);
			if (hex) {
				return hex;
			}
		}
		try {
			var cs = win.getComputedStyle(root);
			var fromVar =
				hexFromRgb(cs.getPropertyValue('--bear-white').trim()) ||
				hexFromRgb(cs.getPropertyValue('--bear-light').trim()) ||
				hexFromRgb(cs.getPropertyValue('--wp--preset--color--base').trim()) ||
				hexFromRgb(cs.getPropertyValue('--wp--preset--color--background').trim());
			if (fromVar) {
				return fromVar;
			}
		} catch (e) {
			/* ignore */
		}
		return '#f3efe8';
	}

	function solidText(win, doc, bg) {
		var body = doc.body;
		var hex = body ? hexFromRgb(win.getComputedStyle(body).color) : '';
		if (hex && contrastRatio(bg, hex) >= 3) {
			return hex;
		}
		try {
			var cs = win.getComputedStyle(doc.documentElement);
			var fromVar =
				hexFromRgb(cs.getPropertyValue('--bear-text').trim()) ||
				hexFromRgb(cs.getPropertyValue('--wp--preset--color--contrast').trim()) ||
				hexFromRgb(cs.getPropertyValue('--wp--preset--color--foreground').trim());
			if (fromVar && contrastRatio(bg, fromVar) >= 3) {
				return fromVar;
			}
		} catch (e) {
			/* ignore */
		}
		return contrastText(bg);
	}

	function muteHex(hex) {
		if (!hex || hex.charAt(0) !== '#' || hex.length < 7) {
			return '#57534e';
		}
		var r = parseInt(hex.slice(1, 3), 16);
		var g = parseInt(hex.slice(3, 5), 16);
		var b = parseInt(hex.slice(5, 7), 16);
		r = Math.round(r + (128 - r) * 0.35);
		g = Math.round(g + (128 - g) * 0.35);
		b = Math.round(b + (128 - b) * 0.35);
		var h = function (n) {
			var s = Math.max(0, Math.min(255, n)).toString(16);
			return s.length === 1 ? '0' + s : s;
		};
		return '#' + h(r) + h(g) + h(b);
	}

	function borderFromBg(hex) {
		if (!hex || hex.charAt(0) !== '#' || hex.length < 7) {
			return '#e7e0d6';
		}
		var r = Math.max(0, Math.round(parseInt(hex.slice(1, 3), 16) * 0.92));
		var g = Math.max(0, Math.round(parseInt(hex.slice(3, 5), 16) * 0.92));
		var b = Math.max(0, Math.round(parseInt(hex.slice(5, 7), 16) * 0.92));
		var h = function (n) {
			var s = n.toString(16);
			return s.length === 1 ? '0' + s : s;
		};
		return '#' + h(r) + h(g) + h(b);
	}

	function readRadius(win, el) {
		if (!el) {
			return 'medium';
		}
		try {
			var r = win.getComputedStyle(el).borderTopLeftRadius || '';
			var n = parseFloat(r);
			if (!isFinite(n)) {
				return 'medium';
			}
			if (n <= 4) {
				return 'slight';
			}
			if (n >= 20) {
				return 'round';
			}
			return 'medium';
		} catch (e) {
			return 'medium';
		}
	}

	function isJunkFontStack(stack) {
		var s = String(stack || '')
			.trim()
			.toLowerCase()
			.replace(/['"]/g, '');
		if (!s) {
			return true;
		}
		if (s.indexOf('-webkit-') !== -1 || s.indexOf('-moz-') !== -1) {
			return true;
		}
		return /^(serif|sans-serif|monospace|cursive|fantasy|system-ui|ui-sans-serif|ui-serif|ui-monospace|emoji|math|fangsong)(\s*,\s*(serif|sans-serif|monospace|cursive|fantasy|system-ui))?$/.test(
			s
		);
	}

	function cleanFontStack(stack) {
		var s = String(stack || '').trim();
		return isJunkFontStack(s) ? '' : s;
	}

	function themeFontStacks(win, doc) {
		var out = { body: '', heading: '' };
		try {
			var cs = win.getComputedStyle(doc.documentElement);
			var readVar = function (name) {
				return cleanFontStack(cs.getPropertyValue(name));
			};
			out.body =
				readVar('--bear-font') ||
				readVar('--bear-body') ||
				readVar('--wp--preset--font-family--body') ||
				readVar('--wp--preset--font-family--base') ||
				'';
			out.heading =
				readVar('--bear-heading') ||
				readVar('--wp--preset--font-family--heading') ||
				readVar('--wp--preset--font-family--headings') ||
				'';
		} catch (e) {
			/* ignore */
		}
		return out;
	}

	function sampleFromIframe(done) {
		var url = cfg.homeUrl || '/';
		var iframe = document.createElement('iframe');
		iframe.setAttribute('aria-hidden', 'true');
		iframe.tabIndex = -1;
		iframe.style.cssText =
			'position:fixed;left:-9999px;top:0;width:1024px;height:768px;opacity:0;pointer-events:none;border:0';
		var finished = false;
		var finish = function (pack, err) {
			if (finished) {
				return;
			}
			finished = true;
			if (iframe.parentNode) {
				iframe.parentNode.removeChild(iframe);
			}
			done(pack || null, err || null);
		};
		var timerId = window.setTimeout(function () {
			finish(null, 'timeout');
		}, 8000);
		iframe.addEventListener('load', function () {
			window.clearTimeout(timerId);
			try {
				var win = iframe.contentWindow;
				var doc = iframe.contentDocument;
				if (!win || !doc || !doc.body) {
					finish(null, 'empty');
					return;
				}
				var body = doc.body;
				var bcs = win.getComputedStyle(body);
				var heading = doc.querySelector('h1, h2, .wp-block-post-title, .entry-title') || body;
				var hcs = win.getComputedStyle(heading);
				var link = doc.querySelector('a[href]:not([href^="#"])');
				var lcs = link ? win.getComputedStyle(link) : null;
				var btn =
					doc.querySelector(
						'.wp-block-button__link, button, .button, input[type="submit"], .wp-element-button'
					) || null;
				var btnCs = btn ? win.getComputedStyle(btn) : null;
				var bg = solidBg(win, doc);
				var text = solidText(win, doc, bg);
				var accent =
					(btnCs && hexFromRgb(btnCs.backgroundColor)) ||
					(lcs && hexFromRgb(lcs.color)) ||
					'';
				if (!accent || accent === '#000000' || accent === '#ffffff' || contrastRatio(bg, accent) < 1.4) {
					try {
						var rootCs = win.getComputedStyle(doc.documentElement);
						accent =
							hexFromRgb(rootCs.getPropertyValue('--bear-primary').trim()) ||
							hexFromRgb(rootCs.getPropertyValue('--bear-deep').trim()) ||
							'#b45309';
					} catch (e2) {
						accent = '#b45309';
					}
				}
				var accentText = (btnCs && hexFromRgb(btnCs.color)) || contrastText(accent);
				if (contrastRatio(accent, accentText) < 3) {
					accentText = contrastText(accent);
				}
				var topbar = text;
				var topbarText = contrastText(topbar);
				var themeFonts = themeFontStacks(win, doc);
				var bodyStack = themeFonts.body || cleanFontStack(bcs.fontFamily) || '';
				var headingStack = themeFonts.heading || cleanFontStack(hcs.fontFamily) || bodyStack;
				var pack = {
					bg: bg,
					text: text,
					muted: muteHex(text),
					accent: accent,
					accent_text: accentText,
					panel: bg,
					border: borderFromBg(bg),
					topbar: topbar,
					topbar_text: topbarText,
					font_body_stack: bodyStack,
					font_heading_stack: headingStack,
					radius: readRadius(win, btn || link),
				};
				finish(pack, null);
			} catch (err) {
				finish(null, 'blocked');
			}
		});
		document.body.appendChild(iframe);
		iframe.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'tibbw_sample=' + Date.now();
	}

	function postSample(pack, statusNode) {
		if (!cfg.ajaxUrl) {
			return;
		}
		var body = new FormData();
		body.set('action', 'tibbw_admin_save');
		body.set('nonce', cfg.nonce || '');
		body.set('screen', 'look_sample');
		if (pack) {
			Object.keys(pack).forEach(function (key) {
				body.set(key, pack[key]);
			});
		}
		if (statusNode) {
			statusNode.textContent = 'Sampling…';
		}
		fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) {
				return r.json();
			})
			.then(function (json) {
				if (!json || !json.success) {
					if (statusNode) {
						statusNode.textContent = 'Could not sample';
					}
					setStatus((json && json.data && json.data.message) || 'Could not sample', 'is-err');
					return;
				}
				if (statusNode) {
					statusNode.textContent = 'Sample updated';
					window.setTimeout(function () {
						if (statusNode.textContent === 'Sample updated') {
							statusNode.textContent = '';
						}
					}, 1800);
				}
				setStatus('Saved', 'is-ok');
				window.setTimeout(function () {
					if (statusEl && statusEl.textContent === 'Saved') {
						setStatus('');
					}
				}, 1600);
			})
			.catch(function () {
				if (statusNode) {
					statusNode.textContent = 'Could not sample';
				}
				setStatus('Could not sample', 'is-err');
			})
			.finally(function () {
				sampleBusy = false;
			});
	}

	function refreshSample() {
		if (sampleBusy) {
			return;
		}
		sampleBusy = true;
		var statusNode = document.getElementById('tibbw-look-sample-status');
		sampleFromIframe(function (pack) {
			postSample(pack, statusNode);
		});
	}

	function saveForm(form) {
		if (!cfg.ajaxUrl || !form) {
			return;
		}
		var screen = form.getAttribute('data-tibbw-screen');
		var body = new FormData();
		body.set('action', 'tibbw_admin_save');
		body.set('nonce', cfg.nonce || '');
		body.set('screen', screen || '');

		if (screen === 'blog_list') {
			var titleEl = form.querySelector('[name="title"]');
			var ledeEl = form.querySelector('[name="lede"]');
			var slugEl = form.querySelector('[name="slug"]');
			var perEl = form.querySelector('[name="per_page"]');
			var scopeEl = form.querySelector('input[name="scope"]:checked');
			var showImage = form.querySelector('input[type="checkbox"][name="show_image"]');
			var showBlurb = form.querySelector('input[type="checkbox"][name="show_blurb"]');
			body.set('title', titleEl ? titleEl.value : 'Blog');
			body.set('lede', ledeEl ? ledeEl.value : '');
			body.set('slug', slugEl ? slugEl.value : 'blog');
			body.set('per_page', perEl ? perEl.value : '10');
			body.set('scope', scopeEl ? scopeEl.value : 'writer');
			if (showImage) {
				body.set('show_image', showImage.checked ? '1' : '0');
			}
			if (showBlurb) {
				body.set('show_blurb', showBlurb.checked ? '1' : '0');
			}
		} else if (screen === 'templates') {
			lockSingle();
			var payload = collectTemplatesPayload(form);
			body.set('mode', payload.mode);
			body.set('autosave', payload.autosave);
			payload.enabled.forEach(function (id) {
				body.append('enabled[]', id);
			});
			if (previewStage && cfg.previews && payload.enabled[0] && cfg.previews[payload.enabled[0]]) {
				previewStage.innerHTML = cfg.previews[payload.enabled[0]];
			}
		} else {
			return;
		}

		setStatus('Saving…');
		fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) {
				return r.json();
			})
			.then(function (json) {
				if (!json || !json.success) {
					setStatus((json && json.data && json.data.message) || 'Could not save', 'is-err');
					return;
				}
				if (json.data && json.data.reload) {
					setStatus('Saved — reloading…', 'is-ok');
					window.location.reload();
					return;
				}
				setStatus('Saved', 'is-ok');
				if (json.data && json.data.preview && previewStage) {
					previewStage.innerHTML = json.data.preview;
				}
				if (screen === 'blog_list' && json.data && json.data.settings && form) {
					var s = json.data.settings;
					['title', 'lede', 'slug', 'per_page'].forEach(function (key) {
						var el = form.querySelector('[name="' + key + '"]');
						if (el && s[key] !== undefined) {
							el.value = s[key];
						}
					});
					var scopeRadio = form.querySelector('input[name="scope"][value="' + (s.scope || 'writer') + '"]');
					if (scopeRadio) {
						scopeRadio.checked = true;
					}
					var img = form.querySelector('input[type="checkbox"][name="show_image"]');
					if (img) {
						img.checked = String(s.show_image) === '1';
					}
					var blurb = form.querySelector('input[type="checkbox"][name="show_blurb"]');
					if (blurb) {
						blurb.checked = String(s.show_blurb) === '1';
					}
					if (json.data.url) {
						var live = form.closest('.tibbw-admin-card');
						var liveLink = live ? live.querySelector('a[href]') : null;
						if (liveLink && liveLink.parentElement && liveLink.parentElement.classList.contains('description')) {
							liveLink.setAttribute('href', json.data.url);
							liveLink.textContent = json.data.url;
						}
						document.querySelectorAll('[data-tibbw-blog-page-btn]').forEach(function (btn) {
							btn.setAttribute('href', json.data.url);
						});
					}
					if (json.data.slug_note) {
						setStatus('Saved — slug in use, using “' + json.data.slug_note + '” instead', 'is-ok');
					}
				}
				window.setTimeout(function () {
					if (statusEl && statusEl.textContent === 'Saved') {
						setStatus('');
					}
				}, 1600);
			})
			.catch(function () {
				setStatus('Could not save', 'is-err');
			});
	}

	function queueSave(form) {
		window.clearTimeout(timer);
		timer = window.setTimeout(function () {
			saveForm(form);
		}, 150);
	}

	document.querySelectorAll('.tibbw-admin-autosave').forEach(function (form) {
		form.addEventListener('change', function (e) {
			if (form.getAttribute('data-tibbw-screen') === 'templates') {
				var t = e.target;
				var modeEl = form.querySelector('input[name="mode"]:checked');
				if (t && t.name === 'enabled[]' && modeEl && modeEl.value === 'lock') {
					form.querySelectorAll('input[name="enabled[]"]').forEach(function (box) {
						if (box !== t) {
							box.checked = false;
						}
					});
					t.checked = true;
				}
				if (t && t.name === 'mode') {
					lockSingle();
				}
			}
			queueSave(form);
		});
		form.addEventListener('input', function (e) {
			if (
				form.getAttribute('data-tibbw-screen') === 'blog_list' &&
				e.target &&
				(e.target.name === 'title' ||
					e.target.name === 'lede' ||
					e.target.name === 'slug' ||
					e.target.name === 'per_page')
			) {
				queueSave(form);
			}
		});
	});

	document.querySelectorAll('[data-tibbw-preview-pack]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var id = btn.getAttribute('data-tibbw-preview-pack');
			if (!id || !previewStage || !cfg.previews || !cfg.previews[id]) {
				return;
			}
			previewStage.innerHTML = cfg.previews[id];
			document.querySelectorAll('[data-tibbw-preview-pack]').forEach(function (b) {
				b.classList.toggle('is-active', b === btn);
			});
		});
	});

	var refreshBtn = document.getElementById('tibbw-look-refresh');
	if (refreshBtn) {
		refreshBtn.addEventListener('click', function () {
			refreshSample();
		});
	}
	if (document.getElementById('tibbw-admin-look') && !cfg.hasSample) {
		refreshSample();
	}

	lockSingle();
})();
