<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Plugin {

	public static function init(): void {
		require_once TIBBW_PLUGIN_DIR . 'includes/class-images.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-media.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-page.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-access.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-byline.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-credit.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-blog-list.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-look.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-templates.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-shell.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-form.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-submission.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-autosave.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-admin.php';

		TIBBW_Form::register_shortcode();
		TIBBW_Access::init();
		TIBBW_Byline::init();
		TIBBW_Blog_List::init();
		TIBBW_Look::init();
		TIBBW_Media::init();
		TIBBW_Shell::init();
		TIBBW_Autosave::init();
		TIBBW_Admin::init();

		add_action( 'admin_init', array( __CLASS__, 'maybe_ensure_pages_admin' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_public' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_head', array( 'TIBBW_Page', 'noindex' ), 0 );
		add_filter( 'wp_sitemaps_posts_query_args', array( 'TIBBW_Page', 'hide_from_sitemap' ), 10, 2 );

		add_action( 'admin_post_tibbw_submit', array( 'TIBBW_Submission', 'handle' ) );
		add_action( 'admin_post_nopriv_tibbw_submit', array( 'TIBBW_Submission', 'reject_guest' ) );
		add_action( 'admin_post_tibbw_delete', array( 'TIBBW_Submission', 'handle_delete' ) );
		add_action( 'admin_post_nopriv_tibbw_delete', array( 'TIBBW_Submission', 'reject_guest' ) );
	}

	public static function activate(): void {
		require_once TIBBW_PLUGIN_DIR . 'includes/dual-load-boot.php';
		if ( tibbw_dual_cave_is_active() ) {
			tibbw_dual_deactivate( plugin_basename( TIBBW_PLUGIN_FILE ) );
			tibbw_dual_flag_notice( 'org_yielded_to_cave' );
			return;
		}
		require_once TIBBW_PLUGIN_DIR . 'includes/class-page.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-blog-list.php';
		require_once TIBBW_PLUGIN_DIR . 'includes/class-templates.php';
		TIBBW_Templates::maybe_seed_defaults();
		TIBBW_Page::ensure_page();
		TIBBW_Blog_List::ensure_page( false );
		TIBBW_Blog_List::sync_post_permalinks();
		flush_rewrite_rules( false );
	}

	public static function maybe_ensure_pages_admin(): void {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$write_id   = TIBBW_Page::id();
		$write_post = $write_id ? get_post( $write_id ) : null;
		if ( ! $write_post instanceof WP_Post || 'page' !== $write_post->post_type || 'trash' === $write_post->post_status ) {
			TIBBW_Page::ensure_page();
		}
		$list_id   = TIBBW_Blog_List::page_id();
		$list_post = $list_id ? get_post( $list_id ) : null;
		if (
			! $list_post instanceof WP_Post
			|| 'page' !== $list_post->post_type
			|| 'trash' === $list_post->post_status
			|| TIBBW_Blog_List::is_reserved_page( $list_id )
		) {
			TIBBW_Blog_List::ensure_page( false );
		}
	}

	/**
	 * @param list<string> $classes
	 * @return list<string>
	 */
	public static function body_class( array $classes ): array {
		if ( ! is_singular( 'post' ) ) {
			return $classes;
		}
		$post_id = get_queried_object_id();
		if ( $post_id && '1' === (string) get_post_meta( $post_id, '_tibbw_writer', true ) ) {
			$classes[] = 'tibbw-writer-post';
			$classes[] = 'tibbw-layout-' . str_replace( '_', '-', TIBBW_Media::get_layout( $post_id ) );
		}
		return $classes;
	}

	public static function enqueue_public(): void {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		$post_id = get_queried_object_id();
		if ( ! $post_id || '1' !== (string) get_post_meta( $post_id, '_tibbw_writer', true ) ) {
			return;
		}
		$css = TIBBW_PLUGIN_DIR . 'assets/css/bear-blog-writer-public.css';
		wp_enqueue_style(
			'tibbw-public',
			TIBBW_PLUGIN_URL . 'assets/css/bear-blog-writer-public.css',
			array(),
			TIBBW_VERSION . '.' . (string) filemtime( $css )
		);
	}

	public static function enqueue_assets(): void {
		if ( ! TIBBW_Page::is_write_page() ) {
			return;
		}

		$css        = TIBBW_PLUGIN_DIR . 'assets/css/bear-blog-writer.css';
		$js         = TIBBW_PLUGIN_DIR . 'assets/js/bear-blog-writer.js';
		$public_css = TIBBW_PLUGIN_DIR . 'assets/css/bear-blog-writer-public.css';

		wp_enqueue_style(
			'tibbw-public',
			TIBBW_PLUGIN_URL . 'assets/css/bear-blog-writer-public.css',
			array(),
			TIBBW_VERSION . '.' . (string) filemtime( $public_css )
		);
		wp_enqueue_style(
			'tibbw-desk',
			TIBBW_PLUGIN_URL . 'assets/css/bear-blog-writer.css',
			array( 'tibbw-public' ),
			TIBBW_VERSION . '.' . (string) filemtime( $css )
		);

		if ( TIBBW_Access::user_can_write() ) {
			wp_enqueue_editor();
			if ( current_user_can( 'upload_files' ) ) {
				wp_enqueue_media();
			}
			$editing   = TIBBW_Access::requested_edit_post();
			$requested = isset( $_GET['pack'] ) ? sanitize_key( wp_unslash( (string) $_GET['pack'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$pack_id   = TIBBW_Templates::resolve_pack_id( $editing, $requested );
			wp_enqueue_script(
				'tibbw-desk',
				TIBBW_PLUGIN_URL . 'assets/js/bear-blog-writer.js',
				array( 'jquery', 'editor' ),
				TIBBW_VERSION . '.' . (string) filemtime( $js ),
				true
			);
			wp_localize_script(
				'tibbw-desk',
				'tibbwData',
				array(
					'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
					'autosaveNonce' => wp_create_nonce( 'tibbw_autosave' ),
					'autosaveOn'    => TIBBW_Autosave::user_enabled() ? 1 : 0,
					'writeUrl'      => TIBBW_Page::url(),
					'scaffold'      => $pack_id ? TIBBW_Templates::scaffold_for_pack( $pack_id ) : null,
					'isNew'         => $editing ? 0 : 1,
					'previewDate'   => TIBBW_Templates::preview_date_label( $editing instanceof WP_Post ? $editing : null ),
					'canUpload'     => current_user_can( 'upload_files' ) ? 1 : 0,
				)
			);
		} else {
			wp_enqueue_script(
				'tibbw-desk',
				TIBBW_PLUGIN_URL . 'assets/js/bear-blog-writer.js',
				array(),
				TIBBW_VERSION . '.' . (string) filemtime( $js ),
				true
			);
		}
	}
}
