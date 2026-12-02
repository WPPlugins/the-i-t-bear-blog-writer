<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Shell {

	public static function init(): void {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 9999 );
		add_action( 'template_redirect', array( __CLASS__, 'strip_theme_chrome' ), 0 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_admin_bar' ) );
	}

	public static function template( $template ) {
		if ( ! TIBBW_Page::is_write_page() ) {
			return $template;
		}
		return TIBBW_PLUGIN_DIR . 'templates/write.php';
	}

	public static function hide_admin_bar( $show ) {
		if ( TIBBW_Page::is_write_page() ) {
			return false;
		}
		return $show;
	}

	public static function strip_theme_chrome(): void {
		if ( ! TIBBW_Page::is_write_page() ) {
			return;
		}

		add_filter( 'elementor/theme/get_location_templates/template_id', array( __CLASS__, 'block_elementor_location' ), 999, 2 );
		add_filter(
			'elementor/frontend/builder_content_data',
			static function ( $data ) {
				if ( TIBBW_Page::is_write_page() ) {
					return array();
				}
				return $data;
			},
			999,
			1
		);

		remove_all_actions( 'genesis_header' );
		remove_all_actions( 'genesis_footer' );
	}

	/**
	 * @param int|false $template_id
	 * @param string    $location
	 * @return int|false
	 */
	public static function block_elementor_location( $template_id, $location = '' ) {
		if ( in_array( (string) $location, array( 'header', 'footer', 'single', 'archive' ), true ) ) {
			return false;
		}
		return $template_id;
	}

	public static function domain_label(): string {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return is_string( $host ) && $host ? $host : home_url( '/' );
	}

	public static function site_logo_html(): string {
		if ( has_custom_logo() ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			$url     = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
			if ( $url ) {
				return '<img class="tibbw-top-site-logo" src="' . esc_url( $url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
			}
		}
		$icon = get_site_icon_url( 64 );
		if ( $icon ) {
			return '<img class="tibbw-top-site-logo" src="' . esc_url( $icon ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
		}
		return '<span class="tibbw-top-site-name">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	}

	public static function plugin_logo_html(): string {
		$file = TIBBW_PLUGIN_DIR . 'assets/img/logo-preview.jpg';
		if ( ! is_readable( $file ) ) {
			return '<span class="tibbw-top-plugin-name">The I.T. Bear Blog Writer</span>';
		}
		return '<img class="tibbw-top-plugin-logo" src="' . esc_url( TIBBW_PLUGIN_URL . 'assets/img/logo-preview.jpg' ) . '" alt="The I.T. Bear Blog Writer">';
	}

	public static function render_topbar(): void {
		$name = is_user_logged_in() ? TIBBW_Byline::default_for_user( get_current_user_id() ) : '';
		if ( '' === $name ) {
			$name = 'Author';
		}
		$initial = strtoupper( substr( $name, 0, 1 ) );
		?>
		<header class="tibbw-topbar">
			<div class="tibbw-topbar-left">
				<?php echo self::plugin_logo_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="tibbw-topbar-desk">Writer's Desk</span>
				<?php echo self::site_logo_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="tibbw-topbar-domain"><?php echo esc_html( self::domain_label() ); ?></span>
			</div>
			<?php if ( is_user_logged_in() ) : ?>
				<div class="tibbw-topbar-right">
					<span class="tibbw-save-status" id="tibbw-save-status" aria-live="polite"></span>
					<details class="tibbw-user-menu">
						<summary class="tibbw-user-chip" aria-label="<?php echo esc_attr( $name ); ?>">
							<span class="tibbw-user-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
							<span class="tibbw-user-email"><?php echo esc_html( $name ); ?></span>
							<span class="tibbw-user-chevron" aria-hidden="true"></span>
						</summary>
						<div class="tibbw-user-dropdown" role="menu">
							<a role="menuitem" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Sign out</a>
						</div>
					</details>
				</div>
			<?php endif; ?>
		</header>
		<?php
	}
}
