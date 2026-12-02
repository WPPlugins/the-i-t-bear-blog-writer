<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Access {

	public static function init(): void {
		add_filter( 'teeny_mce_buttons', array( __CLASS__, 'teeny_buttons' ), 10, 2 );
		add_filter( 'teeny_mce_plugins', array( __CLASS__, 'teeny_plugins' ), 10, 2 );
		add_filter( 'teeny_mce_before_init', array( __CLASS__, 'teeny_init' ), 10, 2 );
	}

	public static function user_can_write(): bool {
		return is_user_logged_in() && current_user_can( 'edit_posts' );
	}

	public static function user_must_submit(): bool {
		return ! current_user_can( 'publish_posts' );
	}

	public static function user_can_edit_item( WP_Post $post ): bool {
		if ( ! self::user_can_write() || 'post' !== $post->post_type ) {
			return false;
		}
		if ( ! in_array( $post->post_status, array( 'draft', 'publish', 'pending', 'future' ), true ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post->ID );
	}

	public static function user_can_delete_item( WP_Post $post ): bool {
		if ( ! self::user_can_write() || 'post' !== $post->post_type ) {
			return false;
		}
		if ( ! in_array( $post->post_status, array( 'draft', 'publish', 'pending', 'future' ), true ) ) {
			return false;
		}
		return current_user_can( 'delete_post', $post->ID );
	}

	/**
	 * Nonced front-end edit URL for a writer post.
	 *
	 * @param array<string,scalar> $extra Extra query args (e.g. pack).
	 */
	public static function edit_url( int $post_id, array $extra = array() ): string {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return TIBBW_Page::url();
		}
		$args             = array_merge( array( 'edit' => $post_id ), $extra );
		$args['_wpnonce'] = wp_create_nonce( 'tibbw_edit_post_' . $post_id );
		return add_query_arg( $args, TIBBW_Page::url() );
	}

	public static function requested_edit_post(): ?WP_Post {
		$id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $id ) {
			return null;
		}
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ) : '';
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'tibbw_edit_post_' . $id ) ) {
			return null;
		}
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || ! self::user_can_edit_item( $post ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * @param list<string> $buttons
	 * @return list<string>
	 */
	public static function teeny_buttons( $buttons, $editor_id ) {
		if ( 'tibbw_content' !== $editor_id && 0 !== strpos( (string) $editor_id, 'tibbw_sec_' ) ) {
			return $buttons;
		}

		return array( 'formatselect', 'bold', 'italic', 'bullist', 'numlist', 'link', 'unlink', 'undo', 'redo' );
	}

	/**
	 * @param list<string> $plugins
	 * @return list<string>
	 */
	public static function teeny_plugins( $plugins, $editor_id ) {
		if ( 'tibbw_content' !== $editor_id && 0 !== strpos( (string) $editor_id, 'tibbw_sec_' ) ) {
			return $plugins;
		}

		return array( 'lists', 'link', 'paste', 'wordpress', 'wplink' );
	}

	/**
	 * @param array<string,mixed> $init
	 * @return array<string,mixed>
	 */
	public static function teeny_init( $init, $editor_id ) {
		if ( 'tibbw_content' !== $editor_id && 0 !== strpos( (string) $editor_id, 'tibbw_sec_' ) ) {
			return $init;
		}

		$init['block_formats']     = 'Paragraph=p;Heading 2=h2;Heading 3=h3';
		$init['paste_data_images'] = false;
		$init['forced_root_block'] = 'p';
		$init['branding']          = false;
		$init['elementpath']       = false;
		$init['valid_elements']    = 'p,br,strong/b,em/i,ul,ol,li,a[href],h2,h3,blockquote';
		$init['invalid_elements']  = 'img,script,iframe,form,style,svg,object,embed,video,audio';

		return $init;
	}
}
