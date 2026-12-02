(function () {
	'use strict';

	var data = window.tibbwData || {};

	var mediaFrame = null;
	var featuredIdInput = document.getElementById('tibbw_featured_id');
	var chooseMediaBtn = document.getElementById('tibbw-choose-media');
	var chooseFileBtn = document.getElementById('tibbw-choose-file');
	var clearMediaBtn = document.getElementById('tibbw-clear-media');
	var mediaNameField = document.getElementById('tibbw-media-name');
	var mediaActions = document.querySelector('.tibbw-media-actions');
	var photoBox = document.querySelector('.tibbw-photo');
	var photoImg = photoBox ? photoBox.querySelector('.tibbw-photo-img') : null;
	var photoEmpty = photoBox ? photoBox.querySelector('.tibbw-photo-empty') : null;
	var fileInput = document.getElementById('tibbw_featured');
	var FOCUS_STEP = 5;

	function previewLayoutMode() {
		var stage = document.getElementById('tibbw-preview-stage');
		var layout = stage ? stage.getAttribute('data-tibbw-preview-layout') : 'desktop';
		return layout === 'mobile' ? 'mobile' : 'desktop';
	}

	function activeFocalInputs() {
		var mobile = previewLayoutMode() === 'mobile';
		return {
			x: document.getElementById(mobile ? 'tibbw_focal_mx' : 'tibbw_focal_x'),
			y: document.getElementById(mobile ? 'tibbw_focal_my' : 'tibbw_focal_y'),
			modeLabel: mobile ? 'Mobile focus' : 'Desktop focus',
		};
	}

	function clampFocus(n) {
		n = parseFloat(n);
		if (isNaN(n)) {
			n = 50;
		}
		return Math.max(0, Math.min(100, n));
	}

	function nudgeValue(current, dir) {
		var n = clampFocus(current);
		if (dir === 'left' || dir === 'up') {
			return clampFocus(n - FOCUS_STEP);
		}
		if (dir === 'right' || dir === 'down') {
			return clampFocus(n + FOCUS_STEP);
		}
		return n;
	}

	function syncFocusModeChrome() {
		var mobile = previewLayoutMode() === 'mobile';
		var modeLabel = mobile ? 'Mobile focus' : 'Desktop focus';
		var switchTo = mobile ? 'desktop' : 'mobile';
		var switchText = mobile ? 'Switch to Desktop' : 'Switch to Mobile';
		document.querySelectorAll('[data-tibbw-focal-mode-label]').forEach(function (el) {
			el.textContent = modeLabel;
		});
		document.querySelectorAll('[data-tibbw-focus-switch]').forEach(function (btn) {
			btn.setAttribute('data-tibbw-focus-switch', switchTo);
			btn.textContent = switchText;
		});
	}

	function setPreviewLayout(mode) {
		mode = mode === 'mobile' ? 'mobile' : 'desktop';
		var previewStage = document.getElementById('tibbw-preview-stage');
		var previewModeWrap = document.querySelector('[data-tibbw-preview-mode-wrap]');
		if (previewStage) {
			previewStage.setAttribute('data-tibbw-preview-layout', mode);
		}
		if (previewModeWrap) {
			previewModeWrap.querySelectorAll('[data-tibbw-preview-mode]').forEach(function (el) {
				var on = el.getAttribute('data-tibbw-preview-mode') === mode;
				el.classList.toggle('is-active', on);
				el.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
		}
		syncFocalHandle();
		refreshLivePreview();
	}

	function syncFocalHandle() {
		var active = activeFocalInputs();
		var focalX = active.x;
		var focalY = active.y;
		var focalBar = document.querySelector('[data-tibbw-focal-bar]');
		var hasPhoto = !!(photoImg && !photoImg.hidden && photoImg.getAttribute('src'));
		var canFocus = !!(focalX && focalY && hasPhoto && focalBar);
		var readout = document.getElementById('tibbw-focal-readout');
		var featuredOverlay = document.querySelector('[data-tibbw-featured-focus-overlay]');
		var featuredMeta = document.querySelector('[data-tibbw-featured-focus]');
		syncFocusModeChrome();
		var x = clampFocus(focalX ? focalX.value : 50);
		var y = clampFocus(focalY ? focalY.value : 50);
		if (readout) {
			readout.textContent = Math.round(x) + '% · ' + Math.round(y) + '%';
		}
		if (focalBar) {
			focalBar.hidden = !canFocus;
		}
		if (featuredOverlay) {
			featuredOverlay.hidden = !canFocus;
		}
		if (featuredMeta) {
			featuredMeta.hidden = !canFocus;
		}
		if (photoImg) {
			photoImg.style.removeProperty('object-position');
		}
	}

	function titleReady() {
		var titleEl = document.getElementById('tibbw_title');
		return !!(titleEl && (titleEl.value || '').trim());
	}

	function promptForTitle() {
		var titleEl = document.getElementById('tibbw_title');
		setAutosaveStatus('Add a title first');
		if (!titleEl) {
			return;
		}
		titleEl.classList.add('is-title-prompt');
		try {
			titleEl.focus({ preventScroll: true });
		} catch (err) {
			titleEl.focus();
		}
		titleEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
		window.setTimeout(function () {
			titleEl.classList.remove('is-title-prompt');
		}, 2200);
	}

	function syncFeaturedTitleGate() {
		var ready = titleReady();
		var help = document.getElementById('tibbw-featured-help');
		if (mediaActions) {
			mediaActions.classList.toggle('is-title-locked', !ready);
		}
		if (chooseMediaBtn) {
			chooseMediaBtn.disabled = !ready;
		}
		if (chooseFileBtn) {
			chooseFileBtn.disabled = !ready;
		}
		if (clearMediaBtn) {
			clearMediaBtn.disabled = !ready;
		}
		if (help) {
			help.textContent = ready
				? 'Upload a file or choose from the library. Both save into this site’s Media Library.'
				: 'Add a title before the featured photo can save.';
		}
		var openPreview = document.getElementById('tibbw-open-preview');
		if (openPreview) {
			openPreview.disabled = !ready;
		}
	}

	function syncMediaButtons(hasPhoto) {
		if (mediaActions) {
			mediaActions.setAttribute('data-tibbw-has-photo', hasPhoto ? '1' : '0');
		}
		if (chooseMediaBtn) {
			chooseMediaBtn.textContent = hasPhoto ? 'Change from Library' : 'Choose from Library';
		}
		if (chooseFileBtn) {
			chooseFileBtn.textContent = 'Choose File';
		}
		if (clearMediaBtn) {
			clearMediaBtn.hidden = !hasPhoto;
		}
		syncFeaturedTitleGate();
	}

	function setMediaName(name) {
		if (mediaNameField) {
			mediaNameField.value = name || '';
		}
	}

	function setFeaturedPreview(url, alt, name) {
		if (!photoBox || !photoImg) {
			return;
		}
		if (url) {
			photoImg.hidden = false;
			photoImg.removeAttribute('hidden');
			photoImg.src = url;
			photoImg.alt = alt || 'Featured photo';
			photoBox.classList.add('tibbw-photo-has');
			if (photoEmpty) {
				photoEmpty.hidden = true;
			}
			setMediaName(name || alt || 'Selected photo');
			syncMediaButtons(true);
		} else {
			photoImg.hidden = true;
			photoImg.removeAttribute('src');
			photoBox.classList.remove('tibbw-photo-has');
			if (photoEmpty) {
				photoEmpty.hidden = false;
			}
			setMediaName('');
			syncMediaButtons(false);
		}
		syncFocalHandle();
		if (typeof refreshLivePreview === 'function') {
			refreshLivePreview();
		}
	}

	function openLibraryTab(frame) {
		try {
			if (frame.content && frame.content.mode) {
				frame.content.mode.set('browse');
			}
			var library = frame.state && frame.state().get && frame.state().get('library');
			if (library && library.props) {
				library.props.set({ ignore: +new Date() });
			}
			var menu = frame.$el && frame.$el.find('.media-menu .media-menu-item').first();
			if (menu && menu.length) {
				menu.click();
			}
			var tab =
				frame.$el &&
				frame.$el
					.find('.media-router .media-menu-item')
					.filter(function () {
						return /library|media/i.test(this.textContent || '');
					})
					.first();
			if (tab && tab.length) {
				tab.click();
			} else if (frame.$el) {
				frame.$el.find('#menu-item-browse').click();
			}
		} catch (err) {
			/* ignore */
		}
	}

	var titleInputEarly = document.getElementById('tibbw_title');
	if (titleInputEarly) {
		titleInputEarly.addEventListener('input', syncFeaturedTitleGate);
		titleInputEarly.addEventListener('change', syncFeaturedTitleGate);
	}
	syncFeaturedTitleGate();

	if (chooseMediaBtn && featuredIdInput && window.wp && wp.media) {
		chooseMediaBtn.addEventListener('click', function () {
			if (!titleReady()) {
				syncFeaturedTitleGate();
				promptForTitle();
				return;
			}
			if (mediaFrame) {
				mediaFrame.open();
				openLibraryTab(mediaFrame);
				return;
			}
			mediaFrame = wp.media({
				title: 'Choose featured photo',
				button: { text: 'Use this photo' },
				multiple: false,
				library: { type: 'image' },
			});
			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				if (!attachment || !attachment.id) {
					return;
				}
				featuredIdInput.value = String(attachment.id);
				if (fileInput) {
					fileInput.value = '';
				}
				var url = (attachment.sizes && attachment.sizes.large && attachment.sizes.large.url) || attachment.url;
				var label = attachment.filename || attachment.title || attachment.alt || 'Library photo';
				setFeaturedPreview(url, attachment.alt || attachment.title || '', label);
				if (typeof markDirty === 'function') {
					markDirty();
				} else if (typeof queueAutosave === 'function') {
					queueAutosave();
				}
			});
			mediaFrame.on('open', function () {
				openLibraryTab(mediaFrame);
				var selection = mediaFrame.state().get('selection');
				var id = parseInt(featuredIdInput.value, 10);
				if (id) {
					var attachment = wp.media.attachment(id);
					attachment.fetch();
					selection.reset(attachment ? [attachment] : []);
				} else {
					selection.reset();
				}
				window.setTimeout(function () {
					openLibraryTab(mediaFrame);
				}, 50);
			});
			mediaFrame.open();
			openLibraryTab(mediaFrame);
		});
	}

	if (chooseFileBtn && fileInput) {
		chooseFileBtn.addEventListener('click', function () {
			if (!titleReady()) {
				syncFeaturedTitleGate();
				promptForTitle();
				return;
			}
			fileInput.click();
		});
	}

	if (clearMediaBtn && featuredIdInput) {
		clearMediaBtn.addEventListener('click', function () {
			if (!titleReady()) {
				promptForTitle();
				return;
			}
			featuredIdInput.value = '0';
			if (fileInput) {
				fileInput.value = '';
			}
			setFeaturedPreview('', '', '');
			if (typeof markDirty === 'function') {
				markDirty();
			}
		});
	}

	if (fileInput) {
		fileInput.addEventListener('change', function () {
			if (!titleReady()) {
				fileInput.value = '';
				syncFeaturedTitleGate();
				promptForTitle();
				return;
			}
			var file = fileInput.files && fileInput.files[0];
			if (!file || !file.type || file.type.indexOf('image/') !== 0) {
				return;
			}
			if (featuredIdInput) {
				featuredIdInput.value = '0';
			}
			setFeaturedPreview(URL.createObjectURL(file), file.name, file.name);
			if (typeof markDirty === 'function') {
				markDirty();
			}
		});
	}

	syncMediaButtons(!!(photoImg && !photoImg.hidden && photoImg.getAttribute('src')));

	var deleteModal = document.getElementById('tibbw-delete-modal');
	var idField = document.getElementById('tibbw-delete-post-id');
	if (deleteModal && idField) {
		function openDeleteModal(postId) {
			idField.value = String(postId);
			deleteModal.hidden = false;
		}

		function closeDeleteModal() {
			deleteModal.hidden = true;
			idField.value = '';
		}

		document.addEventListener('click', function (e) {
			var btn = e.target && e.target.closest ? e.target.closest('[data-tibbw-delete]') : null;
			if (!btn) {
				return;
			}
			var id = btn.getAttribute('data-tibbw-delete');
			if (id) {
				openDeleteModal(id);
			}
		});

		deleteModal.querySelectorAll('[data-tibbw-modal-close]').forEach(function (el) {
			el.addEventListener('click', closeDeleteModal);
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !deleteModal.hidden) {
				closeDeleteModal();
			}
		});
	}

	var wrap = document.querySelector('.tibbw-desk-wrap');
	var editScrollY = 0;

	function syncPaneButtons(pane) {
		var editBtn = document.querySelector('[data-tibbw-pane-btn="edit"]');
		var previewBtn = document.querySelector('[data-tibbw-pane-btn="preview"]');
		if (!editBtn || !previewBtn) {
			return;
		}
		if (pane === 'preview') {
			editBtn.textContent = 'Switch to Editing';
			editBtn.classList.remove('is-current');
			editBtn.classList.add('is-switch');
			editBtn.setAttribute('aria-pressed', 'false');
			previewBtn.textContent = 'Preview';
			previewBtn.classList.add('is-current');
			previewBtn.classList.remove('is-switch');
			previewBtn.setAttribute('aria-pressed', 'true');
		} else {
			editBtn.textContent = 'Editing';
			editBtn.classList.add('is-current');
			editBtn.classList.remove('is-switch');
			editBtn.setAttribute('aria-pressed', 'true');
			previewBtn.textContent = 'Switch to Preview';
			previewBtn.classList.remove('is-current');
			previewBtn.classList.add('is-switch');
			previewBtn.setAttribute('aria-pressed', 'false');
		}
	}

	function isMobilePane() {
		return window.matchMedia && window.matchMedia('(max-width: 900px)').matches;
	}

	function scrollPreviewToTop() {
		var toggle = document.querySelector('.tibbw-mobile-toggle');
		var preview = document.querySelector('.tibbw-desk-preview');
		var scrollY = window.scrollY || window.pageYOffset || 0;
		var gap = 10;
		if (preview) {
			var toggleH = toggle ? toggle.getBoundingClientRect().height : 0;
			var top = preview.getBoundingClientRect().top + scrollY;
			window.scrollTo(0, Math.max(0, top - toggleH - gap));
			return;
		}
		if (toggle) {
			var tTop = toggle.getBoundingClientRect().top + scrollY;
			window.scrollTo(0, Math.max(0, tTop - gap));
			return;
		}
		window.scrollTo(0, 0);
	}

	document.querySelectorAll('[data-tibbw-pane-btn]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var pane = btn.getAttribute('data-tibbw-pane-btn');
			if (!wrap || !pane) {
				return;
			}
			var current = wrap.getAttribute('data-tibbw-pane') || 'edit';
			if (pane === 'preview' && current === 'edit' && isMobilePane()) {
				editScrollY = window.scrollY || window.pageYOffset || 0;
			}
			wrap.setAttribute('data-tibbw-pane', pane);
			syncPaneButtons(pane);
			if (!isMobilePane()) {
				return;
			}
			window.setTimeout(function () {
				if (pane === 'preview') {
					scrollPreviewToTop();
					window.setTimeout(scrollPreviewToTop, 80);
				} else if (pane === 'edit') {
					window.scrollTo(0, editScrollY);
				}
			}, 40);
		});
	});
	syncPaneButtons((wrap && wrap.getAttribute('data-tibbw-pane')) || 'edit');

	document.querySelectorAll('[data-tibbw-autohide]').forEach(function (el) {
		window.setTimeout(function () {
			el.classList.add('is-hiding');
			window.setTimeout(function () {
				if (el.parentNode) {
					el.parentNode.removeChild(el);
				}
			}, 400);
		}, 4000);
	});

	var form = document.getElementById('tibbw-write-form');
	var writeNew = document.querySelector('[data-tibbw-write-new]');
	var unsavedModal = document.getElementById('tibbw-unsaved-modal');
	var thenField = document.getElementById('tibbw_then');
	var previewEmpty = document.getElementById('tibbw-preview-empty');
	var previewBody = document.getElementById('tibbw-preview-body');
	var autosaveToggle = document.getElementById('tibbw-autosave-on');
	var autosaveStatus = document.getElementById('tibbw-save-status');
	var autosaveTimer = null;
	var autosaveOn = Number(data.autosaveOn) === 1;
	var lastSavedAt = null;
	var saveBusy = false;
	var savingDotsTimer = null;

	if (/[?&]tibbw_saved=/.test(window.location.search) || /[?&]tibbw_published=/.test(window.location.search)) {
		lastSavedAt = Date.now();
		if (document.getElementById('tibbw-save-status')) {
			document.getElementById('tibbw-save-status').textContent = 'Saved';
		}
		var mobileSaved = document.getElementById('tibbw-mobile-save');
		if (mobileSaved) {
			mobileSaved.setAttribute('data-tibbw-save-state', 'saved');
			mobileSaved.textContent = 'Saved';
		}
	}

	function editorContent(id) {
		if (window.tinymce) {
			var ed = window.tinymce.get(id);
			if (ed) {
				return ed.getContent();
			}
		}
		var ta = document.getElementById(id);
		return ta ? ta.value : '';
	}

	function stripTags(html) {
		var d = document.createElement('div');
		d.innerHTML = html || '';
		return (d.textContent || d.innerText || '').replace(/\s+/g, ' ').trim();
	}

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function emptyPreviewMarker(id) {
		return (
			'<div class="tibbw-preview-sec is-empty-marker" data-tibbw-preview-block="' +
			escapeHtml(id) +
			'" aria-hidden="true"></div>'
		);
	}

	function scaffold() {
		return data.scaffold || null;
	}

	function scaffoldSection(id) {
		var sc = scaffold();
		if (!sc || !sc.sections) {
			return null;
		}
		for (var i = 0; i < sc.sections.length; i++) {
			if (sc.sections[i].id === id) {
				return sc.sections[i];
			}
		}
		return null;
	}

	function collectSectionsHtml(useScaffold) {
		var sections = form ? form.querySelectorAll('[data-tibbw-section]') : [];
		var html = '';
		var any = false;
		sections.forEach(function (sec) {
			var id = sec.getAttribute('data-tibbw-section');
			var type = sec.getAttribute('data-tibbw-slot-type') || 'body';
			var scSec = useScaffold ? scaffoldSection(id) : null;
			var label = (scSec && scSec.label) || '';
			var mode = sec.getAttribute('data-heading-mode') || 'none';
			var headingInput =
				sec.querySelector('[data-tibbw-sec-heading]') || sec.querySelector('input[name*="[heading]"]');
			var heading = headingInput ? headingInput.value.trim() : '';
			var bodyTa = sec.querySelector('textarea.tibbw-sec-editor, textarea[name*="[body]"]');
			var body = bodyTa && bodyTa.id ? editorContent(bodyTa.id) : editorContent('tibbw_sec_' + id + '_body');
			if (!body && bodyTa) {
				body = bodyTa.value || '';
			}
			var text = stripTags(body);
			var headingOut = heading;
			var bodyOut = body;
			var muted = false;
			if (!heading && !text && scSec) {
				headingOut = scSec.heading || '';
				bodyOut = scSec.body || '';
				muted = true;
			} else if (!heading && !text) {
				html += emptyPreviewMarker(id);
				return;
			}
			any = true;
			html +=
				'<div class="tibbw-preview-sec' +
				(muted ? ' is-scaffold' : '') +
				'" data-tibbw-preview-block="' +
				escapeHtml(id) +
				'">';
			if (label) {
				html += '<p class="tibbw-preview-sec-label">' + escapeHtml(label) + '</p>';
			}
			if ((mode === 'editable' || type === 'section') && headingOut) {
				html += '<h2>' + escapeHtml(headingOut) + '</h2>';
			}
			if (bodyOut) {
				html += bodyOut;
			}
			html += '</div>';
		});
		return { html: html, any: any };
	}

	function refreshLivePreview() {
		if (!previewBody || !form) {
			return;
		}
		var title = ((form.querySelector('#tibbw_title') || {}).value || '').trim();
		var lede = ((form.querySelector('#tibbw_lede') || {}).value || '').trim();
		var byline = ((form.querySelector('#tibbw_byline') || {}).value || '').trim();
		var legacy = form.getAttribute('data-tibbw-legacy') === '1';
		var sc = scaffold();
		var useScaffold = !!sc;
		var titleOut = title || (useScaffold ? sc.title : '');
		var bylineOut = byline || (useScaffold ? sc.byline : '');
		var titleMuted = !title && useScaffold;
		var bylineMuted = !byline && useScaffold;
		var articleWrap = legacy
			? { html: editorContent('tibbw_content'), any: !!stripTags(editorContent('tibbw_content')) }
			: collectSectionsHtml(useScaffold);
		var featured = form.querySelector('[data-tibbw-preview-img]');
		var hasFeatured = featured && !featured.hidden && featured.getAttribute('src');
		var hasContent = !!(titleOut || lede || bylineOut || articleWrap.any || hasFeatured);

		if (!hasContent) {
			if (previewEmpty) {
				previewEmpty.hidden = false;
			}
			previewBody.hidden = true;
			previewBody.innerHTML = '';
			return;
		}

		var dateOut = data.previewDate || (sc && sc.date) || '';
		var layoutEl =
			(form.querySelector('input[name="tibbw_layout"]:checked') || {}).value ||
			(form.querySelector('input[name="tibbw_layout"]') || {}).value ||
			'left_medium';
		var layoutSlug = String(layoutEl || 'left_medium').replace(/_/g, '-');
		var html = '<div class="tibbw-preview-page tibbw-look-surface" data-tibbw-post-layout="' + escapeHtml(layoutEl) + '">';
		html +=
			'<header class="tibbw-post-header tibbw-preview-header' +
			(hasFeatured || useScaffold || titleOut || articleWrap.any ? ' has-media' : '') +
			'">';
		html += '<div class="tibbw-post-meta">';
		if (dateOut) {
			html +=
				'<p class="tibbw-post-date tibbw-preview-date' +
				(useScaffold && !title ? ' is-scaffold' : '') +
				'">' +
				escapeHtml(dateOut) +
				'</p>';
		}
		html += '<div class="tibbw-post-meta-mid">';
		if (titleOut) {
			html +=
				'<h1 class="tibbw-post-title tibbw-preview-title' +
				(titleMuted ? ' is-scaffold' : '') +
				'">' +
				escapeHtml(titleOut) +
				'</h1>';
		}
		if (lede) {
			html += '<p class="tibbw-post-lede">' + escapeHtml(lede) + '</p>';
		}
		html += '</div>';
		html += '<div class="tibbw-post-meta-foot">';
		if (bylineOut) {
			html +=
				'<p class="tibbw-post-byline tibbw-preview-byline' +
				(bylineMuted ? ' is-scaffold' : '') +
				'">By ' +
				escapeHtml(bylineOut) +
				'</p>';
		}
		html += '</div></div>';
		html += '<div class="tibbw-post-media tibbw-preview-hero">';
		if (hasFeatured) {
			var activeF = activeFocalInputs();
			var fx = (activeF.x && activeF.x.value) || '50';
			var fy = (activeF.y && activeF.y.value) || '50';
			html +=
				'<img class="tibbw-post-featured tibbw-preview-featured tibbw-has-focal" src="' +
				featured.getAttribute('src') +
				'" alt="" style="--tibbw-fx:' +
				escapeHtml(fx) +
				'%;--tibbw-fy:' +
				escapeHtml(fy) +
				'%;object-position:var(--tibbw-fx) var(--tibbw-fy)">';
		} else if (useScaffold || titleOut || articleWrap.any) {
			html += '<div class="tibbw-preview-photo-ph' + (useScaffold ? ' is-scaffold' : '') + '" aria-hidden="true"><span>Featured photo</span></div>';
		}
		html += '</div></header>';
		html +=
			'<div class="tibbw-post-column is-layout-' +
			escapeHtml(layoutSlug) +
			'" data-tibbw-layout="' +
			escapeHtml(layoutEl) +
			'">';
		html += '<div class="tibbw-preview-article">' + articleWrap.html + '</div>';
		html += '</div></div>';
		if (previewEmpty) {
			previewEmpty.hidden = true;
		}
		previewBody.hidden = false;
		previewBody.innerHTML = html;
	}

	function snapshot() {
		if (!form) {
			return '';
		}
		var cats = Array.prototype.slice
			.call(form.querySelectorAll('input[name="tibbw_cats[]"]:checked'))
			.map(function (el) {
				return el.value;
			})
			.sort()
			.join(',');
		var featured = form.querySelector('#tibbw_featured');
		var sections = {};
		form.querySelectorAll('[data-tibbw-section]').forEach(function (sec) {
			var id = sec.getAttribute('data-tibbw-section');
			var type = sec.getAttribute('data-tibbw-slot-type') || 'body';
			var headingInput =
				sec.querySelector('[data-tibbw-sec-heading]') || sec.querySelector('input[name*="[heading]"]');
			var bodyTa = sec.querySelector('textarea.tibbw-sec-editor, textarea[name*="[body]"]');
			var body = bodyTa && bodyTa.id ? editorContent(bodyTa.id) : editorContent('tibbw_sec_' + id + '_body');
			if (!body && bodyTa) {
				body = bodyTa.value || '';
			}
			sections[id] = {
				type: type,
				heading: headingInput ? headingInput.value : '',
				body: body,
			};
		});
		var featuredId = (form.querySelector('#tibbw_featured_id') || {}).value || '';
		var focalX = (form.querySelector('#tibbw_focal_x') || {}).value || '';
		var focalY = (form.querySelector('#tibbw_focal_y') || {}).value || '';
		var focalMx = (form.querySelector('#tibbw_focal_mx') || {}).value || '';
		var focalMy = (form.querySelector('#tibbw_focal_my') || {}).value || '';
		var layout =
			(form.querySelector('input[name="tibbw_layout"]:checked') || {}).value ||
			(form.querySelector('input[name="tibbw_layout"]') || {}).value ||
			'left_medium';
		return JSON.stringify({
			title: (form.querySelector('#tibbw_title') || {}).value || '',
			byline: (form.querySelector('#tibbw_byline') || {}).value || '',
			lede: (form.querySelector('#tibbw_lede') || {}).value || '',
			content: editorContent('tibbw_content'),
			sections: sections,
			cats: cats,
			featuredId: featuredId,
			focal: focalX + ',' + focalY + ',' + focalMx + ',' + focalMy,
			layout: layout,
			file: featured && featured.files && featured.files.length ? featured.files[0].name + ':' + featured.files[0].size : '',
		});
	}

	function formatSavedAgo() {
		if (!lastSavedAt) {
			return '';
		}
		var mins = Math.floor((Date.now() - lastSavedAt) / 60000);
		if (mins < 1) {
			return 'Saved';
		}
		if (mins === 1) {
			return 'Saved 1 min ago';
		}
		return 'Saved ' + mins + ' mins ago';
	}

	function stopSavingDots() {
		if (savingDotsTimer) {
			window.clearInterval(savingDotsTimer);
			savingDotsTimer = null;
		}
	}

	function startSavingDots(el) {
		stopSavingDots();
		if (!el) {
			return;
		}
		var n = 1;
		el.textContent = 'Saving.';
		savingDotsTimer = window.setInterval(function () {
			n = n >= 3 ? 1 : n + 1;
			el.textContent = 'Saving' + new Array(n + 1).join('.');
		}, 400);
	}

	function setMobileSaveState(state, label) {
		var el = document.getElementById('tibbw-mobile-save');
		if (!el) {
			return;
		}
		el.setAttribute('data-tibbw-save-state', state || 'idle');
		if (state === 'saving') {
			startSavingDots(el);
			return;
		}
		stopSavingDots();
		el.textContent = label || 'Saved';
	}

	function setAutosaveStatus(msg, keep) {
		if (autosaveStatus) {
			autosaveStatus.textContent = msg || '';
			autosaveStatus.classList.toggle('is-busy', !!keep && msg === 'Saving…');
		}
		if (msg === 'Saving…') {
			setMobileSaveState('saving', 'Saving…');
		} else if (msg === 'Saved' || (msg && msg.indexOf('Saved') === 0)) {
			setMobileSaveState('saved', 'Saved');
		} else if (msg === 'Auto-save off') {
			setMobileSaveState('idle', 'Off');
		} else if (!msg) {
			setMobileSaveState(lastSavedAt ? 'saved' : 'idle', lastSavedAt ? 'Saved' : '');
		} else {
			setMobileSaveState('idle', msg);
		}
	}

	function tickSavedLabel() {
		if (saveBusy || !lastSavedAt) {
			return;
		}
		setAutosaveStatus(formatSavedAgo());
	}

	window.setInterval(tickSavedLabel, 30000);

	function queueAutosave() {
		if (!autosaveOn || !form || !data.ajaxUrl) {
			return;
		}
		window.clearTimeout(autosaveTimer);
		autosaveTimer = window.setTimeout(runAutosave, 1200);
	}

	function upsertOwnRow(info) {
		if (!info || !info.post_id) {
			return;
		}
		var own = document.querySelector('[data-tibbw-own]');
		if (!own) {
			return;
		}
		var empty = own.querySelector('[data-tibbw-own-empty]');
		var table = own.querySelector('[data-tibbw-own-table]');
		if (empty) {
			empty.hidden = true;
		}
		if (table) {
			table.hidden = false;
		}
		var row = own.querySelector('[data-tibbw-own-id="' + info.post_id + '"]');
		var editUrl = info.edit ? String(info.edit) : '';
		var viewUrl = info.view || '';
		if (!row) {
			row = document.createElement('div');
			row.className = 'tibbw-own-row';
			row.setAttribute('role', 'row');
			row.setAttribute('data-tibbw-own-id', String(info.post_id));
			row.innerHTML =
				'<span class="tibbw-own-col tibbw-own-col-status" role="cell"><span class="tibbw-own-status"></span></span>' +
				'<span class="tibbw-own-col tibbw-own-col-title" role="cell"><strong></strong></span>' +
				'<span class="tibbw-own-col tibbw-own-col-actions" role="cell">' +
				'<a data-tibbw-own-edit>Edit</a> ' +
				'<a data-tibbw-own-view target="_blank" rel="noopener noreferrer">View</a> ' +
				(info.can_delete !== 0
					? '<button type="button" class="tibbw-btn-x tibbw-btn-x-inline" data-tibbw-delete="' +
						info.post_id +
						'" aria-label="Delete post" title="Delete post"><svg viewBox="0 0 16 16" width="10" height="10" aria-hidden="true" focusable="false"><path d="M4 4l8 8M12 4L4 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>'
					: '') +
				'</span>';
			var head = table ? table.querySelector('.tibbw-own-head') : null;
			if (head && head.nextSibling) {
				table.insertBefore(row, head.nextSibling);
			} else if (table) {
				table.appendChild(row);
			}
		}
		var statusEl = row.querySelector('.tibbw-own-status');
		var titleEl = row.querySelector('.tibbw-own-col-title strong');
		var editA = row.querySelector('[data-tibbw-own-edit]') || row.querySelector('a[href*="edit="]');
		var viewA = row.querySelector('[data-tibbw-own-view]');
		if (statusEl) {
			statusEl.textContent = info.status_label || 'Draft';
		}
		if (titleEl) {
			titleEl.textContent = info.title || 'Untitled';
		}
		if (editA && editUrl) {
			editA.setAttribute('href', editUrl);
		}
		if (viewA) {
			if (viewUrl) {
				viewA.hidden = false;
				viewA.setAttribute('href', viewUrl);
			} else {
				viewA.hidden = true;
			}
		}
	}

	function applyAutosaveResult(json) {
		var d = (json && json.data) || {};
		var postId = d.post_id;
		var idInput = document.getElementById('tibbw_post_id');
		if (postId && idInput) {
			idInput.value = String(postId);
		}
		if (d.featured_id && featuredIdInput) {
			featuredIdInput.value = String(d.featured_id);
			if (fileInput) {
				fileInput.value = '';
			}
			if (d.featured_url) {
				setFeaturedPreview(d.featured_url, d.title || '', mediaNameField ? mediaNameField.value : '');
			}
		}
		upsertOwnRow(d);
		if (form && d.view) {
			form.setAttribute('data-tibbw-view-url', d.view);
		}
		lastSavedAt = Date.now();
		setAutosaveStatus('Saved');
		baseline = snapshot();
		dirty = false;
		syncFeaturedTitleGate();
		return d;
	}

	function runAutosave(opts) {
		opts = opts || {};
		if ((!autosaveOn && !opts.force) || !form || (saveBusy && !opts.force)) {
			return Promise.resolve(null);
		}
		if (window.tinymce) {
			window.tinymce.triggerSave();
		}
		var title = ((form.querySelector('#tibbw_title') || {}).value || '').trim();
		if (!title) {
			promptForTitle();
			return Promise.reject(new Error('title'));
		}
		saveBusy = true;
		setAutosaveStatus('Saving…', true);
		var fd = new FormData(form);
		fd.set('action', 'tibbw_autosave');
		fd.set('nonce', data.autosaveNonce || '');
		fd.set('autosave_client', autosaveOn ? '1' : '0');
		if (opts.force) {
			fd.set('force', '1');
		}
		return fetch(data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd,
		})
			.then(function (r) {
				return r.json();
			})
			.then(function (json) {
				saveBusy = false;
				if (!json || !json.success) {
					var failMsg = (json && json.data && json.data.message) || 'Autosave failed';
					if (failMsg === 'Autosave off' && autosaveOn) {
						failMsg = 'Autosave failed';
					}
					setAutosaveStatus(failMsg);
					return Promise.reject(new Error(failMsg));
				}
				return applyAutosaveResult(json);
			})
			.catch(function (err) {
				saveBusy = false;
				if (!err || err.message !== 'title') {
					setAutosaveStatus('Autosave failed');
				}
				return Promise.reject(err);
			});
	}

	var openPreviewBtn = document.getElementById('tibbw-open-preview');
	if (openPreviewBtn) {
		openPreviewBtn.addEventListener('click', function () {
			if (!titleReady()) {
				syncFeaturedTitleGate();
				promptForTitle();
				return;
			}
			var needsSave = dirty || !((document.getElementById('tibbw_post_id') || {}).value || '');
			var go = function (info) {
				var view = (info && info.view) || (form && form.getAttribute('data-tibbw-view-url')) || '';
				if (!view) {
					var existing = document.querySelector(
						'[data-tibbw-own-id="' + ((document.getElementById('tibbw_post_id') || {}).value || '') + '"] [data-tibbw-own-view]'
					);
					view = existing ? existing.getAttribute('href') : '';
				}
				if (view) {
					window.open(view, '_blank', 'noopener,noreferrer');
				} else {
					setAutosaveStatus('Save the draft before Preview');
				}
			};
			if (needsSave) {
				runAutosave({ force: true }).then(go).catch(function () {});
			} else {
				go({ view: form ? form.getAttribute('data-tibbw-view-url') : '' });
			}
		});
	}

	if (autosaveToggle) {
		autosaveToggle.checked = autosaveOn;
		autosaveToggle.addEventListener('change', function () {
			autosaveOn = !!autosaveToggle.checked;
			if (data.ajaxUrl) {
				var fd = new FormData();
				fd.set('action', 'tibbw_autosave_pref');
				fd.set('nonce', data.autosaveNonce || '');
				fd.set('on', autosaveOn ? '1' : '0');
				fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd });
			}
			if (!autosaveOn) {
				lastSavedAt = null;
				setAutosaveStatus('Auto-save off');
			} else {
				setAutosaveStatus(lastSavedAt ? formatSavedAgo() || 'Saved' : 'Auto-save on');
			}
		});
	}

	if (!form) {
		return;
	}

	var dirty = false;
	var baseline = null;
	var writeNewHref = writeNew ? writeNew.getAttribute('href') || '' : '';

	function markDirty() {
		dirty = true;
		refreshLivePreview();
		queueAutosave();
	}

	function refreshDirty() {
		if (!baseline) {
			return;
		}
		dirty = snapshot() !== baseline;
	}

	function armBaseline() {
		baseline = snapshot();
		dirty = false;
		refreshLivePreview();
	}

	['input', 'change'].forEach(function (evt) {
		form.addEventListener(evt, markDirty);
	});

	function bindEditor(ed) {
		if (!ed || !ed.id || ed.id.indexOf('tibbw_') !== 0 || ed.__tibbwBound) {
			return;
		}
		ed.__tibbwBound = true;
		ed.on('change keyup NodeChange SetContent input', function () {
			markDirty();
		});
	}

	function bindAllEditors() {
		if (!window.tinymce || !window.tinymce.editors) {
			return;
		}
		window.tinymce.editors.forEach(bindEditor);
	}

	if (window.tinymce) {
		if (typeof window.tinymce.on === 'function') {
			window.tinymce.on('AddEditor', function (e) {
				bindEditor(e.editor);
			});
		}
		bindAllEditors();
	}
	window.setTimeout(bindAllEditors, 600);
	window.setTimeout(bindAllEditors, 1500);
	window.setTimeout(armBaseline, 700);

	var packModal = document.getElementById('tibbw-pack-modal');
	var pendingPackHref = '';
	document.querySelectorAll('[data-tibbw-change-pack]').forEach(function (link) {
		link.addEventListener('click', function (e) {
			e.preventDefault();
			pendingPackHref = link.getAttribute('href') || '';
			if (!packModal || !pendingPackHref) {
				return;
			}
			packModal.hidden = false;
		});
	});
	if (packModal) {
		function closePackModal() {
			packModal.hidden = true;
			pendingPackHref = '';
		}
		packModal.querySelectorAll('[data-tibbw-pack-close]').forEach(function (el) {
			el.addEventListener('click', closePackModal);
		});
		var packConfirm = packModal.querySelector('[data-tibbw-pack-confirm]');
		if (packConfirm) {
			packConfirm.addEventListener('click', function () {
				if (pendingPackHref) {
					window.location.href = pendingPackHref;
				}
			});
		}
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !packModal.hidden) {
				closePackModal();
			}
		});
	}

	if (writeNew && unsavedModal) {
		function openUnsaved() {
			unsavedModal.hidden = false;
		}
		function closeUnsaved() {
			unsavedModal.hidden = true;
		}

		writeNew.addEventListener('click', function (e) {
			refreshDirty();
			if (!dirty) {
				return;
			}
			e.preventDefault();
			openUnsaved();
		});

		unsavedModal.querySelectorAll('[data-tibbw-unsaved-close]').forEach(function (el) {
			el.addEventListener('click', closeUnsaved);
		});

		var leaveBtn = unsavedModal.querySelector('[data-tibbw-unsaved-leave]');
		if (leaveBtn) {
			leaveBtn.addEventListener('click', function () {
				dirty = false;
				window.location.href = writeNewHref;
			});
		}

		var saveBtn = unsavedModal.querySelector('[data-tibbw-unsaved-save]');
		if (saveBtn) {
			saveBtn.addEventListener('click', function () {
				if (thenField) {
					thenField.value = 'new';
				}
				if (window.tinymce) {
					window.tinymce.triggerSave();
				}
				var draft = form.querySelector('button[name="tibbw_intent"][value="draft"]');
				if (draft) {
					draft.click();
				} else {
					form.submit();
				}
			});
		}

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !unsavedModal.hidden) {
				closeUnsaved();
			}
		});
	}

	form.addEventListener('submit', function () {
		dirty = false;
		window.clearTimeout(autosaveTimer);
	});

	(function initFocusAndPreviewControls() {
		var previewStage = document.getElementById('tibbw-preview-stage');
		var previewModeWrap = document.querySelector('[data-tibbw-preview-mode-wrap]');

		function syncPreviewModeUi() {
			var desktopOnly = window.matchMedia('(min-width: 901px)').matches;
			if (previewModeWrap) {
				previewModeWrap.hidden = !desktopOnly;
			}
			if (!desktopOnly && previewStage) {
				previewStage.setAttribute('data-tibbw-preview-layout', 'desktop');
				if (previewModeWrap) {
					previewModeWrap.querySelectorAll('[data-tibbw-preview-mode]').forEach(function (btn) {
						var isDesktop = btn.getAttribute('data-tibbw-preview-mode') === 'desktop';
						btn.classList.toggle('is-active', isDesktop);
						btn.setAttribute('aria-pressed', isDesktop ? 'true' : 'false');
					});
				}
			}
		}

		if (previewModeWrap) {
			previewModeWrap.addEventListener('click', function (e) {
				var btn = e.target.closest('[data-tibbw-preview-mode]');
				if (!btn || !previewStage) {
					return;
				}
				setPreviewLayout(btn.getAttribute('data-tibbw-preview-mode') === 'mobile' ? 'mobile' : 'desktop');
			});
			window.addEventListener('resize', syncPreviewModeUi);
			syncPreviewModeUi();
		}

		function applyFocusNudge(dir) {
			if (!dir) {
				return;
			}
			var active = activeFocalInputs();
			if (!active.x || !active.y) {
				return;
			}
			if (dir === 'left' || dir === 'right') {
				active.x.value = nudgeValue(active.x.value, dir).toFixed(2);
			} else {
				active.y.value = nudgeValue(active.y.value, dir).toFixed(2);
			}
			syncFocalHandle();
			queueAutosave();
			refreshLivePreview();
		}

		form.addEventListener('click', function (e) {
			var switchBtn = e.target.closest('[data-tibbw-focus-switch]');
			if (switchBtn) {
				e.preventDefault();
				setPreviewLayout(switchBtn.getAttribute('data-tibbw-focus-switch') === 'mobile' ? 'mobile' : 'desktop');
				return;
			}
			var dirBtn = e.target.closest('[data-tibbw-focus-dir]');
			if (dirBtn) {
				e.preventDefault();
				var featuredOverlay = document.querySelector('[data-tibbw-featured-focus-overlay]');
				if (featuredOverlay && featuredOverlay.hidden) {
					return;
				}
				applyFocusNudge(dirBtn.getAttribute('data-tibbw-focus-dir'));
				return;
			}
			var eyeBtn = e.target.closest('[data-tibbw-focus-preview]');
			if (eyeBtn) {
				e.preventDefault();
				var eyeSec = eyeBtn.closest('.tibbw-section');
				if (!eyeSec) {
					return;
				}
				var id = eyeSec.getAttribute('data-tibbw-section');
				refreshLivePreview();
				window.setTimeout(function () {
					var target = document.querySelector('#tibbw-preview-body [data-tibbw-preview-block="' + id + '"]');
					if (target) {
						document.querySelectorAll('#tibbw-preview-body .is-focused').forEach(function (el) {
							el.classList.remove('is-focused');
						});
						target.classList.add('is-focused');
						var scroller = document.querySelector('.tibbw-preview-stage');
						if (scroller) {
							var sRect = scroller.getBoundingClientRect();
							var tRect = target.getBoundingClientRect();
							var top = scroller.scrollTop + (tRect.top - sRect.top) - 24;
							scroller.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
						}
					}
				}, 60);
			}
		});

		form.addEventListener('change', function (e) {
			if (!e.target) {
				return;
			}
			var seg = e.target.closest('.tibbw-seg');
			if (seg && e.target.matches('input[type="radio"]')) {
				seg.querySelectorAll('.tibbw-seg-btn').forEach(function (btn) {
					btn.classList.toggle('is-active', !!(btn.querySelector('input') && btn.querySelector('input').checked));
				});
			}
		});

		function syncTopbarOffset() {
			var topbar = document.querySelector('.tibbw-topbar');
			var h = topbar ? Math.ceil(topbar.getBoundingClientRect().height) : 60;
			document.documentElement.style.setProperty('--tibbw-topbar-offset', h + 'px');
		}
		syncTopbarOffset();
		window.addEventListener('resize', syncTopbarOffset);
		syncFocalHandle();
	})();
})();
