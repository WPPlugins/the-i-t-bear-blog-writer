<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public simple Blog list page + settings.
 */
final class TIBBW_Blog_List {

	public const SHORTCODE       = 'tibbw_blog_list';
	public const OPTION_PAGE     = 'tibbw_blog_list_page_id';
	public const OPTION_SETTINGS = 'tibbw_blog_list_settings';
	public const DEFAULT_SLUG    = 'blog';
	public const LEDE_MAX        = 400;

	public static function init(): void {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		// Keep post permalinks under the Blog list slug (e.g. /blog/%postname%/).
		add_action( 'init', array( __CLASS__, 'sync_post_permalinks' ), 1 );
	}

	/**
	 * Force WordPress post URLs to /{blog-list-slug}/%postname%/.
	 * Slug blog → /blog/title/; slug news → /news/title/.
	 *
	 * Uses WP_Rewrite::set_permalink_structure() so rules rebuild from the new
	 * structure (update_option + soft flush can leave stale root post rules).
	 *
	 * @return bool True when the permalink structure or rewrite rules were changed.
	 */
	public static function sync_post_permalinks(): bool {
		$slug = self::settings()['slug'];
		if ( '' === $slug ) {
			$slug = self::DEFAULT_SLUG;
		}
		$desired  = '/' . $slug . '/%postname%/';
		$current  = (string) get_option( 'permalink_structure', '' );
		$rules_ok = self::permalink_rules_match_slug( $slug );
		if ( $current === $desired && $rules_ok ) {
			return false;
		}

		global $wp_rewrite;
		if ( $wp_rewrite instanceof WP_Rewrite ) {
			$wp_rewrite->set_permalink_structure( $desired );
			$wp_rewrite->flush_rules( true );
		} else {
			update_option( 'permalink_structure', $desired );
			flush_rewrite_rules( true );
		}

		if ( $current !== $desired ) {
			update_option( 'tibbw_permalink_structure_notice', $slug, false );
		}
		return true;
	}

	/**
	 * True when rewrite rules already route /{slug}/post-name/ to a post.
	 */
	private static function permalink_rules_match_slug( string $slug ): bool {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) || array() === $rules ) {
			return false;
		}
		$prefix = $slug . '/';
		foreach ( $rules as $pat => $dest ) {
			if ( 0 === strpos( (string) $pat, $prefix ) && false !== strpos( (string) $dest, 'name=' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return array{title:string,lede:string,slug:string,per_page:int,show_image:string,show_blurb:string,scope:string}
	 */
	public static function defaults(): array {
		return array(
			'title'      => 'Blog',
			'lede'       => '',
			'slug'       => self::DEFAULT_SLUG,
			'per_page'   => 10,
			'show_image' => '1',
			'show_blurb' => '1',
			'scope'      => 'writer',
		);
	}

	/**
	 * @return array{title:string,lede:string,slug:string,per_page:int,show_image:string,show_blurb:string,scope:string}
	 */
	public static function settings(): array {
		$raw = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		return self::sanitize_settings( $raw );
	}

	/**
	 * @param array<string,mixed> $raw
	 * @return array{title:string,lede:string,slug:string,per_page:int,show_image:string,show_blurb:string,scope:string}
	 */
	public static function sanitize_settings( array $raw ): array {
		$out   = self::defaults();
		$title = isset( $raw['title'] ) ? sanitize_text_field( (string) $raw['title'] ) : $out['title'];
		$out['title'] = '' !== $title ? $title : 'Blog';

		$lede = isset( $raw['lede'] ) ? sanitize_textarea_field( (string) $raw['lede'] ) : '';
		$lede = trim( preg_replace( "/\r\n|\r/", "\n", $lede ) ?? '' );
		$lede = function_exists( 'mb_substr' ) ? mb_substr( $lede, 0, self::LEDE_MAX ) : substr( $lede, 0, self::LEDE_MAX );
		$out['lede'] = $lede;

		$slug = isset( $raw['slug'] ) ? sanitize_title( (string) $raw['slug'] ) : $out['slug'];
		$out['slug'] = '' !== $slug ? $slug : self::DEFAULT_SLUG;

		$per = isset( $raw['per_page'] ) ? absint( $raw['per_page'] ) : $out['per_page'];
		if ( $per < 1 ) {
			$per = 1;
		}
		if ( $per > 50 ) {
			$per = 50;
		}
		$out['per_page'] = $per;

		$out['show_image'] = ( ! empty( $raw['show_image'] ) && '0' !== (string) $raw['show_image'] ) ? '1' : '0';
		$out['show_blurb'] = ( ! empty( $raw['show_blurb'] ) && '0' !== (string) $raw['show_blurb'] ) ? '1' : '0';

		$scope        = isset( $raw['scope'] ) ? sanitize_key( (string) $raw['scope'] ) : 'writer';
		$out['scope'] = in_array( $scope, array( 'writer', 'all' ), true ) ? $scope : 'writer';

		return $out;
	}

	/**
	 * @param array<string,mixed> $raw
	 * @return array{title:string,lede:string,slug:string,per_page:int,show_image:string,show_blurb:string,scope:string}
	 */
	public static function save_settings( array $raw ): array {
		$clean = self::sanitize_settings( $raw );
		update_option( self::OPTION_SETTINGS, $clean, false );
		self::ensure_page( true );
		self::sync_post_permalinks();
		return $clean;
	}

	public static function page_id(): int {
		return (int) get_option( self::OPTION_PAGE );
	}

	public static function url(): string {
		$id = self::page_id();
		return $id ? (string) get_permalink( $id ) : home_url( '/' . self::settings()['slug'] . '/' );
	}

	public static function is_list_page(): bool {
		$id = self::page_id();
		if ( ! $id || self::is_reserved_page( $id ) ) {
			return false;
		}
		return is_page( $id );
	}

	public static function is_reserved_page( int $id ): bool {
		if ( $id <= 0 ) {
			return false;
		}
		$posts = (int) get_option( 'page_for_posts' );
		$front = (int) get_option( 'page_on_front' );
		return ( $posts && $id === $posts ) || ( $front && $id === $front );
	}

	public static function ensure_page( bool $force_sync = false ): void {
		$settings = self::settings();
		$slug     = $settings['slug'];
		$title    = $settings['title'];
		$token    = '[' . self::SHORTCODE . ']';

		$id   = self::page_id();
		$page = $id ? get_post( $id ) : null;

		if (
			! $page instanceof WP_Post
			|| 'page' !== $page->post_type
			|| 'trash' === $page->post_status
			|| self::is_reserved_page( (int) $page->ID )
		) {
			if ( $id && self::is_reserved_page( $id ) ) {
				delete_option( self::OPTION_PAGE );
			}

			// Never adopt an existing path (empty or foreign). Create at a free slug only.
			$unique = self::unique_slug( $slug );
			$new_id = wp_insert_post(
				array(
					'post_title'     => $title,
					'post_name'      => $unique,
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'post_content'   => $token,
					'post_author'    => get_current_user_id() ? get_current_user_id() : 1,
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				),
				true
			);
			if ( is_wp_error( $new_id ) || ! $new_id ) {
				return;
			}
			if ( $unique !== $slug ) {
				$settings['slug'] = $unique;
				update_option( self::OPTION_SETTINGS, $settings, false );
				update_option( 'tibbw_blog_list_slug_notice', $unique, false );
			}
			update_option( self::OPTION_PAGE, (int) $new_id, false );
			return;
		}

		$needs   = array();
		$content = (string) $page->post_content;
		if ( ! has_shortcode( $content, self::SHORTCODE ) ) {
			$needs['post_content'] = '' === trim( $content ) ? $token : ( rtrim( $content ) . "\n\n" . $token );
		}
		if ( $force_sync && $title !== $page->post_title ) {
			$needs['post_title'] = $title;
		}
		if ( $force_sync && $slug !== $page->post_name ) {
			$desired = self::unique_slug( $slug, (int) $page->ID );
			if ( $desired !== $page->post_name ) {
				$needs['post_name'] = $desired;
			}
			if ( $desired !== $slug ) {
				$settings['slug'] = $desired;
				update_option( self::OPTION_SETTINGS, $settings, false );
				update_option( 'tibbw_blog_list_slug_notice', $desired, false );
			}
		}
		if ( $needs ) {
			$needs['ID'] = $page->ID;
			wp_update_post( $needs, true );
		}
	}

	public static function unique_slug( string $wanted, int $ignore_id = 0 ): string {
		$wanted = sanitize_title( $wanted );
		if ( '' === $wanted ) {
			$wanted = self::DEFAULT_SLUG;
		}
		$base = $wanted;
		$n    = 2;
		while ( true ) {
			$existing = get_page_by_path( $wanted );
			if ( ! $existing instanceof WP_Post ) {
				return $wanted;
			}
			$eid = (int) $existing->ID;
			if ( $ignore_id && $eid === $ignore_id && ! self::is_reserved_page( $eid ) ) {
				return $wanted;
			}
			$wanted = $base . '-' . $n;
			++$n;
			if ( $n > 50 ) {
				return $base . '-' . wp_generate_password( 4, false, false );
			}
		}
	}

	/**
	 * @param list<string> $classes
	 * @return list<string>
	 */
	public static function body_class( array $classes ): array {
		if ( self::is_list_page() ) {
			$classes[] = 'tibbw-blog-list-page';
			$classes[] = 'tibbw-blog-layout-simple';
			$classes[] = 'tibbw-look-match';
		}
		return $classes;
	}

	public static function enqueue(): void {
		if ( ! self::is_list_page() ) {
			return;
		}
		$css = TIBBW_PLUGIN_DIR . 'assets/css/bear-blog-writer-public.css';
		wp_enqueue_style(
			'tibbw-public',
			TIBBW_PLUGIN_URL . 'assets/css/bear-blog-writer-public.css',
			array(),
			TIBBW_VERSION . '.' . (string) filemtime( $css )
		);
	}

	/**
	 * @param array<string,string>|string $atts
	 */
	public static function shortcode( $atts = array() ): string {
		unset( $atts );
		return self::render();
	}

	public static function current_paged(): int {
		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		if ( isset( $_GET['tibbw_list_page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$paged = max( 1, absint( $_GET['tibbw_list_page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return $paged;
	}

	public static function render(): string {
		$settings = self::settings();
		$paged    = self::current_paged();

		$html  = '<div class="tibbw-look-surface tibbw-blog-list" data-tibbw-layout="simple">';
		$html .= '<header class="tibbw-blog-list-header">';
		$html .= '<h1 class="tibbw-blog-list-title">' . esc_html( $settings['title'] ) . '</h1>';
		if ( '' !== $settings['lede'] ) {
			$html .= '<p class="tibbw-blog-list-lede">' . nl2br( esc_html( $settings['lede'] ) ) . '</p>';
		}
		$html .= '</header>';
		$html .= '<div class="tibbw-blog-list-results">';
		$html .= self::render_list_query( $paged );
		$html .= '</div>';
		$html .= '</div>';
		return $html;
	}

	public static function render_list_query( int $paged ): string {
		$settings = self::settings();
		$per_page = (int) $settings['per_page'];
		$args     = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'posts_per_page'      => $per_page,
			'paged'               => max( 1, $paged ),
		);
		if ( 'writer' === $settings['scope'] ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- writer desk scope.
				array(
					'key'   => '_tibbw_writer',
					'value' => '1',
				),
			);
		}

		$q = new WP_Query( $args );
		if ( ! $q->have_posts() ) {
			wp_reset_postdata();
			return '<p class="tibbw-blog-list-empty">No posts yet.</p>';
		}

		$html = '<div class="tibbw-blog-list-items">';
		foreach ( (array) $q->posts as $post ) {
			if ( $post instanceof WP_Post ) {
				$html .= self::render_item( (int) $post->ID );
			}
		}
		$html .= '</div>';

		$total = (int) $q->max_num_pages;
		if ( $total > 1 ) {
			$base  = trailingslashit( self::url() );
			$html .= '<nav class="tibbw-blog-list-pager" aria-label="Posts">';
			$html .= paginate_links(
				array(
					'base'      => esc_url_raw( add_query_arg( 'tibbw_list_page', '%#%', $base ) ),
					'format'    => '',
					'current'   => max( 1, $paged ),
					'total'     => $total,
					'prev_text' => '‹ Previous',
					'next_text' => 'Next ›',
					'type'      => 'list',
				)
			);
			$html .= '</nav>';
		}

		wp_reset_postdata();
		return $html;
	}

	public static function render_item( int $post_id ): string {
		$settings = self::settings();
		$post     = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$show_images = '1' === $settings['show_image'];
		$has_thumb   = $show_images && has_post_thumbnail( $post_id );
		$classes     = array( 'tibbw-blog-list-item' );
		if ( $has_thumb ) {
			$classes[] = 'has-thumb';
		}

		$permalink = get_permalink( $post_id );
		$html      = '<article class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		if ( $has_thumb ) {
			$html .= '<a class="tibbw-blog-list-thumb" href="' . esc_url( $permalink ) . '">';
			$html .= get_the_post_thumbnail( $post_id, 'medium_large', array( 'class' => 'tibbw-blog-list-img' ) );
			$html .= '</a>';
		}
		$html .= '<div class="tibbw-blog-list-body">';
		$html .= '<p class="tibbw-blog-list-date">' . esc_html( get_the_date( '', $post_id ) ) . '</p>';
		$html .= '<h2 class="tibbw-blog-list-item-title"><a href="' . esc_url( $permalink ) . '">' . esc_html( get_the_title( $post_id ) ) . '</a></h2>';

		$cats = get_the_category( $post_id );
		$tags = get_the_tags( $post_id );
		if ( $cats || $tags ) {
			$html .= '<p class="tibbw-blog-list-meta">';
			$bits  = array();
			if ( $cats ) {
				$names = array();
				foreach ( $cats as $c ) {
					$names[] = esc_html( $c->name );
				}
				$bits[] = implode( ', ', $names );
			}
			if ( $tags && ! is_wp_error( $tags ) ) {
				$tnames = array();
				foreach ( $tags as $t ) {
					$tnames[] = esc_html( $t->name );
				}
				$bits[] = implode( ', ', $tnames );
			}
			$html .= implode( ' · ', $bits );
			$html .= '</p>';
		}

		if ( '1' === $settings['show_blurb'] ) {
			$blurb = class_exists( 'TIBBW_Media' ) ? TIBBW_Media::get_lede( $post_id ) : '';
			if ( '' === $blurb ) {
				$blurb = get_the_excerpt( $post_id );
			}
			$blurb = wp_strip_all_tags( (string) $blurb );
			if ( '' !== $blurb ) {
				$html .= '<p class="tibbw-blog-list-blurb">' . esc_html( $blurb ) . '</p>';
			}
		}
		$html .= '</div></article>';
		return $html;
	}
}
