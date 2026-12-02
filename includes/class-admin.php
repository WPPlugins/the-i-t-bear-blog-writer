<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Admin {

	public const PAGE_MAIN      = 'tibbw-blog-writer';
	public const PAGE_TEMPLATES = 'tibbw-blog-writer-templates';
	public const PAGE_PREMIUM   = 'tibbw-blog-writer-premium';
	public const UPGRADE_URL    = 'https://www.theitbear.nz/plugins-and-software/bear-blog-writer/';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_notices', array( __CLASS__, 'permalink_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'permalink_structure_changed_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_tibbw_admin_save', array( __CLASS__, 'ajax_save' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_left' ), 20 );
		add_filter( 'update_footer', array( __CLASS__, 'footer_right' ), 20 );
	}

	private static function is_plugin_screen(): bool {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}
		$screen = get_current_screen();
		return $screen && false !== strpos( (string) $screen->id, 'tibbw-blog-writer' );
	}

	public static function permalink_notice(): void {
		if ( ! current_user_can( 'manage_options' ) || ! self::is_plugin_screen() ) {
			return;
		}
		if ( '' !== (string) get_option( 'permalink_structure' ) ) {
			return;
		}
		$url = admin_url( 'options-permalink.php' );
		echo '<div class="notice notice-warning"><p>';
		echo esc_html( 'The I.T. Bear Blog Writer needs pretty permalinks for the write desk and the Blog list. This site is on Plain (?page_id=…).' );
		echo ' <a href="' . esc_url( $url ) . '">' . esc_html( 'Open Permalinks' ) . '</a>';
		echo ' ' . esc_html( 'and Save, or re-save the Blog list URL slug.' );
		echo '</p></div>';
	}

	/**
	 * One-shot notice after we set post URLs under the Blog list slug.
	 */
	public static function permalink_structure_changed_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$slug = get_option( 'tibbw_permalink_structure_notice', '' );
		if ( ! is_string( $slug ) || '' === $slug ) {
			return;
		}
		delete_option( 'tibbw_permalink_structure_notice' );
		$example = home_url( '/' . $slug . '/your-post-title/' );
		echo '<div class="notice notice-success is-dismissible"><p>';
		echo esc_html(
			sprintf(
				/* translators: 1: URL slug (e.g. blog), 2: example post URL */
				__( 'The I.T. Bear Blog Writer set post URLs under /%1$s/. New posts look like %2$s. Change the Blog list URL slug anytime to move that prefix.', 'the-i-t-bear-blog-writer' ),
				$slug,
				$example
			)
		);
		echo '</p></div>';
	}

	public static function footer_left( $text ) {
		if ( ! self::is_plugin_screen() ) {
			return $text;
		}
		return 'The I.T. Bear Blog Writer <strong>' . esc_html( TIBBW_VERSION ) . '</strong>';
	}

	public static function footer_right( $text ) {
		if ( ! self::is_plugin_screen() ) {
			return $text;
		}
		return 'Version ' . esc_html( TIBBW_VERSION );
	}

	public static function menu(): void {
		add_menu_page(
			'The I.T. Bear Blog Writer',
			'The I.T. Bear Blog Writer',
			'manage_options',
			self::PAGE_MAIN,
			array( __CLASS__, 'render_screen' ),
			'dashicons-edit-large',
			58
		);
		add_submenu_page(
			self::PAGE_MAIN,
			'The I.T. Bear Blog Writer',
			'The I.T. Bear Blog Writer',
			'manage_options',
			self::PAGE_MAIN,
			array( __CLASS__, 'render_screen' )
		);
		add_submenu_page(
			self::PAGE_MAIN,
			'Templates',
			'Templates',
			'manage_options',
			self::PAGE_TEMPLATES,
			array( __CLASS__, 'render_templates' )
		);
		add_submenu_page(
			self::PAGE_MAIN,
			'Go Premium',
			'Go Premium',
			'manage_options',
			self::PAGE_PREMIUM,
			array( __CLASS__, 'render_premium' )
		);
	}

	public static function register_settings(): void {
		register_setting(
			'tibbw_template_settings',
			TIBBW_Templates::OPTION_MODE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( 'TIBBW_Templates', 'sanitize_mode' ),
				'default'           => 'show',
			)
		);
		register_setting(
			'tibbw_template_settings',
			TIBBW_Templates::OPTION_ENABLED,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'TIBBW_Templates', 'sanitize_enabled' ),
				'default'           => array( 't1', 't2' ),
			)
		);
		register_setting(
			'tibbw_template_settings',
			TIBBW_Templates::OPTION_AUTOSAVE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( 'TIBBW_Templates', 'sanitize_autosave_default' ),
				'default'           => '1',
			)
		);
	}

	public static function enqueue( string $hook ): void {
		if ( false === strpos( $hook, 'tibbw-blog-writer' ) ) {
			return;
		}
		$css = TIBBW_PLUGIN_DIR . 'assets/css/bear-blog-writer-admin.css';
		$js  = TIBBW_PLUGIN_DIR . 'assets/js/bear-blog-writer-admin.js';
		wp_enqueue_style(
			'tibbw-admin',
			TIBBW_PLUGIN_URL . 'assets/css/bear-blog-writer-admin.css',
			array(),
			TIBBW_VERSION . '.' . (string) filemtime( $css )
		);
		wp_enqueue_script(
			'tibbw-admin',
			TIBBW_PLUGIN_URL . 'assets/js/bear-blog-writer-admin.js',
			array(),
			TIBBW_VERSION . '.' . (string) filemtime( $js ),
			true
		);
		$previews = array();
		foreach ( TIBBW_Templates::packs() as $id => $pack ) {
			unset( $pack );
			$previews[ $id ] = TIBBW_Templates::admin_preview_html( $id );
		}
		$sample_opt = get_option( TIBBW_Look::OPTION_SAMPLE, null );
		wp_localize_script(
			'tibbw-admin',
			'tibbwAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'tibbw_admin_save' ),
				'previews'  => $previews,
				'homeUrl'   => home_url( '/' ),
				'hasSample' => ( is_array( $sample_opt ) && ! empty( $sample_opt ) ) ? 1 : 0,
			)
		);
	}

	public static function ajax_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		check_ajax_referer( 'tibbw_admin_save', 'nonce' );

		$request = wp_unslash( $_POST );
		$screen  = isset( $request['screen'] ) ? sanitize_key( (string) $request['screen'] ) : '';

		if ( 'templates' === $screen ) {
			$mode        = TIBBW_Templates::sanitize_mode( isset( $request['mode'] ) ? sanitize_text_field( (string) $request['mode'] ) : 'show' );
			$enabled_raw = isset( $request['enabled'] ) ? array_map( 'sanitize_text_field', (array) $request['enabled'] ) : array();
			if ( 'lock' === $mode && count( $enabled_raw ) > 1 ) {
				$enabled_raw = array( reset( $enabled_raw ) );
			}
			$enabled  = TIBBW_Templates::sanitize_enabled( $enabled_raw );
			$autosave = TIBBW_Templates::sanitize_autosave_default( isset( $request['autosave'] ) ? sanitize_text_field( (string) $request['autosave'] ) : '0' );
			update_option( TIBBW_Templates::OPTION_MODE, $mode, false );
			update_option( TIBBW_Templates::OPTION_ENABLED, $enabled, false );
			update_option( TIBBW_Templates::OPTION_AUTOSAVE, $autosave, false );
			$preview_id = $enabled[0] ?? 't1';
			wp_send_json_success(
				array(
					'message'    => 'Saved',
					'preview_id' => $preview_id,
					'preview'    => TIBBW_Templates::admin_preview_html( $preview_id ),
				)
			);
		}

		if ( 'look_sample' === $screen ) {
			$hex = static function ( string $key ) use ( $request ): string {
				if ( ! isset( $request[ $key ] ) ) {
					return '';
				}
				$color = sanitize_hex_color( (string) $request[ $key ] );
				return is_string( $color ) ? $color : '';
			};
			$posted = array(
				'bg'                 => $hex( 'bg' ),
				'text'               => $hex( 'text' ),
				'muted'              => $hex( 'muted' ),
				'accent'             => $hex( 'accent' ),
				'accent_text'        => $hex( 'accent_text' ),
				'panel'              => $hex( 'panel' ),
				'border'             => $hex( 'border' ),
				'topbar'             => $hex( 'topbar' ),
				'topbar_text'        => $hex( 'topbar_text' ),
				'font_body_stack'    => isset( $request['font_body_stack'] ) ? sanitize_text_field( (string) $request['font_body_stack'] ) : '',
				'font_heading_stack' => isset( $request['font_heading_stack'] ) ? sanitize_text_field( (string) $request['font_heading_stack'] ) : '',
				'radius'             => isset( $request['radius'] ) ? sanitize_key( (string) $request['radius'] ) : 'medium',
			);
			if ( empty( $posted['bg'] ) && empty( $posted['text'] ) ) {
				$pack = TIBBW_Look::sample_from_wp();
				update_option( TIBBW_Look::OPTION_SAMPLE, $pack, false );
			} else {
				$pack = TIBBW_Look::save_sample( $posted );
			}
			wp_send_json_success(
				array(
					'message' => 'Sample updated',
					'sample'  => $pack,
				)
			);
		}

		if ( 'blog_list' === $screen ) {
			$old_id  = TIBBW_Blog_List::page_id();
			$current = TIBBW_Blog_List::settings();
			$tick    = static function ( string $key, string $fallback ) use ( $request ): string {
				if ( ! array_key_exists( $key, $request ) ) {
					return $fallback;
				}
				$raw = $request[ $key ];
				if ( is_array( $raw ) ) {
					$raw = end( $raw );
				}
				$val = sanitize_text_field( (string) $raw );
				return ( '' !== $val && '0' !== $val ) ? '1' : '0';
			};
			$raw    = array(
				'title'      => isset( $request['title'] ) ? sanitize_text_field( (string) $request['title'] ) : 'Blog',
				'lede'       => isset( $request['lede'] ) ? sanitize_textarea_field( (string) $request['lede'] ) : '',
				'slug'       => isset( $request['slug'] ) ? sanitize_title( (string) $request['slug'] ) : 'blog',
				'per_page'   => isset( $request['per_page'] ) ? (string) absint( $request['per_page'] ) : '10',
				'show_image' => $tick( 'show_image', (string) ( $current['show_image'] ?? '1' ) ),
				'show_blurb' => $tick( 'show_blurb', (string) ( $current['show_blurb'] ?? '1' ) ),
				'scope'      => isset( $request['scope'] ) ? sanitize_key( (string) $request['scope'] ) : 'writer',
			);
			$clean  = TIBBW_Blog_List::save_settings( $raw );
			$notice = get_option( 'tibbw_blog_list_slug_notice', '' );
			if ( is_string( $notice ) && '' !== $notice ) {
				delete_option( 'tibbw_blog_list_slug_notice' );
			} else {
				$notice = '';
			}
			$new_id = TIBBW_Blog_List::page_id();
			wp_send_json_success(
				array(
					'message'   => 'Saved',
					'settings'  => $clean,
					'url'       => TIBBW_Blog_List::url(),
					'slug_note' => $notice,
					'reload'    => ( $old_id !== $new_id ),
				)
			);
		}

		wp_send_json_error( array( 'message' => 'Unknown screen' ), 400 );
	}

	private static function render_hero( string $title ): void {
		$logo = TIBBW_PLUGIN_URL . 'assets/img/logo-preview.jpg';
		echo '<hr class="wp-header-end">';
		echo '<header class="tibbw-admin-hero">';
		echo '<img src="' . esc_url( $logo ) . '" alt="The I.T. Bear Blog Writer" width="120" height="120">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<div class="tibbw-admin-hero-pills">';
		echo '<a class="tibbw-admin-pill tibbw-admin-go" href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE_PREMIUM ) ) . '">Go Premium</a>';
		echo '</div>';
		echo '</header>';
		echo '<p class="tibbw-admin-status" id="tibbw-admin-status" aria-live="polite"></p>';
	}

	public static function render_screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$url      = TIBBW_Page::url();
		$blog_url = TIBBW_Blog_List::url();
		?>
		<div class="wrap tibbw-admin-wrap">
			<?php self::render_hero( 'The I.T. Bear Blog Writer' ); ?>
			<p class="tibbw-admin-actions">
				<a class="tibbw-admin-glass-btn is-primary" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">Open write desk</a>
				<?php if ( $blog_url ) : ?>
					<a class="tibbw-admin-glass-btn" href="<?php echo esc_url( $blog_url ); ?>" target="_blank" rel="noopener noreferrer" data-tibbw-blog-page-btn="1">Blog page</a>
				<?php endif; ?>
			</p>

			<?php self::render_look_section(); ?>
			<?php self::render_blog_list_section(); ?>
			<?php TIBBW_Credit::render(); ?>
		</div>
		<?php
	}

	private static function render_blog_list_section(): void {
		$s           = TIBBW_Blog_List::settings();
		$list_url    = TIBBW_Blog_List::url();
		$scope_label = 'all' === $s['scope'] ? 'All' : 'Writer only';
		?>
		<details class="tibbw-admin-card tibbw-admin-fold" id="tibbw-admin-blog-list" open>
			<summary class="tibbw-admin-fold-summary">
				<span class="tibbw-admin-fold-heading">
					<span class="tibbw-admin-section-title">Blog list</span>
					<span class="tibbw-admin-fold-meta">Posts: <?php echo esc_html( $scope_label ); ?> · Layout: Simple list</span>
				</span>
				<span class="tibbw-admin-fold-hint" aria-hidden="true"></span>
			</summary>
			<div class="tibbw-admin-fold-body">
				<p class="description">Public page that lists posts (like a site blog index). Created automatically; settings below control it.</p>
				<form id="tibbw-admin-blog-list-form" class="tibbw-admin-autosave" data-tibbw-screen="blog_list">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="tibbw_blog_list_title">Page title</label></th>
							<td>
								<input type="text" class="regular-text" name="title" id="tibbw_blog_list_title" value="<?php echo esc_attr( $s['title'] ); ?>" maxlength="120">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tibbw_blog_list_lede">Lede</label></th>
							<td>
								<textarea class="large-text" name="lede" id="tibbw_blog_list_lede" rows="3" maxlength="<?php echo (int) TIBBW_Blog_List::LEDE_MAX; ?>"><?php echo esc_textarea( $s['lede'] ); ?></textarea>
								<p class="description">Optional line under the title on the Blog list page. Plain text. Max <?php echo (int) TIBBW_Blog_List::LEDE_MAX; ?> characters.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tibbw_blog_list_slug">URL slug</label></th>
							<td>
								<input type="text" class="regular-text" name="slug" id="tibbw_blog_list_slug" value="<?php echo esc_attr( $s['slug'] ); ?>" maxlength="80" pattern="[a-z0-9\-]+" title="Lowercase letters, numbers, hyphens">
								<p class="description">If that slug is already used (including WordPress’s Posts page), we use the next free one (for example <code>blog-2</code>) and leave the other page alone.</p>
								<?php if ( $list_url ) : ?>
									<p class="description"><strong>Live:</strong> <a href="<?php echo esc_url( $list_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $list_url ); ?></a></p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tibbw_blog_list_per_page">Posts per page</label></th>
							<td>
								<input type="number" class="small-text" name="per_page" id="tibbw_blog_list_per_page" value="<?php echo (int) $s['per_page']; ?>" min="1" max="50">
							</td>
						</tr>
						<tr>
							<th scope="row">Which posts</th>
							<td>
								<label class="tibbw-look-mode">
									<input type="radio" name="scope" value="writer" <?php checked( $s['scope'], 'writer' ); ?>>
									<span>Writer posts only</span>
								</label>
								<label class="tibbw-look-mode">
									<input type="radio" name="scope" value="all" <?php checked( $s['scope'], 'all' ); ?>>
									<span>All posts</span>
								</label>
								<p class="description">Writer posts = posts saved from this desk. All posts = every published post on the site.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Show on each row</th>
							<td>
								<label>
									<input type="hidden" name="show_image" value="0">
									<input type="checkbox" name="show_image" value="1" <?php checked( $s['show_image'], '1' ); ?>>
									Featured image
								</label>
								<br>
								<label>
									<input type="hidden" name="show_blurb" value="0">
									<input type="checkbox" name="show_blurb" value="1" <?php checked( $s['show_blurb'], '1' ); ?>>
									Short blurb
								</label>
								<p class="description">Categories and tags show automatically when the post has them.</p>
							</td>
						</tr>
					</table>
				</form>
			</div>
		</details>
		<?php
	}

	private static function render_look_section(): void {
		?>
		<details class="tibbw-admin-card tibbw-admin-fold tibbw-admin-look" id="tibbw-admin-look">
			<summary class="tibbw-admin-fold-summary">
				<span class="tibbw-admin-fold-heading">
					<span class="tibbw-admin-section-title">Look</span>
					<span class="tibbw-admin-fold-meta">Mode: Match page</span>
				</span>
				<span class="tibbw-admin-fold-hint" aria-hidden="true"></span>
			</summary>
			<div class="tibbw-admin-fold-body">
				<section class="tibbw-look-section" aria-labelledby="tibbw-look-desk-heading">
					<h3 id="tibbw-look-desk-heading">Match active theme</h3>
					<p class="description">The write desk, live preview, and published writer posts sample your active theme’s fonts and colours so everything stays readable and on-brand.</p>
					<p>
						<button type="button" class="button" id="tibbw-look-refresh">Refresh from site</button>
						<span class="tibbw-look-sample-status" id="tibbw-look-sample-status" aria-live="polite"></span>
					</p>
				</section>
			</div>
		</details>
		<?php
	}

	public static function render_templates(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$mode     = TIBBW_Templates::mode();
		$enabled  = TIBBW_Templates::enabled_ids();
		$autosave = TIBBW_Templates::autosave_default();
		$packs    = TIBBW_Templates::packs();
		$preview  = $enabled[0] ?? 't1';
		?>
		<div class="wrap tibbw-admin-wrap">
			<?php self::render_hero( 'Templates' ); ?>
			<p class="tibbw-admin-lede">Changes save automatically when you choose a mode, template, or auto-save setting. Lock keeps one outline for every new post.</p>
			<div class="tibbw-admin-templates">
				<form id="tibbw-admin-templates-form" class="tibbw-admin-autosave tibbw-admin-card tibbw-admin-card-wide" data-tibbw-screen="templates">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Mode</th>
							<td>
								<fieldset class="tibbw-admin-mode">
									<label>
										<input type="radio" name="mode" value="lock" <?php checked( $mode, 'lock' ); ?>>
										<strong>Lock to one</strong> — one template outline for every new post.
									</label>
									<br><br>
									<label>
										<input type="radio" name="mode" value="show" <?php checked( $mode, 'show' ); ?>>
										<strong>Show templates on create</strong> — writer picks between Simple and How-to.
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row">Enabled templates</th>
							<td>
								<div class="tibbw-admin-packs" data-tibbw-lock-single="<?php echo 'lock' === $mode ? '1' : '0'; ?>">
									<?php foreach ( $packs as $id => $pack ) : ?>
										<div class="tibbw-admin-pack-row">
											<label class="tibbw-admin-pack">
												<input
													type="checkbox"
													name="enabled[]"
													value="<?php echo esc_attr( $id ); ?>"
													<?php checked( in_array( $id, $enabled, true ) ); ?>
													data-tibbw-pack-id="<?php echo esc_attr( $id ); ?>"
												>
												<?php echo esc_html( $pack['label'] ); ?>
											</label>
											<button type="button" class="button-link tibbw-admin-pack-preview" data-tibbw-preview-pack="<?php echo esc_attr( $id ); ?>">Preview</button>
										</div>
									<?php endforeach; ?>
								</div>
								<p class="description" id="tibbw-pack-help">
									<?php echo 'lock' === $mode ? 'Lock mode: only one template can be ticked.' : 'Show mode: tick every template writers may choose.'; ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Auto-save default</th>
							<td>
								<label>
									<input type="checkbox" name="autosave" value="1" <?php checked( $autosave ); ?>>
									New writers start with auto-save On (they can toggle Off on the write desk).
								</label>
							</td>
						</tr>
					</table>
				</form>
				<aside class="tibbw-admin-preview tibbw-admin-preview-card" aria-label="Template preview">
					<div id="tibbw-admin-preview-stage">
						<?php echo TIBBW_Templates::admin_preview_html( $preview ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</aside>
			</div>
			<?php TIBBW_Credit::render(); ?>
		</div>
		<?php
	}

	public static function render_premium(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap tibbw-admin-wrap">
			<?php self::render_hero( 'Go Premium' ); ?>
			<p class="tibbw-admin-lede">Bear Blog Writer is a separate plugin available from The I.T. Bear. This WordPress.org copy stays complete on its own and does not install Premium in place.</p>

			<section class="tibbw-admin-card">
				<h2><a class="tibbw-admin-licence-title" href="<?php echo esc_url( self::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer">Free Bear Cave Plugin</a></h2>
				<p>Installing the free Bear Cave plugin adds:</p>
				<ul class="tibbw-admin-feature-list">
					<li>Comment controls for writer posts (site-wide master switch, per-post toggle, moderation queue, optional Cloudflare Turnstile)</li>
					<li>Automatic Article JSON-LD schema when an SEO suite is not already active</li>
					<li>Direct Bear Cave Connect and updates</li>
				</ul>
				<p><a class="tibbw-admin-glass-btn is-primary" href="<?php echo esc_url( self::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer">See Free Licence</a></p>
			</section>

			<section class="tibbw-admin-card">
				<h2><a class="tibbw-admin-licence-title" href="<?php echo esc_url( self::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer">Bear Blog Writer Premium</a></h2>
				<p>For teams and agencies that want invited writers without wp-admin, richer templates, and custom branding:</p>
				<ul class="tibbw-admin-feature-list">
					<li>Invited writer seats (writer-only logins with zero wp-admin access) and Editor / Approver workflow</li>
					<li>Story, Education, Product launch, and Custom block templates (Photo, Gallery, Video, CTA, FAQ, and Save as template)</li>
					<li>Custom Look (fonts, colours, button radius, and soft page shades)</li>
					<li>Schedule wizard on the write desk</li>
					<li>Blog list Cards, Carousel, Featured layout, pinned posts, and live search</li>
					<li>Site, Developer, and Enterprise multi-site packs</li>
				</ul>
				<p><a class="tibbw-admin-glass-btn is-primary" href="<?php echo esc_url( self::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer">See Bear Blog Writer Premium</a></p>
			</section>
			<?php TIBBW_Credit::render(); ?>
		</div>
		<?php
	}
}
