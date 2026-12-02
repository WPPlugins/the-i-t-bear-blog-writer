<?php
/**
 * Dual-load helpers (WordPress.org + Cave share TIBBW_*). Safe to load before defines.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'tibbw_dual_org_basenames' ) ) {
	/**
	 * @return list<string>
	 */
	function tibbw_dual_org_basenames(): array {
		return array(
			'the-i-t-bear-blog-writer/the-i-t-bear-blog-writer.php',
			'the-it-bear-blog-writer/the-it-bear-blog-writer.php',
		);
	}
}

if ( ! function_exists( 'tibbw_dual_cave_basename' ) ) {
	function tibbw_dual_cave_basename(): string {
		return 'bear-blog-writer/bear-blog-writer.php';
	}
}

if ( ! function_exists( 'tibbw_dual_ensure_plugin_api' ) ) {
	function tibbw_dual_ensure_plugin_api(): void {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}
}

if ( ! function_exists( 'tibbw_dual_is_active' ) ) {
	function tibbw_dual_is_active( string $basename ): bool {
		$active = (array) get_option( 'active_plugins', array() );
		if ( in_array( $basename, $active, true ) ) {
			return true;
		}
		if ( is_multisite() ) {
			$net = (array) get_site_option( 'active_sitewide_plugins', array() );
			return isset( $net[ $basename ] );
		}
		return false;
	}
}

if ( ! function_exists( 'tibbw_dual_deactivate' ) ) {
	function tibbw_dual_deactivate( string $basename ): void {
		if ( '' === $basename || ! tibbw_dual_is_active( $basename ) ) {
			return;
		}
		tibbw_dual_ensure_plugin_api();
		deactivate_plugins( $basename, true );
	}
}

if ( ! function_exists( 'tibbw_dual_deactivate_org_siblings' ) ) {
	function tibbw_dual_deactivate_org_siblings(): bool {
		$changed = false;
		foreach ( tibbw_dual_org_basenames() as $basename ) {
			if ( tibbw_dual_is_active( $basename ) ) {
				tibbw_dual_deactivate( $basename );
				$changed = true;
			}
		}
		return $changed;
	}
}

if ( ! function_exists( 'tibbw_dual_cave_is_active' ) ) {
	function tibbw_dual_cave_is_active(): bool {
		return tibbw_dual_is_active( tibbw_dual_cave_basename() );
	}
}

if ( ! function_exists( 'tibbw_dual_flag_notice' ) ) {
	function tibbw_dual_flag_notice( string $code ): void {
		update_option( 'tibbw_dual_load_notice', sanitize_key( $code ), false );
	}
}

if ( ! function_exists( 'tibbw_dual_render_notice' ) ) {
	function tibbw_dual_render_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$code = get_option( 'tibbw_dual_load_notice', '' );
		if ( ! is_string( $code ) || '' === $code ) {
			return;
		}
		delete_option( 'tibbw_dual_load_notice' );

		$messages = array(
			'org_yielded_to_cave'  => 'Bear Blog Writer (Cave) and The I.T. Bear Blog Writer (WordPress.org) cannot run together. The WordPress.org copy was switched off. Keep the Cave plugin for Premium features.',
			'cave_disabled_org'   => 'Bear Blog Writer (Cave) and The I.T. Bear Blog Writer (WordPress.org) cannot run together. The WordPress.org copy was switched off so Cave can run.',
			'cave_needs_refresh'  => 'Bear Blog Writer (Cave) replaced the WordPress.org copy for this site. Refresh this page if anything still looks wrong.',
		);
		$msg = $messages[ $code ] ?? 'Bear Blog Writer: only one copy can run at a time. The extra copy was switched off.';

		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
}
