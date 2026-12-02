<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Page {

	public const SLUG      = 'write-blog';
	public const OPTION    = 'tibbw_write_page_id';
	public const SHORTCODE = 'tibbw_write_desk';

	public static function ensure_page(): void {
		$token = '[' . self::SHORTCODE . ']';
		$id    = (int) get_option( self::OPTION );
		$page  = $id ? get_post( $id ) : null;

		if ( $page instanceof WP_Post && 'page' === $page->post_type && 'trash' !== $page->post_status ) {
			self::sync_owned_page( $page, $token );
			return;
		}

		if ( $id ) {
			delete_option( self::OPTION );
		}

		$by_path = get_page_by_path( self::SLUG );
		if ( $by_path instanceof WP_Post && 'page' === $by_path->post_type && 'trash' !== $by_path->post_status ) {
			$content = trim( (string) $by_path->post_content );
			if ( $token === $content ) {
				self::sync_owned_page( $by_path, $token );
				return;
			}
			// Foreign page at /write-blog — never overwrite; create on a free slug.
			self::create_desk_page( self::unique_slug( self::SLUG ), $token );
			return;
		}

		self::create_desk_page( self::SLUG, $token );
	}

	private static function sync_owned_page( WP_Post $page, string $token ): void {
		if ( (int) get_option( self::OPTION ) !== (int) $page->ID ) {
			update_option( self::OPTION, (int) $page->ID );
		}

		$content = (string) $page->post_content;
		if ( ! has_shortcode( $content, self::SHORTCODE ) ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => '' === trim( $content ) ? $token : ( rtrim( $content ) . "\n\n" . $token ),
				),
				true
			);
		}
	}

	private static function create_desk_page( string $slug, string $token ): void {
		$id = wp_insert_post(
			array(
				'post_title'     => 'Write blog',
				'post_name'      => $slug,
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_content'   => $token,
				'post_author'    => get_current_user_id() ? get_current_user_id() : 1,
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return;
		}
		update_option( self::OPTION, (int) $id );
	}

	public static function unique_slug( string $wanted, int $ignore_id = 0 ): string {
		$wanted = sanitize_title( $wanted );
		if ( '' === $wanted ) {
			$wanted = self::SLUG;
		}
		$base = $wanted;
		$n    = 2;
		while ( self::slug_taken( $wanted, $ignore_id ) ) {
			$wanted = $base . '-' . $n;
			++$n;
			if ( $n > 50 ) {
				$wanted = $base . '-' . wp_generate_password( 4, false, false );
				break;
			}
		}
		return $wanted;
	}

	private static function slug_taken( string $slug, int $ignore_id = 0 ): bool {
		$existing = get_page_by_path( $slug );
		if ( ! $existing instanceof WP_Post ) {
			return false;
		}
		return (int) $existing->ID !== $ignore_id;
	}

	public static function id(): int {
		return (int) get_option( self::OPTION );
	}

	public static function url(): string {
		$id = self::id();
		return $id ? (string) get_permalink( $id ) : home_url( '/' . self::SLUG . '/' );
	}

	public static function is_write_page(): bool {
		$id = self::id();
		return $id ? is_page( $id ) : is_page( self::SLUG );
	}

	public static function noindex(): void {
		if ( ! self::is_write_page() ) {
			return;
		}

		echo '<meta name="robots" content="noindex, nofollow, noarchive">' . "\n";
	}

	/**
	 * @param array<string,mixed> $args
	 * @return array<string,mixed>
	 */
	public static function hide_from_sitemap( $args, $post_type ) {
		if ( 'page' !== $post_type ) {
			return $args;
		}

		$id = self::id();
		if ( ! $id ) {
			return $args;
		}

		$exclude             = isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array();
		$exclude[]           = $id;
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- exclude one write-desk page from the page sitemap.
		$args['post__not_in'] = $exclude;

		return $args;
	}
}
