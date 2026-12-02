<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Byline {

	public const USER_META = 'tibbw_byline_default';
	public const POST_META = '_tibbw_byline';

	public static function init(): void {
		add_filter( 'the_author', array( __CLASS__, 'filter_author' ) );
		add_filter( 'get_the_author_display_name', array( __CLASS__, 'filter_display_name' ), 10, 2 );
	}

	public static function clean_fallback( WP_User $user ): string {
		$name = trim( (string) $user->display_name );
		if ( '' !== $name && false === strpos( $name, '@' ) && ! preg_match( '/^[a-z0-9._-]+$/i', $name ) ) {
			return $name;
		}
		$first = trim( (string) $user->first_name );
		$last  = trim( (string) $user->last_name );
		$full  = trim( $first . ' ' . $last );
		if ( '' !== $full ) {
			return $full;
		}
		if ( '' !== $name && false === strpos( $name, '@' ) ) {
			return $name;
		}
		return 'Author';
	}

	public static function default_for_user( int $user_id ): string {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user instanceof WP_User ) {
			return 'Author';
		}
		$saved = get_user_meta( $user_id, self::USER_META, true );
		if ( is_string( $saved ) && '' !== trim( $saved ) ) {
			return trim( $saved );
		}
		return self::clean_fallback( $user );
	}

	public static function for_post( int $post_id ): string {
		$meta = get_post_meta( $post_id, self::POST_META, true );
		if ( is_string( $meta ) && '' !== trim( $meta ) ) {
			return trim( $meta );
		}
		$post = get_post( $post_id );
		if ( $post instanceof WP_Post ) {
			return self::default_for_user( (int) $post->post_author );
		}
		return 'Author';
	}

	public static function save_for_post( int $post_id, string $byline, int $user_id ): void {
		$byline = sanitize_text_field( $byline );
		if ( '' === $byline ) {
			$byline = self::default_for_user( $user_id );
		}
		update_post_meta( $post_id, self::POST_META, $byline );
		$post      = get_post( $post_id );
		$author_id = $post instanceof WP_Post ? (int) $post->post_author : 0;
		if ( ! $author_id || $author_id === (int) $user_id ) {
			update_user_meta( $user_id, self::USER_META, $byline );
		}
	}

	public static function filter_author( $display ) {
		$post = get_post();
		if ( ! $post instanceof WP_Post || '1' !== (string) get_post_meta( $post->ID, '_tibbw_writer', true ) ) {
			return $display;
		}
		return self::for_post( (int) $post->ID );
	}

	/**
	 * @param string $display_name
	 * @param int    $user_id
	 */
	public static function filter_display_name( $display_name, $user_id = 0 ) {
		$post = get_post();
		if ( ! $post instanceof WP_Post || '1' !== (string) get_post_meta( $post->ID, '_tibbw_writer', true ) ) {
			return $display_name;
		}
		if ( $user_id && (int) $post->post_author !== (int) $user_id ) {
			return $display_name;
		}
		return self::for_post( (int) $post->ID );
	}
}
