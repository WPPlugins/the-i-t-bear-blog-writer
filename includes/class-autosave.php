<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Autosave {

	public const USER_META = 'tibbw_autosave_on';

	public static function init(): void {
		add_action( 'wp_ajax_tibbw_autosave', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_tibbw_autosave_pref', array( __CLASS__, 'save_pref' ) );
	}

	public static function user_enabled( int $user_id = 0 ): bool {
		$user_id = $user_id ? $user_id : get_current_user_id();
		if ( ! $user_id ) {
			return TIBBW_Templates::autosave_default();
		}
		$saved = get_user_meta( $user_id, self::USER_META, true );
		if ( '' === $saved || false === $saved ) {
			return TIBBW_Templates::autosave_default();
		}
		return (string) $saved === '1';
	}

	public static function handle(): void {
		if ( ! TIBBW_Access::user_can_write() ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		check_ajax_referer( 'tibbw_autosave', 'nonce' );

		$request   = wp_unslash( $_POST );
		$client_on = isset( $request['autosave_client'] ) && '1' === sanitize_text_field( (string) $request['autosave_client'] );
		$force     = isset( $request['force'] ) && '1' === sanitize_text_field( (string) $request['force'] );
		if ( $client_on ) {
			update_user_meta( get_current_user_id(), self::USER_META, '1' );
		}
		if ( ! $force && ! $client_on && ! self::user_enabled() ) {
			wp_send_json_error( array( 'message' => 'Autosave off' ), 400 );
		}

		$title   = isset( $request['tibbw_title'] ) ? sanitize_text_field( (string) $request['tibbw_title'] ) : '';
		$title   = function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 90 ) : substr( $title, 0, 90 );
		$byline  = isset( $request['tibbw_byline'] ) ? sanitize_text_field( (string) $request['tibbw_byline'] ) : '';
		$lede    = isset( $request['tibbw_lede'] ) ? sanitize_text_field( (string) $request['tibbw_lede'] ) : '';
		$lede    = function_exists( 'mb_substr' ) ? mb_substr( $lede, 0, 120 ) : substr( $lede, 0, 120 );
		$pack_id = isset( $request['tibbw_pack'] ) ? sanitize_key( (string) $request['tibbw_pack'] ) : '';
		$edit_id = isset( $request['tibbw_post_id'] ) ? absint( $request['tibbw_post_id'] ) : 0;
		$legacy  = isset( $request['tibbw_content'] ) ? TIBBW_Submission::sanitize_body( (string) $request['tibbw_content'] ) : '';

		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => 'Need a title to autosave' ), 400 );
		}

		$existing = $edit_id ? get_post( $edit_id ) : null;
		if ( $edit_id && ( ! $existing instanceof WP_Post || ! TIBBW_Access::user_can_edit_item( $existing ) ) ) {
			wp_send_json_error( array( 'message' => 'Cannot edit' ), 403 );
		}

		$content  = $legacy;
		$sections = array();
		if ( $pack_id && TIBBW_Templates::pack( $pack_id ) ) {
			$sections = TIBBW_Templates::sections_from_request( $pack_id, $request );
			$content  = TIBBW_Templates::compose_content( $sections );
		}

		$user    = wp_get_current_user();
		$postarr = array(
			'post_title'   => TIBBW_Submission::unique_title( $title, $edit_id ),
			'post_content' => $content,
			'post_status'  => 'draft',
			'post_type'    => 'post',
			'post_author'  => $existing instanceof WP_Post ? (int) $existing->post_author : (int) $user->ID,
			'ping_status'  => 'closed',
		);

		if ( $existing instanceof WP_Post ) {
			unset( $postarr['post_status'] );
			$postarr['ID'] = (int) $existing->ID;
			$post_id       = wp_update_post( $postarr, true );
		} else {
			$post_id = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => 'Save failed' ), 500 );
		}

		if ( current_user_can( 'assign_categories' ) ) {
			$cats = TIBBW_Submission::posted_category_ids( $request );
			wp_set_post_categories( (int) $post_id, $cats, false );
		}

		update_post_meta( (int) $post_id, '_tibbw_writer', '1' );
		TIBBW_Byline::save_for_post( (int) $post_id, $byline, (int) $user->ID );
		TIBBW_Media::save_lede( (int) $post_id, $lede );
		if ( $pack_id && $sections ) {
			TIBBW_Templates::save_for_post( (int) $post_id, $pack_id, $sections );
		}
		TIBBW_Media::save_from_request( (int) $post_id, $request );

		$featured_id   = 0;
		$featured_url  = '';
		$upload_file   = null;
		$featured_pick = isset( $request['tibbw_featured_id'] ) ? absint( $request['tibbw_featured_id'] ) : 0;

		if ( isset( $_FILES['tibbw_featured']['name'] ) ) {
			$upload_file = TIBBW_Images::sanitize_featured_file(
				array(
					'name'     => sanitize_file_name( wp_unslash( (string) $_FILES['tibbw_featured']['name'] ) ),
					'type'     => isset( $_FILES['tibbw_featured']['type'] ) ? sanitize_mime_type( wp_unslash( (string) $_FILES['tibbw_featured']['type'] ) ) : '',
					'tmp_name' => isset( $_FILES['tibbw_featured']['tmp_name'] ) ? sanitize_text_field( wp_unslash( (string) $_FILES['tibbw_featured']['tmp_name'] ) ) : '',
					'error'    => isset( $_FILES['tibbw_featured']['error'] ) ? absint( $_FILES['tibbw_featured']['error'] ) : UPLOAD_ERR_NO_FILE,
					'size'     => isset( $_FILES['tibbw_featured']['size'] ) ? absint( $_FILES['tibbw_featured']['size'] ) : 0,
				)
			);
		}

		if ( null !== $upload_file ) {
			$ingested = TIBBW_Images::ingest_upload( $upload_file );
			if ( is_wp_error( $ingested ) ) {
				wp_send_json_error( array( 'message' => $ingested->get_error_message() ), 400 );
			}
			$featured_id = (int) $ingested;
			set_post_thumbnail( (int) $post_id, $featured_id );
		} elseif (
			$featured_pick
			&& (
				current_user_can( 'upload_files' )
				|| ( $existing instanceof WP_Post && (int) get_post_thumbnail_id( $existing->ID ) === $featured_pick )
			)
		) {
			$att = get_post( $featured_pick );
			if ( $att instanceof WP_Post && 'attachment' === $att->post_type && wp_attachment_is_image( $featured_pick ) ) {
				$featured_id = $featured_pick;
				set_post_thumbnail( (int) $post_id, $featured_pick );
			}
		} elseif ( array_key_exists( 'tibbw_featured_id', $request ) ) {
			delete_post_thumbnail( (int) $post_id );
		} else {
			$featured_id = (int) get_post_thumbnail_id( (int) $post_id );
		}

		if ( $featured_id ) {
			$featured_url = (string) wp_get_attachment_image_url( $featured_id, 'large' );
		}

		$status     = (string) get_post_status( (int) $post_id );
		$view       = ( 'publish' === $status ) ? get_permalink( (int) $post_id ) : get_preview_post_link( (int) $post_id );
		$saved_post = get_post( (int) $post_id );

		wp_send_json_success(
			array(
				'post_id'      => (int) $post_id,
				'edit'         => TIBBW_Access::edit_url( (int) $post_id ),
				'view'         => $view ? (string) $view : '',
				'title'        => get_the_title( (int) $post_id ),
				'status'       => $status,
				'status_label' => 'publish' === $status ? 'Published' : ( 'pending' === $status ? 'Pending' : ( 'future' === $status ? 'Scheduled' : 'Draft' ) ),
				'featured_id'  => $featured_id,
				'featured_url' => $featured_url,
				'can_delete'   => ( $saved_post instanceof WP_Post && TIBBW_Access::user_can_delete_item( $saved_post ) ) ? 1 : 0,
				'message'      => 'Draft autosaved',
			)
		);
	}

	public static function save_pref(): void {
		if ( ! TIBBW_Access::user_can_write() ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		check_ajax_referer( 'tibbw_autosave', 'nonce' );
		$request = wp_unslash( $_POST );
		$on      = isset( $request['on'] ) && '1' === sanitize_text_field( (string) $request['on'] ) ? '1' : '0';
		update_user_meta( get_current_user_id(), self::USER_META, $on );
		wp_send_json_success( array( 'on' => $on ) );
	}
}
