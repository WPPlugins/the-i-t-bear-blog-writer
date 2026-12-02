<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Featured photo dual focus, post column layout, and lede.
 */
final class TIBBW_Media {

	public const META_FOCAL  = '_tibbw_focal';
	public const META_LAYOUT = '_tibbw_layout';
	public const META_LEDE   = '_tibbw_lede';

	/**
	 * @return list<string>
	 */
	public static function layout_keys(): array {
		return array( 'left_narrow', 'left_medium', 'left_wide', 'centre_medium', 'centre_wide' );
	}

	/**
	 * @return array<string,string>
	 */
	public static function layout_labels(): array {
		return array(
			'left_narrow'   => 'Left · narrow',
			'left_medium'   => 'Left · medium',
			'left_wide'     => 'Left · wide',
			'centre_medium' => 'Centre · medium',
			'centre_wide'   => 'Centre · wide',
		);
	}

	public static function sanitize_layout( string $layout ): string {
		$layout = sanitize_key( $layout );
		return in_array( $layout, self::layout_keys(), true ) ? $layout : 'left_medium';
	}

	public static function get_layout( int $post_id ): string {
		if ( ! $post_id ) {
			return 'left_medium';
		}
		return self::sanitize_layout( (string) get_post_meta( $post_id, self::META_LAYOUT, true ) );
	}

	public static function get_lede( int $post_id ): string {
		if ( ! $post_id ) {
			return '';
		}
		$lede = get_post_meta( $post_id, self::META_LEDE, true );
		return is_string( $lede ) ? trim( $lede ) : '';
	}

	public static function save_lede( int $post_id, string $lede ): void {
		$lede = sanitize_text_field( $lede );
		$lede = function_exists( 'mb_substr' ) ? mb_substr( $lede, 0, 120 ) : substr( $lede, 0, 120 );
		if ( '' === $lede ) {
			delete_post_meta( $post_id, self::META_LEDE );
			return;
		}
		update_post_meta( $post_id, self::META_LEDE, $lede );
	}

	public static function init(): void {
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 12 );
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'filter_thumbnail' ), 12, 5 );
	}

	/**
	 * Desktop (x,y) and mobile (mx,my) focus points.
	 *
	 * @return array{x:float,y:float,mx:float,my:float}
	 */
	public static function get_focal( int $post_id ): array {
		$raw = get_post_meta( $post_id, self::META_FOCAL, true );
		if ( ! is_array( $raw ) ) {
			return array(
				'x'  => 50.0,
				'y'  => 50.0,
				'mx' => 50.0,
				'my' => 50.0,
			);
		}
		$x = self::clamp_pct( isset( $raw['x'] ) ? (float) $raw['x'] : 50.0 );
		$y = self::clamp_pct( isset( $raw['y'] ) ? (float) $raw['y'] : 50.0 );
		return array(
			'x'  => $x,
			'y'  => $y,
			'mx' => self::clamp_pct( isset( $raw['mx'] ) ? (float) $raw['mx'] : $x ),
			'my' => self::clamp_pct( isset( $raw['my'] ) ? (float) $raw['my'] : $y ),
		);
	}

	/**
	 * Persist post layout + featured photo focal point from a verified write-desk request.
	 *
	 * @param array<string,mixed> $request Verified, unslashed request array.
	 */
	public static function save_from_request( int $post_id, array $request ): void {
		if ( isset( $request['tibbw_layout'] ) ) {
			update_post_meta(
				$post_id,
				self::META_LAYOUT,
				self::sanitize_layout( (string) $request['tibbw_layout'] )
			);
		}

		if ( ! isset( $request['tibbw_focal_x'], $request['tibbw_focal_y'] ) ) {
			return;
		}
		$fx = (float) $request['tibbw_focal_x'];
		$fy = (float) $request['tibbw_focal_y'];
		$mx = isset( $request['tibbw_focal_mx'] ) ? (float) $request['tibbw_focal_mx'] : $fx;
		$my = isset( $request['tibbw_focal_my'] ) ? (float) $request['tibbw_focal_my'] : $fy;
		update_post_meta(
			$post_id,
			self::META_FOCAL,
			array(
				'x'  => self::clamp_pct( $fx ),
				'y'  => self::clamp_pct( $fy ),
				'mx' => self::clamp_pct( $mx ),
				'my' => self::clamp_pct( $my ),
			)
		);
	}

	/**
	 * @param string              $html
	 * @param int                 $post_id
	 * @param int                 $post_thumbnail_id
	 * @param string|int[]        $size
	 * @param array<string,mixed> $attr
	 */
	public static function filter_thumbnail( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
		unset( $post_thumbnail_id, $size, $attr );
		$post_id = (int) $post_id;
		if ( ! $post_id || '1' !== (string) get_post_meta( $post_id, '_tibbw_writer', true ) ) {
			return $html;
		}
		$html = (string) $html;
		if ( false !== strpos( $html, 'tibbw-has-focal' ) ) {
			return $html;
		}
		$focal = self::get_focal( $post_id );
		$is_default = (
			50.0 === $focal['x'] && 50.0 === $focal['y']
			&& 50.0 === $focal['mx'] && 50.0 === $focal['my']
		);
		if ( $is_default ) {
			return $html;
		}
		$style = sprintf(
			'--tibbw-fx:%s%%;--tibbw-fy:%s%%;--tibbw-mfx:%s%%;--tibbw-mfy:%s%%;object-position:var(--tibbw-fx) var(--tibbw-fy);',
			(string) $focal['x'],
			(string) $focal['y'],
			(string) $focal['mx'],
			(string) $focal['my']
		);
		if ( false !== strpos( $html, 'class="' ) ) {
			$html = preg_replace( '/class="/', 'class="tibbw-has-focal ', $html, 1 );
		} else {
			$html = preg_replace( '/<img\b/', '<img class="tibbw-has-focal"', $html, 1 );
		}
		if ( false !== strpos( $html, 'style="' ) ) {
			return preg_replace( '/style="/', 'style="' . esc_attr( $style ), $html, 1 );
		}
		return preg_replace( '/<img\b/', '<img style="' . esc_attr( $style ) . '"', $html, 1 );
	}

	public static function filter_content( string $content ): string {
		if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		if ( ! $post_id || '1' !== (string) get_post_meta( $post_id, '_tibbw_writer', true ) ) {
			return $content;
		}
		if ( false !== strpos( $content, 'tibbw-post-column' ) ) {
			return $content;
		}
		$layout = self::get_layout( (int) $post_id );
		$slug   = str_replace( '_', '-', $layout );
		$top    = self::render_post_top( (int) $post_id );
		return '<div class="tibbw-look-surface">'
			. $top
			. '<div class="tibbw-post-column is-layout-' . esc_attr( $slug ) . '" data-tibbw-layout="' . esc_attr( $layout ) . '">'
			. $content
			. '</div>'
			. '</div>';
	}

	public static function render_post_top( int $post_id ): string {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		$title  = get_the_title( $post );
		$lede   = self::get_lede( $post_id );
		$byline = class_exists( 'TIBBW_Byline' ) ? TIBBW_Byline::for_post( $post_id ) : '';
		$date   = get_the_date( '', $post );
		$focal  = self::get_focal( $post_id );
		$style  = sprintf(
			'--tibbw-fx:%s%%;--tibbw-fy:%s%%;--tibbw-mfx:%s%%;--tibbw-mfy:%s%%;object-position:var(--tibbw-fx) var(--tibbw-fy);',
			(string) $focal['x'],
			(string) $focal['y'],
			(string) $focal['mx'],
			(string) $focal['my']
		);
		$thumb = '';
		if ( has_post_thumbnail( $post_id ) ) {
			$thumb = get_the_post_thumbnail(
				$post_id,
				'large',
				array(
					'class' => 'tibbw-post-featured tibbw-has-focal',
					'style' => $style,
					'alt'   => $title,
				)
			);
		}

		$html  = '<header class="tibbw-post-header' . ( $thumb ? ' has-media' : '' ) . '">';
		$html .= '<div class="tibbw-post-meta">';
		if ( $date ) {
			$html .= '<p class="tibbw-post-date">' . esc_html( $date ) . '</p>';
		}
		$html .= '<div class="tibbw-post-meta-mid">';
		if ( $title ) {
			$html .= '<h1 class="tibbw-post-title">' . esc_html( $title ) . '</h1>';
		}
		if ( $lede ) {
			$html .= '<p class="tibbw-post-lede">' . esc_html( $lede ) . '</p>';
		}
		$html .= '</div>';
		$html .= '<div class="tibbw-post-meta-foot">';
		if ( $byline ) {
			$html .= '<p class="tibbw-post-byline">By ' . esc_html( $byline ) . '</p>';
		}
		$html .= '</div></div>';
		$html .= '<div class="tibbw-post-media">';
		if ( $thumb ) {
			$html .= $thumb;
		}
		$html .= '</div></header>';
		return $html;
	}

	private static function clamp_pct( float $n ): float {
		if ( $n < 0 ) {
			return 0.0;
		}
		if ( $n > 100 ) {
			return 100.0;
		}
		return round( $n, 2 );
	}
}
