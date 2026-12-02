<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free blog templates (Simple + How-to) for the WordPress.org desk.
 */
final class TIBBW_Templates {

	public const OPTION_MODE     = 'tibbw_template_mode';
	public const OPTION_ENABLED  = 'tibbw_templates_enabled';
	public const OPTION_AUTOSAVE = 'tibbw_autosave_default';
	public const META_PACK       = '_tibbw_pack';
	public const META_SECTIONS   = '_tibbw_sections';

	/**
	 * @param array<string,mixed> $extra
	 * @return array<string,mixed>
	 */
	private static function slot( string $id, string $type, string $label, array $extra = array() ): array {
		$base = array(
			'id'               => $id,
			'type'             => $type,
			'label'            => $label,
			'heading_mode'     => 'section' === $type ? 'editable' : 'none',
			'default_heading'  => '',
			'scaffold_heading' => '',
			'scaffold_body'    => '',
		);
		return array_merge( $base, $extra );
	}

	/**
	 * @return array<string, array<string,mixed>>
	 */
	public static function packs(): array {
		return array(
			't1' => array(
				'id'       => 't1',
				'label'    => 'Simple',
				'sections' => array(
					self::slot( 'intro', 'body', 'Introduction', array( 'scaffold_body' => '<p>Start with a short introduction. This sample text clears when you type your own.</p>' ) ),
					self::slot( 'section_1', 'section', 'Section 1', array( 'scaffold_heading' => 'First section heading', 'scaffold_body' => '<p>Write the main point of this section here.</p>' ) ),
					self::slot( 'section_2', 'section', 'Section 2', array( 'scaffold_heading' => 'Second section heading', 'scaffold_body' => '<p>Add supporting detail. Empty sections are left out when you publish.</p>' ) ),
					self::slot( 'closing', 'body', 'Closing', array( 'scaffold_body' => '<p>Wrap up with a clear takeaway or next step for the reader.</p>' ) ),
				),
			),
			't2' => array(
				'id'       => 't2',
				'label'    => 'How-to',
				'sections' => array(
					self::slot( 'intro', 'body', 'Introduction', array( 'scaffold_body' => '<p>Explain what this guide helps someone do, and what they need before they start.</p>' ) ),
					self::slot( 'step_1', 'section', 'Step 1', array( 'scaffold_heading' => 'Step 1 heading', 'scaffold_body' => '<p>Describe the first action.</p>' ) ),
					self::slot( 'step_2', 'section', 'Step 2', array( 'scaffold_heading' => 'Step 2 heading', 'scaffold_body' => '<p>Describe the next action.</p>' ) ),
					self::slot( 'step_3', 'section', 'Step 3', array( 'scaffold_heading' => 'Step 3 heading', 'scaffold_body' => '<p>Finish the how-to steps.</p>' ) ),
					self::slot( 'closing', 'body', 'Closing', array( 'scaffold_body' => '<p>Summarise the result and suggest what to do next.</p>' ) ),
				),
			),
		);
	}

	public static function pack( string $id ): ?array {
		$packs = self::packs();
		return $packs[ $id ] ?? null;
	}

	public static function sanitize_mode( $value ): string {
		$value = sanitize_key( (string) $value );
		return in_array( $value, array( 'lock', 'show' ), true ) ? $value : 'show';
	}

	public static function mode(): string {
		return self::sanitize_mode( get_option( self::OPTION_MODE, 'show' ) );
	}

	/**
	 * @return list<string>
	 */
	public static function default_enabled_ids(): array {
		return array_keys( self::packs() );
	}

	public static function maybe_seed_defaults(): void {
		if ( false === get_option( self::OPTION_MODE, false ) ) {
			update_option( self::OPTION_MODE, 'show', false );
		}
		if ( false === get_option( self::OPTION_ENABLED, false ) ) {
			update_option( self::OPTION_ENABLED, self::default_enabled_ids(), false );
		}
	}

	/**
	 * @return list<string>
	 */
	public static function enabled_ids(): array {
		$raw = get_option( self::OPTION_ENABLED, null );
		if ( ! is_array( $raw ) ) {
			return self::default_enabled_ids();
		}
		$packs = self::packs();
		$out   = array();
		foreach ( $raw as $id ) {
			$id = sanitize_key( (string) $id );
			if ( isset( $packs[ $id ] ) ) {
				$out[] = $id;
			}
		}
		return $out ? array_values( array_unique( $out ) ) : self::default_enabled_ids();
	}

	/**
	 * @param mixed $value
	 * @return list<string>
	 */
	public static function sanitize_enabled( $value ): array {
		if ( ! is_array( $value ) ) {
			return self::default_enabled_ids();
		}
		$packs = self::packs();
		$out   = array();
		foreach ( $value as $id ) {
			$id = sanitize_key( (string) $id );
			if ( isset( $packs[ $id ] ) ) {
				$out[] = $id;
			}
		}
		return $out ? array_values( array_unique( $out ) ) : self::default_enabled_ids();
	}

	public static function autosave_default(): bool {
		return (string) get_option( self::OPTION_AUTOSAVE, '1' ) === '1';
	}

	public static function sanitize_autosave_default( $value ): string {
		return ( '1' === (string) $value || true === $value || 'on' === (string) $value ) ? '1' : '0';
	}

	/**
	 * @return array<string, array<string,mixed>>
	 */
	public static function available_for_writer(): array {
		$enabled = self::enabled_ids();
		$packs   = self::packs();
		$out     = array();
		foreach ( $enabled as $id ) {
			if ( isset( $packs[ $id ] ) ) {
				$out[ $id ] = $packs[ $id ];
			}
		}
		if ( ! $out && isset( $packs['t1'] ) ) {
			$out['t1'] = $packs['t1'];
		}
		return $out;
	}

	public static function locked_pack_id(): string {
		$ids = array_keys( self::available_for_writer() );
		return $ids[0] ?? 't1';
	}

	public static function resolve_pack_id( ?WP_Post $editing, string $requested = '' ): string {
		$available = self::available_for_writer();
		$requested = sanitize_key( $requested );

		if ( $editing instanceof WP_Post ) {
			$saved = sanitize_key( (string) get_post_meta( $editing->ID, self::META_PACK, true ) );
			if ( $requested && isset( self::packs()[ $requested ] ) ) {
				return $requested;
			}
			if ( $saved && isset( self::packs()[ $saved ] ) ) {
				return $saved;
			}
			return '';
		}
		if ( 'lock' === self::mode() ) {
			return self::locked_pack_id();
		}
		if ( $requested && isset( $available[ $requested ] ) ) {
			return $requested;
		}
		$ids = array_keys( $available );
		return $ids[0] ?? 't1';
	}

	/**
	 * @param list<array<string,mixed>> $saved
	 * @return list<array<string,mixed>>
	 */
	public static function remap_sections( string $pack_id, array $saved ): array {
		$by_id = array();
		foreach ( $saved as $row ) {
			if ( ! empty( $row['id'] ) ) {
				$by_id[ sanitize_key( (string) $row['id'] ) ] = $row;
			}
		}
		$out = array();
		foreach ( self::blank_sections( $pack_id ) as $blank ) {
			$id = $blank['id'];
			if ( isset( $by_id[ $id ] ) ) {
				$out[] = array_merge( $blank, self::normalize_slot_row( $by_id[ $id ], $blank['type'] ) );
			} else {
				$out[] = $blank;
			}
		}
		return $out;
	}

	/**
	 * @param array<string,mixed> $row
	 * @return array<string,mixed>
	 */
	public static function normalize_slot_row( array $row, string $type = '' ): array {
		$type = $type ? $type : sanitize_key( (string) ( $row['type'] ?? 'body' ) );
		if ( ! in_array( $type, array( 'body', 'section' ), true ) ) {
			$type = 'body';
		}
		return array(
			'id'      => sanitize_key( (string) ( $row['id'] ?? wp_generate_uuid4() ) ),
			'type'    => $type,
			'heading' => isset( $row['heading'] ) ? sanitize_text_field( (string) $row['heading'] ) : '',
			'body'    => isset( $row['body'] ) ? TIBBW_Submission::sanitize_body( (string) $row['body'] ) : '',
		);
	}

	/**
	 * @return array{title:string,byline:string,date:string,sections:list<array{id:string,label:string,type:string,heading:string,body:string,heading_mode:string}>}
	 */
	public static function scaffold_for_pack( string $pack_id ): array {
		$pack     = self::pack( $pack_id );
		$sections = array();
		if ( $pack ) {
			foreach ( $pack['sections'] as $sec ) {
				$type       = (string) ( $sec['type'] ?? 'body' );
				$sections[] = array(
					'id'           => $sec['id'],
					'label'        => $sec['label'],
					'type'         => $type,
					'heading'      => (string) ( $sec['scaffold_heading'] ?? '' ),
					'body'         => (string) ( $sec['scaffold_body'] ?? '' ),
					'heading_mode' => (string) ( $sec['heading_mode'] ?? 'none' ),
				);
			}
		}
		return array(
			'title'    => 'Your post title',
			'byline'   => 'Author name',
			'date'     => self::preview_date_label( null ),
			'sections' => $sections,
		);
	}

	public static function preview_date_label( ?WP_Post $post ): string {
		if ( $post instanceof WP_Post ) {
			if ( 'publish' === $post->post_status ) {
				return (string) get_the_date( '', $post );
			}
			if ( 'future' === $post->post_status ) {
				return 'Scheduled · ' . get_the_date( '', $post );
			}
			return 'Draft · ' . get_the_date( '', $post );
		}
		$format = get_option( 'date_format' );
		$format = is_string( $format ) && '' !== $format ? $format : 'j F Y';
		return (string) wp_date( $format );
	}

	public static function admin_preview_html( string $pack_id ): string {
		$pack = self::pack( $pack_id );
		if ( ! $pack ) {
			return '<p class="description">Select a template to preview.</p>';
		}
		$scaffold = self::scaffold_for_pack( $pack_id );
		$html     = '<div class="tibbw-admin-preview-card">';
		$html    .= '<p class="tibbw-admin-preview-kicker">' . esc_html( $pack['label'] ) . ' preview</p>';
		$html    .= '<h2 class="tibbw-admin-preview-title">' . esc_html( $scaffold['title'] ) . '</h2>';
		$html    .= '<p class="tibbw-admin-preview-byline">By ' . esc_html( $scaffold['byline'] ) . '</p>';
		$html    .= '<p class="tibbw-admin-preview-date">' . esc_html( $scaffold['date'] ) . '</p>';
		$html    .= '<div class="tibbw-admin-preview-photo" aria-hidden="true"><span>Featured photo</span></div>';
		foreach ( $scaffold['sections'] as $sec ) {
			$type  = (string) ( $sec['type'] ?? 'body' );
			$html .= '<div class="tibbw-admin-preview-sec">';
			$html .= '<p class="tibbw-admin-preview-sec-label">' . esc_html( $sec['label'] ) . '</p>';
			if ( 'section' === $type && '' !== ( $sec['heading'] ?? '' ) ) {
				$html .= '<h3>' . esc_html( $sec['heading'] ) . '</h3>';
			}
			$html .= wp_kses_post( (string) ( $sec['body'] ?? '' ) );
			$html .= '</div>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function blank_sections( string $pack_id ): array {
		$pack = self::pack( $pack_id );
		if ( ! $pack ) {
			return array();
		}
		$out = array();
		foreach ( $pack['sections'] as $sec ) {
			$type  = (string) ( $sec['type'] ?? 'body' );
			$out[] = self::normalize_slot_row(
				array(
					'id'      => $sec['id'],
					'type'    => $type,
					'heading' => (string) ( $sec['default_heading'] ?? '' ),
					'body'    => '',
				),
				$type
			);
		}
		return $out;
	}

	/**
	 * @return list<array<string,mixed>>|null
	 */
	public static function sections_for_post( int $post_id ): ?array {
		$raw = get_post_meta( $post_id, self::META_SECTIONS, true );
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$out = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) || empty( $row['id'] ) ) {
				continue;
			}
			$out[] = self::normalize_slot_row( $row );
		}
		return $out;
	}

	/**
	 * @param list<array<string,mixed>> $sections
	 */
	public static function compose_content( array $sections ): string {
		$parts = array();
		foreach ( $sections as $row ) {
			$row     = self::normalize_slot_row( $row );
			$type    = $row['type'];
			$heading = trim( (string) $row['heading'] );
			$body    = trim( (string) $row['body'] );
			$text    = trim( wp_strip_all_tags( $body ) );
			if ( 'section' === $type ) {
				if ( '' === $heading && '' === $text ) {
					continue;
				}
				if ( '' !== $heading ) {
					$parts[] = '<h2>' . esc_html( $heading ) . '</h2>';
				}
				if ( '' !== $body ) {
					$parts[] = $body;
				}
				continue;
			}
			if ( '' === $text ) {
				continue;
			}
			$parts[] = $body;
		}

		return implode( "\n\n", $parts );
	}

	/**
	 * @param array<string,mixed> $request Verified, unslashed request array.
	 * @return list<array<string,mixed>>
	 */
	public static function sections_from_request( string $pack_id, array $request ): array {
		$posted = isset( $request['tibbw_sec'] ) && is_array( $request['tibbw_sec'] ) ? $request['tibbw_sec'] : array();
		$blank  = self::blank_sections( $pack_id );
		$out    = array();
		foreach ( $blank as $sec ) {
			$id          = $sec['id'];
			$row         = isset( $posted[ $id ] ) && is_array( $posted[ $id ] ) ? $posted[ $id ] : array();
			$row['id']   = $id;
			$row['type'] = $sec['type'];
			$out[]       = self::normalize_slot_row( $row, $sec['type'] );
		}
		return $out;
	}

	/**
	 * @param list<array<string,mixed>> $sections
	 */
	public static function save_for_post( int $post_id, string $pack_id, array $sections ): void {
		update_post_meta( $post_id, self::META_PACK, sanitize_key( $pack_id ) );
		update_post_meta( $post_id, self::META_SECTIONS, $sections );
	}

	public static function default_label_for_type( string $type, int $n ): string {
		$base = 'section' === $type ? 'Section' : 'Body';
		return $n . ' - ' . $base;
	}
}
