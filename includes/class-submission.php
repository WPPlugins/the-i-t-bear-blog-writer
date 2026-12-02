<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Submission {

	public static function reject_guest(): void {
		wp_die( esc_html__( 'You must be logged in to write a blog post.', 'the-i-t-bear-blog-writer' ), 403 );
	}

	public static function handle(): void {
		if ( ! TIBBW_Access::user_can_write() ) {
			wp_die( esc_html__( 'You do not have permission to write a blog post.', 'the-i-t-bear-blog-writer' ), 403 );
		}

		check_admin_referer( 'tibbw_submit', 'tibbw_nonce' );

		$request  = wp_unslash( $_POST );
		$redirect = TIBBW_Page::url();
		$raw      = isset( $request['tibbw_intent'] ) ? sanitize_key( (string) $request['tibbw_intent'] ) : 'publish';
		$preview  = ( 'preview' === $raw );
		$intent   = 'draft';

		if ( ! $preview && 'draft' !== $raw ) {
			if ( 'submit' === $raw || TIBBW_Access::user_must_submit() ) {
				$intent = 'pending';
			} else {
				$intent = 'publish';
			}
		}

		$edit_id  = isset( $request['tibbw_post_id'] ) ? absint( $request['tibbw_post_id'] ) : 0;
		$existing = $edit_id ? get_post( $edit_id ) : null;

		if ( $edit_id && ( ! $existing instanceof WP_Post || ! TIBBW_Access::user_can_edit_item( $existing ) ) ) {
			wp_die( esc_html__( 'You cannot edit that post.', 'the-i-t-bear-blog-writer' ), 403 );
		}

		if ( $preview && $existing instanceof WP_Post ) {
			$intent = $existing->post_status;
		}

		$title         = isset( $request['tibbw_title'] ) ? sanitize_text_field( (string) $request['tibbw_title'] ) : '';
		$title         = function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 90 ) : substr( $title, 0, 90 );
		$byline        = isset( $request['tibbw_byline'] ) ? sanitize_text_field( (string) $request['tibbw_byline'] ) : '';
		$lede          = isset( $request['tibbw_lede'] ) ? sanitize_text_field( (string) $request['tibbw_lede'] ) : '';
		$lede          = function_exists( 'mb_substr' ) ? mb_substr( $lede, 0, 120 ) : substr( $lede, 0, 120 );
		$cats          = self::posted_category_ids( $request );
		$tag_ids       = self::posted_tag_ids( $request );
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
		$pack_id       = isset( $request['tibbw_pack'] ) ? sanitize_key( (string) $request['tibbw_pack'] ) : '';
		$legacy        = ! empty( $request['tibbw_legacy'] );
		$sections      = array();

		if ( ! $legacy && $pack_id && TIBBW_Templates::pack( $pack_id ) ) {
			$sections = TIBBW_Templates::sections_from_request( $pack_id, $request );
			$content  = TIBBW_Templates::compose_content( $sections );
		} else {
			$content = isset( $request['tibbw_content'] ) ? self::sanitize_body( (string) $request['tibbw_content'] ) : '';
			$pack_id = '';
		}

		$errors = array();
		if ( '' === $title ) {
			$errors[] = 'title';
		}
		if ( ! $preview && '' === wp_strip_all_tags( $content ) ) {
			$errors[] = 'content';
		}

		if ( $errors ) {
			self::stash_input( $request );
			$args = array(
				'tibbw_error' => implode( ',', $errors ),
			);
			if ( ! $edit_id && $pack_id ) {
				$args['pack'] = $pack_id;
			}
			$target = $edit_id ? TIBBW_Access::edit_url( (int) $edit_id ) : $redirect;
			wp_safe_redirect( add_query_arg( $args, $target ) );
			exit;
		}

		$title = self::unique_title( $title, $edit_id );

		$featured_id = 0;
		if ( null !== $upload_file ) {
			$featured_id = TIBBW_Images::ingest_upload( $upload_file );
			if ( is_wp_error( $featured_id ) ) {
				self::stash_input( $request );
				$target = $edit_id ? TIBBW_Access::edit_url( (int) $edit_id ) : $redirect;
				wp_safe_redirect(
					add_query_arg(
						array(
							'tibbw_error' => 'featured_upload',
							'tibbw_msg'   => rawurlencode( $featured_id->get_error_message() ),
						),
						$target
					)
				);
				exit;
			}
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
			}
		}

		$user    = wp_get_current_user();
		$postarr = array(
			'post_title'   => $title,
			'post_content' => $content,
			'post_excerpt' => '',
			'post_status'  => $intent,
			'post_type'    => 'post',
			'post_author'  => $existing instanceof WP_Post ? (int) $existing->post_author : (int) $user->ID,
			'ping_status'  => 'closed',
		);
		if ( 'publish' === $intent && $existing instanceof WP_Post && 'future' === $existing->post_status ) {
			$now                      = current_time( 'mysql' );
			$postarr['post_date']     = $now;
			$postarr['post_date_gmt'] = get_gmt_from_date( $now );
			$postarr['edit_date']     = true;
		}

		if ( $existing instanceof WP_Post ) {
			$postarr['ID'] = (int) $existing->ID;
			if ( ! in_array( $existing->post_status, array( 'publish', 'future' ), true ) ) {
				$postarr['post_name'] = sanitize_title( $title );
			}
			$post_id = wp_update_post( $postarr, true );
		} else {
			$post_id = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $post_id ) ) {
			self::stash_input( $request );
			wp_safe_redirect( add_query_arg( array( 'tibbw_error' => 'save' ), $redirect ) );
			exit;
		}

		if ( current_user_can( 'assign_categories' ) ) {
			wp_set_post_categories( (int) $post_id, $cats, false );
		}

		if ( current_user_can( 'assign_post_tags' ) ) {
			wp_set_post_tags( (int) $post_id, $tag_ids, false );
		}

		if ( $featured_id ) {
			set_post_thumbnail( (int) $post_id, $featured_id );
		} elseif ( isset( $request['tibbw_featured_id'] ) && 0 === $featured_pick && null === $upload_file ) {
			delete_post_thumbnail( (int) $post_id );
		}

		update_post_meta( (int) $post_id, '_tibbw_writer', '1' );
		TIBBW_Byline::save_for_post( (int) $post_id, $byline, (int) $user->ID );
		TIBBW_Media::save_lede( (int) $post_id, $lede );
		if ( $pack_id && $sections ) {
			TIBBW_Templates::save_for_post( (int) $post_id, $pack_id, $sections );
		}
		TIBBW_Media::save_from_request( (int) $post_id, $request );

		delete_transient( self::stash_key() );

		if ( $preview ) {
			$link = get_preview_post_link( (int) $post_id );
			wp_safe_redirect( $link ? $link : get_permalink( (int) $post_id ) );
			exit;
		}

		$saved_status = (string) get_post_status( (int) $post_id );
		if ( 'publish' === $saved_status ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'tibbw_published' => 1,
						'tibbw_view'      => (int) $post_id,
					),
					$redirect
				)
			);
			exit;
		}

		if ( 'pending' === $saved_status ) {
			$can_still_edit = TIBBW_Access::user_can_edit_item( get_post( (int) $post_id ) );
			wp_safe_redirect(
				add_query_arg(
					array( 'tibbw_pending' => 1 ),
					$can_still_edit ? TIBBW_Access::edit_url( (int) $post_id ) : $redirect
				)
			);
			exit;
		}

		$then = isset( $request['tibbw_then'] ) ? sanitize_key( (string) $request['tibbw_then'] ) : '';
		if ( 'new' === $then ) {
			wp_safe_redirect( add_query_arg( array( 'tibbw_saved' => 1 ), $redirect ) );
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array( 'tibbw_saved' => 1 ),
				TIBBW_Access::edit_url( (int) $post_id )
			)
		);
		exit;
	}

	public static function handle_delete(): void {
		if ( ! TIBBW_Access::user_can_write() ) {
			wp_die( esc_html__( 'You do not have permission to delete that post.', 'the-i-t-bear-blog-writer' ), 403 );
		}

		check_admin_referer( 'tibbw_delete', 'tibbw_delete_nonce' );

		$request = wp_unslash( $_POST );
		$post_id = isset( $request['tibbw_post_id'] ) ? absint( $request['tibbw_post_id'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;

		if ( ! $post instanceof WP_Post || ! TIBBW_Access::user_can_delete_item( $post ) ) {
			wp_die( esc_html__( 'You cannot delete that post.', 'the-i-t-bear-blog-writer' ), 403 );
		}

		wp_delete_post( $post_id, true );

		wp_safe_redirect( add_query_arg( array( 'tibbw_deleted' => 1 ), TIBBW_Page::url() ) );
		exit;
	}

	public static function unique_title( string $title, int $exclude_id = 0 ): string {
		$base = $title;
		$n    = 2;
		while ( self::title_taken( $title, $exclude_id ) ) {
			$title = $base . ' v' . $n;
			++$n;
			if ( $n > 100 ) {
				$title = $base . ' v' . wp_generate_password( 4, false );
				break;
			}
		}
		return $title;
	}

	private static function title_taken( string $title, int $exclude_id ): bool {
		$args = array(
			'post_type'              => 'post',
			'post_status'            => array( 'draft', 'publish', 'future', 'pending', 'private' ),
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$where_title = static function ( string $where ) use ( $title, $exclude_id ): string {
			global $wpdb;
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_title = %s", $title );
			if ( $exclude_id > 0 ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.ID != %d", $exclude_id );
			}
			return $where;
		};

		add_filter( 'posts_where', $where_title );
		$query = new WP_Query( $args );
		remove_filter( 'posts_where', $where_title );

		return $query->have_posts();
	}

	public static function sanitize_body( string $html ): string {
		$html = wp_unslash( $html );
		$html = strip_shortcodes( $html );
		$html = wp_kses(
			$html,
			array(
				'p'          => array(),
				'br'         => array(),
				'strong'     => array(),
				'b'          => array(),
				'em'         => array(),
				'i'          => array(),
				'ul'         => array(),
				'ol'         => array(),
				'li'         => array(),
				'a'          => array( 'href' => true ),
				'h2'         => array(),
				'h3'         => array(),
				'blockquote' => array(),
			),
			array( 'http', 'https', 'mailto' )
		);

		return trim( $html );
	}

	/**
	 * @param array<string,mixed> $request Verified, unslashed request.
	 * @return list<int>
	 */
	public static function posted_category_ids( array $request ): array {
		$ids = array();
		if ( isset( $request['tibbw_cats'] ) && is_array( $request['tibbw_cats'] ) ) {
			$posted = array_map( 'absint', (array) $request['tibbw_cats'] );
			foreach ( $posted as $id ) {
				if ( $id && term_exists( $id, 'category' ) ) {
					$ids[] = $id;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * @param array<string,mixed> $request Verified, unslashed request.
	 * @return list<int>
	 */
	public static function posted_tag_ids_existing( array $request ): array {
		$ids = array();
		if ( isset( $request['tibbw_tags'] ) && is_array( $request['tibbw_tags'] ) ) {
			$posted = array_map( 'absint', (array) $request['tibbw_tags'] );
			foreach ( $posted as $id ) {
				if ( $id && term_exists( $id, 'post_tag' ) ) {
					$ids[] = $id;
				}
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * @param array<string,mixed> $request Verified, unslashed request.
	 * @return list<int>
	 */
	public static function posted_tag_ids( array $request ): array {
		if ( ! current_user_can( 'assign_post_tags' ) ) {
			return array();
		}
		$ids     = self::posted_tag_ids_existing( $request );
		$new_raw = isset( $request['tibbw_tags_new'] ) ? sanitize_text_field( (string) $request['tibbw_tags_new'] ) : '';
		if ( '' !== $new_raw ) {
			$parts = preg_split( '/\s*,\s*/', $new_raw ) ?: array();
			foreach ( $parts as $name ) {
				$name = trim( (string) $name );
				if ( '' === $name ) {
					continue;
				}
				$term = term_exists( $name, 'post_tag' );
				if ( ! $term ) {
					$created = wp_insert_term( $name, 'post_tag' );
					if ( is_wp_error( $created ) ) {
						continue;
					}
					$ids[] = (int) $created['term_id'];
				} else {
					$ids[] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	public static function stash_key(): string {
		return 'tibbw_form_' . get_current_user_id();
	}

	/**
	 * @param array<string,mixed> $request Verified, unslashed request.
	 */
	private static function stash_input( array $request ): void {
		$pack_id = isset( $request['tibbw_pack'] ) ? sanitize_key( (string) $request['tibbw_pack'] ) : '';
		$data    = array(
			'tibbw_title'    => isset( $request['tibbw_title'] ) ? sanitize_text_field( (string) $request['tibbw_title'] ) : '',
			'tibbw_content'  => isset( $request['tibbw_content'] ) ? self::sanitize_body( (string) $request['tibbw_content'] ) : '',
			'tibbw_byline'   => isset( $request['tibbw_byline'] ) ? sanitize_text_field( (string) $request['tibbw_byline'] ) : '',
			'tibbw_lede'     => isset( $request['tibbw_lede'] ) ? sanitize_text_field( (string) $request['tibbw_lede'] ) : '',
			'tibbw_cats'     => self::posted_category_ids( $request ),
			'tibbw_tags'     => self::posted_tag_ids_existing( $request ),
			'tibbw_tags_new' => isset( $request['tibbw_tags_new'] ) ? sanitize_text_field( (string) $request['tibbw_tags_new'] ) : '',
			'tibbw_pack'     => $pack_id,
		);
		if ( $pack_id && TIBBW_Templates::pack( $pack_id ) ) {
			$data['tibbw_sections'] = TIBBW_Templates::sections_from_request( $pack_id, $request );
		}
		set_transient( self::stash_key(), $data, 180 );
	}
}
