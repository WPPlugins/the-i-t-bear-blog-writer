<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Images {

	public const MAX_WIDTH    = 1920;
	public const JPEG_QUALITY = 82;
	public const MAX_BYTES    = 8388608;

	/**
	 * Build a sanitized featured-upload row from already-checked request fields.
	 * Call only after a nonce check in the same request handler.
	 *
	 * @param array<string,mixed> $file Keys name, type, tmp_name, error, size (pre-sanitized).
	 * @return array{name:string,type:string,tmp_name:string,error:int,size:int}|null
	 */
	public static function sanitize_featured_file( array $file ): ?array {
		$name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( (string) $file['name'] ) ) : '';
		if ( '' === $name ) {
			return null;
		}

		return array(
			'name'     => $name,
			'type'     => isset( $file['type'] ) ? sanitize_mime_type( wp_unslash( (string) $file['type'] ) ) : '',
			'tmp_name' => isset( $file['tmp_name'] ) ? sanitize_text_field( wp_unslash( (string) $file['tmp_name'] ) ) : '',
			'error'    => isset( $file['error'] ) ? absint( $file['error'] ) : UPLOAD_ERR_NO_FILE,
			'size'     => isset( $file['size'] ) ? absint( $file['size'] ) : 0,
		);
	}

	/**
	 * @param array<string,mixed> $file
	 * @return int|WP_Error
	 */
	public static function ingest_upload( array $file ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'tibbw_upload', 'You do not have permission to upload files.' );
		}

		$file['name'] = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( (string) $file['name'] ) ) : '';
		if ( '' === $file['name'] ) {
			return new WP_Error( 'tibbw_upload', 'No file uploaded.' );
		}

		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'tibbw_upload', 'No file uploaded.' );
		}

		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'tibbw_upload', 'The photo did not upload. Try a smaller JPG, PNG, or WebP.' );
		}

		$allowed = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);

		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed );
		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
			return new WP_Error( 'tibbw_upload', 'Please upload a JPG, PNG, or WebP image.' );
		}

		if ( (int) $file['size'] > self::MAX_BYTES ) {
			return new WP_Error( 'tibbw_upload', 'The photo must be 8 MB or smaller.' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$stored = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => $allowed,
			)
		);
		if ( isset( $stored['error'] ) ) {
			return new WP_Error( 'tibbw_upload', (string) $stored['error'] );
		}

		self::compress_file( $stored['file'] );

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $stored['type'],
				'post_title'     => sanitize_file_name( wp_basename( $stored['file'] ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$stored['file']
		);
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		$metadata = wp_generate_attachment_metadata( $attachment_id, $stored['file'] );
		wp_update_attachment_metadata( $attachment_id, $metadata );

		return (int) $attachment_id;
	}

	public static function compress_file( string $file_path ): void {
		$editor = wp_get_image_editor( $file_path );
		if ( is_wp_error( $editor ) ) {
			return;
		}

		$size = $editor->get_size();
		if ( ! empty( $size['width'] ) && $size['width'] > self::MAX_WIDTH ) {
			$editor->resize( self::MAX_WIDTH, null, false );
		}

		if ( method_exists( $editor, 'set_quality' ) ) {
			$editor->set_quality( self::JPEG_QUALITY );
		}

		$editor->save( $file_path );
	}
}
