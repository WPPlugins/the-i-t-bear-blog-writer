<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Credit bar for wp-admin screens and the /write-blog desk only.
 * Never outputs on public blog posts or visitor-facing pages (WordPress.org Guideline 10).
 */
final class TIBBW_Credit {

	public const PRODUCT_URL = 'https://www.theitbear.nz/plugins-and-software/bear-blog-writer/';

	public static function product_url(): string {
		return self::PRODUCT_URL;
	}

	public static function markup(): string {
		$mark = TIBBW_PLUGIN_URL . 'assets/img/blog-by-mark.png';
		$url  = self::product_url();
		return '<p class="tibbw-blog-by">'
			. '<a class="tibbw-blog-by-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">'
			. '<img class="tibbw-blog-by-mark" src="' . esc_url( $mark ) . '" alt="" width="24" height="24" loading="lazy" decoding="async">'
			. '<span class="tibbw-blog-by-copy">Blog by The I.T. Bear</span>'
			. '</a>'
			. '</p>';
	}

	public static function render(): void {
		echo self::markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
