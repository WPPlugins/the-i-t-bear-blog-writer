<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Write desk & public post Look: Match active theme colours and fonts.
 */
final class TIBBW_Look {

	public const OPTION_SAMPLE = 'tibbw_look_sample';

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_match_fonts' ), 25 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_look_vars' ), 30 );
	}

	public static function is_look_surface(): bool {
		if ( class_exists( 'TIBBW_Page' ) && TIBBW_Page::is_write_page() ) {
			return true;
		}
		if ( class_exists( 'TIBBW_Blog_List' ) && TIBBW_Blog_List::is_list_page() ) {
			return true;
		}
		if ( ! is_singular( 'post' ) ) {
			return false;
		}
		$post_id = (int) get_queried_object_id();
		return $post_id > 0 && '1' === (string) get_post_meta( $post_id, '_tibbw_writer', true );
	}

	/**
	 * @return array<string,string>
	 */
	public static function defaults(): array {
		return array(
			'bg'           => '#f3efe8',
			'text'         => '#1c1917',
			'muted'        => '#57534e',
			'accent'       => '#b45309',
			'accent_text'  => '#fff8f0',
			'panel'        => '#faf7f2',
			'border'       => '#e7e0d6',
			'topbar'       => '#1c1917',
			'topbar_text'  => '#faf7f2',
			'font_body'    => 'system',
			'font_heading' => 'system',
			'radius'       => 'medium',
		);
	}

	/**
	 * @return array<string,string>
	 */
	public static function font_choices(): array {
		return array(
			'theme'     => 'Theme default',
			'system'    => 'System UI',
			'georgia'   => 'Georgia',
			'garamond'  => 'Garamond',
			'verdana'   => 'Verdana',
			'trebuchet' => 'Trebuchet',
		);
	}

	public static function font_stack( string $key ): string {
		$map = array(
			'theme'     => 'inherit',
			'system'    => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
			'georgia'   => 'Georgia, "Times New Roman", serif',
			'garamond'  => 'Garamond, "Palatino Linotype", Palatino, serif',
			'verdana'   => 'Verdana, Geneva, sans-serif',
			'trebuchet' => '"Trebuchet MS", "Segoe UI", sans-serif',
		);
		return $map[ $key ] ?? $map['system'];
	}

	public static function radius_px( string $key ): string {
		if ( 'slight' === $key ) {
			return '6px';
		}
		if ( 'round' === $key ) {
			return '999px';
		}
		return '10px';
	}

	/**
	 * @param array<string,mixed> $raw
	 * @return array<string,string>
	 */
	public static function sanitize_pack( array $raw ): array {
		$out = self::defaults();
		foreach ( array( 'bg', 'text', 'muted', 'accent', 'accent_text', 'panel', 'border', 'topbar', 'topbar_text' ) as $key ) {
			if ( empty( $raw[ $key ] ) || ! is_string( $raw[ $key ] ) ) {
				continue;
			}
			$hex = sanitize_hex_color( $raw[ $key ] );
			if ( $hex ) {
				$out[ $key ] = $hex;
			}
		}
		$fonts = array_keys( self::font_choices() );
		if ( ! empty( $raw['font_body'] ) && in_array( sanitize_key( (string) $raw['font_body'] ), $fonts, true ) ) {
			$out['font_body'] = sanitize_key( (string) $raw['font_body'] );
		}
		if ( ! empty( $raw['font_heading'] ) && in_array( sanitize_key( (string) $raw['font_heading'] ), $fonts, true ) ) {
			$out['font_heading'] = sanitize_key( (string) $raw['font_heading'] );
		}
		$radius        = isset( $raw['radius'] ) ? sanitize_key( (string) $raw['radius'] ) : 'medium';
		$out['radius'] = in_array( $radius, array( 'slight', 'medium', 'round' ), true ) ? $radius : 'medium';
		if ( ! empty( $raw['font_body_stack'] ) && is_string( $raw['font_body_stack'] ) ) {
			$stack = self::sanitize_font_stack( sanitize_text_field( $raw['font_body_stack'] ) );
			if ( '' !== $stack ) {
				$out['font_body_stack'] = $stack;
			}
		}
		if ( ! empty( $raw['font_heading_stack'] ) && is_string( $raw['font_heading_stack'] ) ) {
			$stack = self::sanitize_font_stack( sanitize_text_field( $raw['font_heading_stack'] ) );
			if ( '' !== $stack ) {
				$out['font_heading_stack'] = $stack;
			}
		}
		return $out;
	}

	/**
	 * @return array<string,string>
	 */
	public static function sample_from_wp(): array {
		$pack = self::defaults();

		if ( function_exists( 'wp_get_global_styles' ) ) {
			$styles = wp_get_global_styles();
			if ( is_array( $styles ) ) {
				if ( ! empty( $styles['color']['background'] ) ) {
					$hex = self::css_to_hex( (string) $styles['color']['background'] );
					if ( $hex ) {
						$pack['bg']    = $hex;
						$pack['panel'] = $hex;
					}
				}
				if ( ! empty( $styles['color']['text'] ) ) {
					$hex = self::css_to_hex( (string) $styles['color']['text'] );
					if ( $hex ) {
						$pack['text']   = $hex;
						$pack['topbar'] = $hex;
					}
				}
				if ( ! empty( $styles['elements']['link']['color']['text'] ) ) {
					$hex = self::css_to_hex( (string) $styles['elements']['link']['color']['text'] );
					if ( $hex ) {
						$pack['accent'] = $hex;
					}
				}
				if ( ! empty( $styles['elements']['button']['color']['background'] ) ) {
					$hex = self::css_to_hex( (string) $styles['elements']['button']['color']['background'] );
					if ( $hex ) {
						$pack['accent'] = $hex;
					}
				}
				if ( ! empty( $styles['elements']['button']['color']['text'] ) ) {
					$hex = self::css_to_hex( (string) $styles['elements']['button']['color']['text'] );
					if ( $hex ) {
						$pack['accent_text'] = $hex;
					}
				}
			}
		}

		$bg_mod = (string) get_theme_mod( 'background_color', '' );
		if ( '' !== $bg_mod ) {
			$hex = sanitize_hex_color( '#' . ltrim( $bg_mod, '#' ) );
			if ( $hex ) {
				$pack['bg']    = $hex;
				$pack['panel'] = $hex;
			}
		}
		$header = (string) get_theme_mod( 'header_textcolor', '' );
		if ( $header && 'blank' !== $header ) {
			$hex = sanitize_hex_color( '#' . ltrim( $header, '#' ) );
			if ( $hex ) {
				$pack['text'] = $hex;
			}
		}

		$pack['font_body']    = 'theme';
		$pack['font_heading'] = 'theme';
		$stacks               = self::theme_font_stacks_from_css();
		if ( ! empty( $stacks['body'] ) ) {
			$pack['font_body_stack'] = $stacks['body'];
		}
		if ( ! empty( $stacks['heading'] ) ) {
			$pack['font_heading_stack'] = $stacks['heading'];
		}
		$colours = self::theme_colour_vars_from_css();
		if ( ! empty( $colours['bg'] ) ) {
			$pack['bg']    = $colours['bg'];
			$pack['panel'] = $colours['bg'];
		}
		if ( ! empty( $colours['text'] ) ) {
			$pack['text']   = $colours['text'];
			$pack['topbar'] = $colours['text'];
		}
		if ( ! empty( $colours['muted'] ) ) {
			$pack['muted'] = $colours['muted'];
		}
		if ( ! empty( $colours['accent'] ) ) {
			$pack['accent'] = $colours['accent'];
		}
		if ( ! empty( $colours['border'] ) ) {
			$pack['border'] = $colours['border'];
		}

		// Page builders often own the real canvas; prefer Elementor kit when present.
		$elementor = self::elementor_kit_colours();
		if ( ! empty( $elementor['bg'] ) ) {
			$pack['bg']    = $elementor['bg'];
			$pack['panel'] = $elementor['bg'];
		}
		if ( ! empty( $elementor['text'] ) ) {
			$pack['text']   = $elementor['text'];
			$pack['topbar'] = $elementor['text'];
		}
		if ( ! empty( $elementor['muted'] ) ) {
			$pack['muted'] = $elementor['muted'];
		}
		if ( ! empty( $elementor['accent'] ) ) {
			$pack['accent'] = $elementor['accent'];
		}

		return self::ensure_readable_pack( self::sanitize_pack( $pack ) );
	}

	/**
	 * Read Elementor kit system colours when Elementor is active.
	 *
	 * @return array<string,string>
	 */
	public static function elementor_kit_colours(): array {
		$out = array();
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return $out;
		}

		try {
			$plugin = \Elementor\Plugin::$instance;
			if ( empty( $plugin->kits_manager ) || ! is_object( $plugin->kits_manager ) ) {
				return $out;
			}
			$manager = $plugin->kits_manager;
			$kit     = null;
			if ( method_exists( $manager, 'get_active_kit_for_frontend' ) ) {
				$kit = $manager->get_active_kit_for_frontend();
			} elseif ( method_exists( $manager, 'get_active_kit' ) ) {
				$kit = $manager->get_active_kit();
			}
			if ( ! is_object( $kit ) || ! method_exists( $kit, 'get_settings_for_display' ) ) {
				return $out;
			}

			$system = $kit->get_settings_for_display( 'system_colors' );
			if ( is_array( $system ) ) {
				foreach ( $system as $row ) {
					if ( ! is_array( $row ) || empty( $row['_id'] ) || empty( $row['color'] ) ) {
						continue;
					}
					$hex = self::css_to_hex( (string) $row['color'] );
					if ( ! $hex ) {
						continue;
					}
					$id = (string) $row['_id'];
					if ( 'text' === $id ) {
						$out['text'] = $hex;
					} elseif ( 'secondary' === $id ) {
						$out['muted'] = $hex;
					} elseif ( 'accent' === $id ) {
						$out['accent'] = $hex;
					}
				}
			}

			$bg_keys = array( 'background_color', 'body_background_color', 'body_color' );
			foreach ( $bg_keys as $key ) {
				$raw = $kit->get_settings_for_display( $key );
				if ( ! is_string( $raw ) || '' === $raw ) {
					continue;
				}
				$hex = self::css_to_hex( $raw );
				if ( $hex ) {
					$out['bg'] = $hex;
					break;
				}
			}
		} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Elementor optional; ignore kit read failures.
			unset( $e );
		}

		return $out;
	}

	/**
	 * @return array<string,string>
	 */
	public static function theme_colour_vars_from_css(): array {
		$out   = array();
		$files = array(
			get_stylesheet_directory() . '/style.css',
			get_template_directory() . '/style.css',
		);
		$seen = array();
		$map  = array(
			'bg'     => array( '--bear-white', '--bear-light' ),
			'text'   => array( '--bear-text', '--bear-dark' ),
			'muted'  => array( '--bear-muted' ),
			'accent' => array( '--bear-primary', '--bear-deep' ),
			'border' => array( '--bear-border' ),
		);
		foreach ( $files as $path ) {
			$real = realpath( $path );
			if ( ! $real || isset( $seen[ $real ] ) || ! is_readable( $real ) ) {
				continue;
			}
			$seen[ $real ] = true;
			$raw           = (string) file_get_contents( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( '' === $raw ) {
				continue;
			}
			foreach ( $map as $key => $vars ) {
				if ( ! empty( $out[ $key ] ) ) {
					continue;
				}
				foreach ( $vars as $var ) {
					if ( preg_match( '/' . preg_quote( $var, '/' ) . '\s*:\s*([^;]+);/i', $raw, $m ) ) {
						$hex = self::css_to_hex( trim( $m[1] ) );
						if ( $hex ) {
							$out[ $key ] = $hex;
							break;
						}
					}
				}
			}
		}
		return $out;
	}

	public static function luminance( string $hex ): float {
		$hex = sanitize_hex_color( $hex );
		if ( ! $hex ) {
			return 0.0;
		}
		$r   = hexdec( substr( $hex, 1, 2 ) ) / 255;
		$g   = hexdec( substr( $hex, 3, 2 ) ) / 255;
		$b   = hexdec( substr( $hex, 5, 2 ) ) / 255;
		$lin = static function ( float $c ): float {
			return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		};
		return 0.2126 * $lin( $r ) + 0.7152 * $lin( $g ) + 0.0722 * $lin( $b );
	}

	public static function contrast_ratio( string $a, string $b ): float {
		$l1 = self::luminance( $a );
		$l2 = self::luminance( $b );
		$hi = max( $l1, $l2 );
		$lo = min( $l1, $l2 );
		return ( $hi + 0.05 ) / ( $lo + 0.05 );
	}

	public static function contrast_text( string $bg ): string {
		return self::luminance( $bg ) >= 0.45 ? '#1c1917' : '#fff8f0';
	}

	/**
	 * @param array<string,string> $pack
	 * @return array<string,string>
	 */
	public static function ensure_readable_pack( array $pack ): array {
		$pack  = self::sanitize_pack( $pack );
		$defs  = self::defaults();
		$theme = self::theme_colour_vars_from_css();

		// Keep dark theme backgrounds. Fix text for contrast — never swap black for cream.
		if ( self::contrast_ratio( $pack['bg'], $pack['text'] ) < 3.0 ) {
			$pack['text'] = self::contrast_text( $pack['bg'] );
		}
		if ( self::contrast_ratio( $pack['bg'], $pack['muted'] ) < 2.2 ) {
			$pack['muted'] = $theme['muted'] ?? $defs['muted'];
			if ( self::contrast_ratio( $pack['bg'], $pack['muted'] ) < 2.2 ) {
				$pack['muted'] = self::luminance( $pack['bg'] ) >= 0.45 ? '#57534e' : '#d6d3d1';
			}
		}
		if ( self::contrast_ratio( $pack['bg'], $pack['panel'] ) < 1.05 ) {
			$pack['panel'] = $defs['panel'];
			if ( self::contrast_ratio( $pack['bg'], $pack['panel'] ) < 1.05 ) {
				$pack['panel'] = self::luminance( $pack['bg'] ) >= 0.45 ? '#faf7f2' : '#2a211b';
			}
		}
		if ( strtolower( $pack['topbar'] ) === strtolower( $pack['text'] ) ) {
			$pack['topbar']      = $defs['topbar'];
			$pack['topbar_text'] = $defs['topbar_text'];
		}
		if ( self::contrast_ratio( $pack['topbar'], $pack['topbar_text'] ) < 3.0 ) {
			$pack['topbar_text'] = self::contrast_text( $pack['topbar'] );
		}
		if ( self::contrast_ratio( $pack['accent'], $pack['accent_text'] ) < 3.0 ) {
			$pack['accent_text'] = self::contrast_text( $pack['accent'] );
		}
		return $pack;
	}

	/**
	 * @param array<string,string> $pack
	 */
	public static function pack_needs_repair( array $pack ): bool {
		$pack = self::sanitize_pack( $pack );
		if ( '#000000' === strtolower( $pack['bg'] ) && self::luminance( $pack['text'] ) < 0.5 ) {
			return true;
		}
		return self::contrast_ratio( $pack['bg'], $pack['text'] ) < 3.0;
	}

	public static function is_junk_font_stack( string $stack ): bool {
		$s = strtolower( trim( str_replace( array( '"', "'" ), '', $stack ) ) );
		if ( '' === $s ) {
			return true;
		}
		if ( false !== strpos( $s, '-webkit-' ) || false !== strpos( $s, '-moz-' ) ) {
			return true;
		}
		return (bool) preg_match(
			'/^(serif|sans-serif|monospace|cursive|fantasy|system-ui|ui-sans-serif|ui-serif|ui-monospace|emoji|math|fangsong)(\s*,\s*(serif|sans-serif|monospace|cursive|fantasy|system-ui))?$/',
			$s
		);
	}

	/**
	 * Allow only safe CSS font-family tokens (prevents inline style rule injection).
	 */
	public static function sanitize_font_stack( string $stack ): string {
		$stack = trim( html_entity_decode( $stack, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$stack = preg_replace( '/[\x00-\x1F\x7F]/', '', $stack ) ?? '';
		$stack = trim( $stack );
		if ( '' === $stack || self::is_junk_font_stack( $stack ) ) {
			return '';
		}
		if ( preg_match( '/[;{}\\\\]|\/\*|\*\/|<\/|url\s*\(|@|expression|javascript:/i', $stack ) ) {
			return '';
		}
		if ( ! preg_match( '/^[\w\s,\-\'"\.]+$/u', $stack ) ) {
			return '';
		}
		if ( strlen( $stack ) > 240 ) {
			return '';
		}
		return $stack;
	}

	/**
	 * @param array<string,string> $pack
	 * @return array<string,string>
	 */
	public static function ensure_theme_font_stacks( array $pack ): array {
		$pack   = self::sanitize_pack( $pack );
		$stacks = self::theme_font_stacks_from_css();
		$body   = isset( $pack['font_body_stack'] ) ? (string) $pack['font_body_stack'] : '';
		$head   = isset( $pack['font_heading_stack'] ) ? (string) $pack['font_heading_stack'] : '';
		if ( self::is_junk_font_stack( $body ) && ! empty( $stacks['body'] ) ) {
			$pack['font_body_stack'] = $stacks['body'];
			$pack['font_body']       = 'theme';
		}
		if ( self::is_junk_font_stack( $head ) && ! empty( $stacks['heading'] ) ) {
			$pack['font_heading_stack'] = $stacks['heading'];
			$pack['font_heading']       = 'theme';
		}
		return $pack;
	}

	/**
	 * @return array{body?:string,heading?:string}
	 */
	public static function theme_font_stacks_from_css(): array {
		$out   = array();
		$files = array(
			get_stylesheet_directory() . '/style.css',
			get_template_directory() . '/style.css',
		);
		$seen  = array();
		foreach ( $files as $path ) {
			$real = realpath( $path );
			if ( ! $real || isset( $seen[ $real ] ) || ! is_readable( $real ) ) {
				continue;
			}
			$seen[ $real ] = true;
			$raw           = (string) file_get_contents( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( '' === $raw ) {
				continue;
			}
			if ( empty( $out['body'] ) && preg_match( '/--bear-font\s*:\s*([^;]+);/i', $raw, $m ) ) {
				$out['body'] = trim( $m[1] );
			}
			if ( empty( $out['heading'] ) && preg_match( '/--bear-heading\s*:\s*([^;]+);/i', $raw, $m ) ) {
				$out['heading'] = trim( $m[1] );
			}
			if ( empty( $out['body'] ) && preg_match( '/--wp--preset--font-family--body\s*:\s*([^;]+);/i', $raw, $m ) ) {
				$out['body'] = trim( $m[1] );
			}
			if ( empty( $out['heading'] ) && preg_match( '/--wp--preset--font-family--heading\s*:\s*([^;]+);/i', $raw, $m ) ) {
				$out['heading'] = trim( $m[1] );
			}
		}
		return $out;
	}

	public static function theme_font_face_css(): string {
		$files = array(
			array(
				'path' => get_stylesheet_directory() . '/style.css',
				'uri'  => get_stylesheet_directory_uri(),
			),
			array(
				'path' => get_template_directory() . '/style.css',
				'uri'  => get_template_directory_uri(),
			),
		);
		$seen  = array();
		$css   = '';
		foreach ( $files as $file ) {
			$real = realpath( $file['path'] );
			if ( ! $real || isset( $seen[ $real ] ) || ! is_readable( $real ) ) {
				continue;
			}
			$seen[ $real ] = true;
			$raw           = (string) file_get_contents( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( '' === $raw || false === stripos( $raw, '@font-face' ) ) {
				continue;
			}
			if ( ! preg_match_all( '/@font-face\s*\{[^}]+\}/i', $raw, $matches ) ) {
				continue;
			}
			$base = trailingslashit( $file['uri'] );
			foreach ( $matches[0] as $block ) {
				if ( false !== strpos( $block, '<' ) || false !== strpos( $block, '>' ) ) {
					continue;
				}
				if ( preg_match( '/url\(\s*[\'"]?(?:https?:|\/\/)/i', $block ) ) {
					continue;
				}
				$css .= preg_replace_callback(
					'/url\(\s*[\'"]?(?!data:|https?:|\/\/|\/)([^\'")]+)[\'"]?\s*\)/i',
					static function ( array $m ) use ( $base ): string {
						$rel = ltrim( str_replace( '\\', '/', $m[1] ), './' );
						return 'url("' . esc_url( $base . $rel ) . '")';
					},
					$block
				) . "\n";
			}
		}
		return trim( wp_strip_all_tags( $css ) );
	}

	public static function css_to_hex( string $css ): string {
		$css = trim( $css );
		if ( '' === $css ) {
			return '';
		}
		if ( '#' === $css[0] ) {
			$hex = sanitize_hex_color( $css );
			return $hex ? $hex : '';
		}
		if ( preg_match( '/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([0-9.]+))?\s*\)/i', $css, $m ) ) {
			if ( isset( $m[4] ) && (float) $m[4] < 0.12 ) {
				return '';
			}
			return sprintf( '#%02x%02x%02x', (int) $m[1], (int) $m[2], (int) $m[3] );
		}
		return '';
	}

	/**
	 * @return array<string,string>
	 */
	public static function desk_pack(): array {
		$sample = get_option( self::OPTION_SAMPLE, null );
		if ( ! is_array( $sample ) || empty( $sample ) ) {
			$sample = self::sample_from_wp();
			update_option( self::OPTION_SAMPLE, $sample, false );
			return self::prepare_match_pack( $sample );
		}
		$pack = self::sanitize_pack( $sample );
		if ( self::pack_needs_repair( $pack ) ) {
			$pack = self::sample_from_wp();
			update_option( self::OPTION_SAMPLE, $pack, false );
			return self::prepare_match_pack( $pack );
		}
		$before = $pack;
		$pack   = self::ensure_theme_font_stacks( self::ensure_readable_pack( $pack ) );
		if (
			( $before['font_body_stack'] ?? '' ) !== ( $pack['font_body_stack'] ?? '' )
			|| ( $before['font_heading_stack'] ?? '' ) !== ( $pack['font_heading_stack'] ?? '' )
			|| ( $before['bg'] ?? '' ) !== ( $pack['bg'] ?? '' )
			|| ( $before['text'] ?? '' ) !== ( $pack['text'] ?? '' )
		) {
			update_option( self::OPTION_SAMPLE, $pack, false );
		}
		return self::prepare_match_pack( $pack );
	}

	/**
	 * @param array<string,string> $pack
	 * @return array<string,string>
	 */
	public static function prepare_match_pack( array $pack ): array {
		$pack['font_body']    = 'theme';
		$pack['font_heading'] = 'theme';
		return self::ensure_theme_font_stacks( $pack );
	}

	/**
	 * @param array<string,string> $pack
	 */
	public static function css_variables( array $pack, string $selector = ':root' ): string {
		$body = self::font_stack( $pack['font_body'] );
		$head = self::font_stack( $pack['font_heading'] );
		if ( 'theme' === $pack['font_body'] ) {
			$stack = ! empty( $pack['font_body_stack'] ) ? self::sanitize_font_stack( (string) $pack['font_body_stack'] ) : '';
			if ( '' !== $stack ) {
				$body = $stack;
			} else {
				$stacks = self::theme_font_stacks_from_css();
				if ( ! empty( $stacks['body'] ) ) {
					$safe = self::sanitize_font_stack( (string) $stacks['body'] );
					if ( '' !== $safe ) {
						$body = $safe;
					}
				}
			}
		}
		if ( 'theme' === $pack['font_heading'] ) {
			$stack = ! empty( $pack['font_heading_stack'] ) ? self::sanitize_font_stack( (string) $pack['font_heading_stack'] ) : '';
			if ( '' !== $stack ) {
				$head = $stack;
			} else {
				$stacks = self::theme_font_stacks_from_css();
				if ( ! empty( $stacks['heading'] ) ) {
					$safe = self::sanitize_font_stack( (string) $stacks['heading'] );
					if ( '' !== $safe ) {
						$head = $safe;
					}
				}
			}
		}
		$body = self::sanitize_font_stack( $body );
		$head = self::sanitize_font_stack( $head );
		if ( '' === $body ) {
			$body = self::font_stack( 'system' );
		}
		if ( '' === $head ) {
			$head = self::font_stack( 'system' );
		}
		$radius = self::radius_px( $pack['radius'] );
		$hex    = static function ( string $value, string $fallback ): string {
			$clean = sanitize_hex_color( $value );
			return is_string( $clean ) && '' !== $clean ? $clean : $fallback;
		};
		$bg_hex   = $hex( $pack['bg'], '#ffffff' );
		$on_panel = self::contrast_text( $hex( $pack['panel'], '#ffffff' ) );
		$lines    = array(
			'--tibbw-look-bg:' . $bg_hex,
			'--tibbw-look-bg-solid:' . $bg_hex,
			'--tibbw-look-text:' . $hex( $pack['text'], '#111111' ),
			'--tibbw-look-muted:' . $hex( $pack['muted'], '#666666' ),
			'--tibbw-look-accent:' . $hex( $pack['accent'], '#c9a227' ),
			'--tibbw-look-accent-text:' . $hex( $pack['accent_text'], '#111111' ),
			'--tibbw-look-panel:' . $hex( $pack['panel'], '#ffffff' ),
			'--tibbw-look-on-panel:' . $hex( $on_panel, '#111111' ),
			'--tibbw-look-border:' . $hex( $pack['border'], '#dddddd' ),
			'--tibbw-look-topbar:' . $hex( $pack['topbar'], '#111111' ),
			'--tibbw-look-topbar-text:' . $hex( $pack['topbar_text'], '#ffffff' ),
			'--tibbw-look-font-body:' . $body,
			'--tibbw-look-font-heading:' . $head,
			'--tibbw-look-radius:' . $radius,
		);
		$selector = trim( $selector );
		if ( '' === $selector || ! preg_match( '/^[:.#a-zA-Z0-9_\-\s>+~\[\]]+$/', $selector ) ) {
			$selector = ':root';
		}
		return $selector . '{' . implode( ';', $lines ) . ';}';
	}

	public static function enqueue_match_fonts(): void {
		if ( ! self::is_look_surface() ) {
			return;
		}
		$css = self::theme_font_face_css();
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'tibbw-match-fonts', false, array(), TIBBW_VERSION );
		wp_enqueue_style( 'tibbw-match-fonts' );
		wp_add_inline_style( 'tibbw-match-fonts', $css );
	}

	public static function enqueue_look_vars(): void {
		if ( ! self::is_look_surface() ) {
			return;
		}
		$pack     = self::desk_pack();
		$is_write = class_exists( 'TIBBW_Page' ) && TIBBW_Page::is_write_page();
		if ( $is_write ) {
			$css = self::css_variables( $pack, ':root' )
				. self::css_variables( $pack, '.tibbw-look-surface' );
		} else {
			$css = self::css_variables( $pack, ':root' );
		}
		if ( $is_write && wp_style_is( 'tibbw-desk', 'enqueued' ) ) {
			wp_add_inline_style( 'tibbw-desk', $css );
			return;
		}
		if ( wp_style_is( 'tibbw-public', 'enqueued' ) ) {
			wp_add_inline_style( 'tibbw-public', $css );
			return;
		}
		wp_register_style( 'tibbw-look-vars', false, array(), TIBBW_VERSION );
		wp_enqueue_style( 'tibbw-look-vars' );
		wp_add_inline_style( 'tibbw-look-vars', $css );
	}

	/**
	 * @param array<string,mixed> $posted
	 * @return array<string,string>
	 */
	public static function save_sample( array $posted ): array {
		$pack = self::sanitize_pack( $posted );
		if ( ! empty( $posted['font_body_stack'] ) && is_string( $posted['font_body_stack'] ) ) {
			$stack = self::sanitize_font_stack( sanitize_text_field( $posted['font_body_stack'] ) );
			if ( '' !== $stack ) {
				$pack['font_body_stack'] = $stack;
				$pack['font_body']       = 'theme';
			}
		}
		if ( ! empty( $posted['font_heading_stack'] ) && is_string( $posted['font_heading_stack'] ) ) {
			$stack = self::sanitize_font_stack( sanitize_text_field( $posted['font_heading_stack'] ) );
			if ( '' !== $stack ) {
				$pack['font_heading_stack'] = $stack;
				$pack['font_heading']       = 'theme';
			}
		}
		$pack = self::ensure_theme_font_stacks( self::ensure_readable_pack( $pack ) );
		if ( self::pack_needs_repair( $pack ) ) {
			$pack = self::sample_from_wp();
		}
		update_option( self::OPTION_SAMPLE, $pack, false );
		return $pack;
	}
}
