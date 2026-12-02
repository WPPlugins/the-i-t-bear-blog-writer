<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TIBBW_Form {

	private const LIST_PER_PAGE = 10;

	private static ?WP_Post $editing = null;

	public static function register_shortcode(): void {
		add_shortcode( TIBBW_Page::SHORTCODE, array( __CLASS__, 'render' ) );
	}

	public static function render(): string {
		if ( ! is_user_logged_in() ) {
			return self::login_box();
		}

		if ( ! TIBBW_Access::user_can_write() ) {
			return self::message_box(
				'You do not have permission',
				'This page is for people who can write posts on this site.',
				'warning'
			);
		}

		self::$editing = TIBBW_Access::requested_edit_post();

		ob_start();
		self::render_messages();
		?>
		<div class="tibbw-desk-layout">
			<?php self::render_rail(); ?>
			<div class="tibbw-desk-wrap" data-tibbw-pane="edit">
				<div class="tibbw-mobile-toggle" role="group" aria-label="Edit or preview">
					<button type="button" class="tibbw-pane-btn is-current" data-tibbw-pane-btn="edit" aria-pressed="true">Editing</button>
					<button type="button" class="tibbw-pane-btn is-switch" data-tibbw-pane-btn="preview" aria-pressed="false">Switch to Preview</button>
					<span class="tibbw-mobile-save" id="tibbw-mobile-save" data-tibbw-save-state="idle" aria-live="polite"></span>
				</div>
				<div class="tibbw-desk">
					<div class="tibbw-desk-form">
						<?php self::render_form(); ?>
					</div>
					<aside class="tibbw-desk-preview" aria-label="Preview">
						<div class="tibbw-preview-panel">
							<div class="tibbw-preview-toolbar">
								<div class="tibbw-preview-mode" data-tibbw-preview-mode-wrap hidden>
									<button type="button" class="tibbw-btn tibbw-btn-secondary is-active" data-tibbw-preview-mode="desktop" aria-pressed="true">Desktop</button>
									<button type="button" class="tibbw-btn tibbw-btn-secondary" data-tibbw-preview-mode="mobile" aria-pressed="false">Mobile</button>
								</div>
								<button type="button" class="tibbw-btn tibbw-btn-preview" id="tibbw-open-preview" data-tibbw-open-preview disabled>Preview →</button>
							</div>
							<article class="tibbw-preview-stage" id="tibbw-preview-stage" data-tibbw-preview-layout="desktop" aria-live="polite">
								<p class="tibbw-preview-empty" id="tibbw-preview-empty" hidden>Preview stays empty until you type.</p>
								<div class="tibbw-preview-body" id="tibbw-preview-body"></div>
							</article>
						</div>
					</aside>
				</div>
				<?php self::render_own_items(); ?>
			</div>
		</div>
		<?php
		self::render_delete_modal();
		self::render_unsaved_modal();
		self::render_pack_modal();
		return (string) ob_get_clean();
	}

	private static function render_rail(): void {
		$base = TIBBW_Page::url();
		$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';
		?>
		<nav class="tibbw-rail" aria-label="Write desk">
			<a class="tibbw-rail-item is-current" href="<?php echo esc_url( $base ); ?>" title="Write">
				<span class="tibbw-rail-icon" aria-hidden="true"><?php echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="tibbw-rail-label">Write</span>
			</a>
		</nav>
		<nav class="tibbw-tabs tibbw-tabs-mobile" aria-label="Write desk">
			<a class="tibbw-tab is-current" href="<?php echo esc_url( $base ); ?>">Write</a>
		</nav>
		<?php
	}

	private static function login_box(): string {
		ob_start();
		?>
		<div class="tibbw-desk tibbw-desk-login">
			<div class="tibbw-login-centre">
				<div class="tibbw-box tibbw-login">
					<p class="tibbw-lede">Log in to write. Guests cannot post.</p>
					<?php
					wp_login_form(
						array(
							'redirect'       => TIBBW_Page::url(),
							'label_username' => 'Username or email',
							'label_password' => 'Password',
							'label_log_in'   => 'Log in',
							'remember'       => true,
						)
					);
					?>
					<p class="tibbw-help"><a href="<?php echo esc_url( wp_lostpassword_url( TIBBW_Page::url() ) ); ?>">Forgot password</a></p>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function render_form(): void {
		$has_thumb   = self::$editing && has_post_thumbnail( self::$editing->ID );
		$thumb_url   = $has_thumb ? (string) get_the_post_thumbnail_url( self::$editing->ID, 'large' ) : '';
		$title       = self::value( 'tibbw_title', self::$editing ? self::$editing->post_title : '' );
		$cats        = self::selected_category_ids();
		$byline      = self::byline_value();
		$edit_id     = self::$editing ? (int) self::$editing->ID : 0;
		$requested   = isset( $_GET['pack'] ) ? sanitize_key( wp_unslash( (string) $_GET['pack'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pack_id     = TIBBW_Templates::resolve_pack_id( self::$editing, $requested );
		$legacy      = self::$editing && '' === $pack_id;
		$pack        = $pack_id ? TIBBW_Templates::pack( $pack_id ) : null;
		$sections    = self::sections_value( $pack_id );
		$autosave    = TIBBW_Autosave::user_enabled();
		$available   = TIBBW_Templates::available_for_writer();
		$show_pick   = ! $legacy && ( ( ! self::$editing && 'show' === TIBBW_Templates::mode() && count( $available ) > 1 ) || ( self::$editing && count( $available ) > 1 ) );
		$saved_pack  = self::$editing ? sanitize_key( (string) get_post_meta( (int) self::$editing->ID, TIBBW_Templates::META_PACK, true ) ) : '';
		$can_upload  = current_user_can( 'upload_files' );
		$focal       = $edit_id ? TIBBW_Media::get_focal( $edit_id ) : array(
			'x'  => 50.0,
			'y'  => 50.0,
			'mx' => 50.0,
			'my' => 50.0,
		);
		?>
		<div class="tibbw-box tibbw-form-col">
			<header class="tibbw-header">
				<p class="tibbw-session">
					<?php if ( self::$editing ) : ?>
						<span class="tibbw-editing-label">
							<?php
							if ( 'future' === self::$editing->post_status ) {
								echo 'Scheduled for ' . esc_html( wp_date( 'j M Y g:i a', get_post_timestamp( self::$editing ) ) );
							} else {
								echo 'Updating this post';
							}
							?>
						</span>
					<?php endif; ?>
					<a class="tibbw-btn tibbw-btn-secondary tibbw-write-new" href="<?php echo esc_url( TIBBW_Page::url() ); ?>" data-tibbw-write-new>Write new</a>
					<label class="tibbw-autosave-toggle">
						<input type="checkbox" id="tibbw-autosave-on" <?php checked( $autosave ); ?>>
						Auto-save
					</label>
				</p>
			</header>

			<?php if ( $show_pick ) : ?>
				<div class="tibbw-pack-picker">
					<p class="tibbw-pack-label"><?php echo self::$editing ? 'Template' : 'Choose a template'; ?></p>
					<div class="tibbw-pack-options">
						<?php foreach ( $available as $id => $p ) : ?>
							<?php
							$href = self::$editing
								? TIBBW_Access::edit_url( (int) $edit_id, array( 'pack' => $id ) )
								: add_query_arg( 'pack', $id, TIBBW_Page::url() );
							$warn = self::$editing && $saved_pack && $id !== $saved_pack;
							?>
							<a class="tibbw-pack-card<?php echo $id === $pack_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( $href ); ?>" <?php echo $warn ? 'data-tibbw-change-pack="1"' : ''; ?>>
								<strong><?php echo esc_html( $p['label'] ); ?></strong>
							</a>
						<?php endforeach; ?>
					</div>
					<?php if ( self::$editing ) : ?>
						<p class="tibbw-help tibbw-help-tight">Changing template may drop sections that do not map across.</p>
					<?php endif; ?>
				</div>
			<?php elseif ( $pack && ! $legacy ) : ?>
				<p class="tibbw-help tibbw-pack-locked"><?php echo esc_html( $pack['label'] ); ?> outline</p>
			<?php endif; ?>

			<?php
			$view_url = '';
			if ( self::$editing ) {
				$st       = get_post_status( self::$editing );
				$view_url = ( 'publish' === $st ) ? (string) get_permalink( self::$editing ) : (string) get_preview_post_link( self::$editing );
			}
			?>
			<form class="tibbw-form" id="tibbw-write-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" data-tibbw-pack="<?php echo esc_attr( $pack_id ); ?>" data-tibbw-legacy="<?php echo $legacy ? '1' : '0'; ?>" data-tibbw-view-url="<?php echo esc_url( $view_url ); ?>">
				<input type="hidden" name="action" value="tibbw_submit">
				<input type="hidden" name="tibbw_then" id="tibbw_then" value="">
				<input type="hidden" name="tibbw_post_id" id="tibbw_post_id" value="<?php echo self::$editing ? (int) $edit_id : ''; ?>">
				<?php if ( $legacy ) : ?>
					<input type="hidden" name="tibbw_legacy" value="1">
				<?php elseif ( $pack_id ) : ?>
					<input type="hidden" name="tibbw_pack" id="tibbw_pack" value="<?php echo esc_attr( $pack_id ); ?>">
				<?php endif; ?>
				<?php wp_nonce_field( 'tibbw_submit', 'tibbw_nonce' ); ?>

				<div class="tibbw-field">
					<label for="tibbw_title">Title <span class="tibbw-required">*</span></label>
					<input type="text" id="tibbw_title" class="tibbw-input-title" name="tibbw_title" maxlength="90" required value="<?php echo esc_attr( function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 90 ) : substr( $title, 0, 90 ) ); ?>" data-tibbw-preview="title">
					<p class="tibbw-help">Up to 90 characters.</p>
				</div>

				<?php $lede = self::lede_value(); ?>
				<div class="tibbw-field">
					<label for="tibbw_lede">Lede <span class="tibbw-optional">(optional)</span></label>
					<input type="text" id="tibbw_lede" name="tibbw_lede" maxlength="120" value="<?php echo esc_attr( function_exists( 'mb_substr' ) ? mb_substr( $lede, 0, 120 ) : substr( $lede, 0, 120 ) ); ?>" data-tibbw-preview="lede" placeholder="One short line under the title">
					<p class="tibbw-help">Up to 120 characters. Leave blank to skip.</p>
				</div>

				<?php
				$post_layout   = self::$editing ? TIBBW_Media::get_layout( (int) self::$editing->ID ) : 'left_medium';
				$layout_labels = TIBBW_Media::layout_labels();
				?>
				<fieldset class="tibbw-field tibbw-post-layout" data-tibbw-post-layout>
					<legend>Post layout</legend>
					<div class="tibbw-seg" role="radiogroup" aria-label="Post layout">
						<?php foreach ( $layout_labels as $lkey => $llabel ) : ?>
							<label class="tibbw-seg-btn<?php echo $lkey === $post_layout ? ' is-active' : ''; ?>">
								<input type="radio" name="tibbw_layout" value="<?php echo esc_attr( $lkey ); ?>" <?php checked( $post_layout, $lkey ); ?>>
								<span><?php echo esc_html( $llabel ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<p class="tibbw-help">Width and align for the body under the title. Top stays fixed.</p>
				</fieldset>

				<div class="tibbw-field">
					<label for="tibbw_byline">Author name on the post</label>
					<input type="text" id="tibbw_byline" name="tibbw_byline" maxlength="120" value="<?php echo esc_attr( $byline ); ?>" data-tibbw-preview="byline">
					<p class="tibbw-help">Shown on the blog. Saved as your default for the next post.</p>
				</div>

				<?php if ( current_user_can( 'assign_categories' ) ) : ?>
					<fieldset class="tibbw-field">
						<legend>Categories</legend>
						<?php self::render_category_checks( $cats ); ?>
					</fieldset>
				<?php endif; ?>

				<?php if ( current_user_can( 'assign_post_tags' ) ) : ?>
					<fieldset class="tibbw-field">
						<legend>Tags</legend>
						<?php self::render_tag_checks( self::selected_tag_ids() ); ?>
						<div class="tibbw-field tibbw-tags-new">
							<label for="tibbw_tags_new">Add tags</label>
							<input type="text" id="tibbw_tags_new" name="tibbw_tags_new" value="<?php echo esc_attr( self::tags_new_value() ); ?>" placeholder="comma, separated">
							<p class="tibbw-help">Pick existing tags above, or type new ones here.</p>
						</div>
					</fieldset>
				<?php endif; ?>

				<?php if ( $can_upload || $thumb_url ) : ?>
					<div class="tibbw-field">
						<span class="tibbw-field-label">Featured photo</span>
						<?php
						$featured_id   = ( self::$editing && $has_thumb ) ? (int) get_post_thumbnail_id( self::$editing->ID ) : 0;
						$featured_name = '';
						if ( $featured_id ) {
							$featured_name = (string) get_the_title( $featured_id );
							if ( '' === $featured_name ) {
								$featured_name = basename( (string) get_attached_file( $featured_id ) );
							}
						}
						?>
						<input type="hidden" name="tibbw_featured_id" id="tibbw_featured_id" value="<?php echo (int) $featured_id; ?>">
						<?php if ( $can_upload ) : ?>
							<input type="file" id="tibbw_featured" name="tibbw_featured" accept="image/jpeg,image/png,image/webp" hidden>
							<div class="tibbw-media-actions" data-tibbw-has-photo="<?php echo $featured_id || $thumb_url ? '1' : '0'; ?>" data-tibbw-needs-title="1">
								<button type="button" class="tibbw-btn tibbw-btn-primary tibbw-media-file" id="tibbw-choose-file" disabled>Choose File</button>
								<button type="button" class="tibbw-btn tibbw-btn-secondary tibbw-media-library" id="tibbw-choose-media" disabled><?php echo $featured_id || $thumb_url ? 'Change from Library' : 'Choose from Library'; ?></button>
								<button type="button" class="tibbw-btn tibbw-btn-draft" id="tibbw-clear-media" <?php echo $featured_id || $thumb_url ? '' : 'hidden'; ?> disabled>Remove photo</button>
							</div>
							<input type="text" class="tibbw-media-name" id="tibbw-media-name" value="<?php echo esc_attr( $featured_name ); ?>" readonly placeholder="No file chosen" aria-label="Selected photo name">
							<p class="tibbw-help" id="tibbw-featured-help">Add a title before the featured photo can save.</p>
						<?php endif; ?>
						<div class="tibbw-photo tibbw-photo-natural<?php echo $thumb_url ? ' tibbw-photo-has' : ''; ?>" data-preview-for="tibbw_featured" aria-live="polite">
							<div class="tibbw-photo-empty"<?php echo $thumb_url ? ' hidden' : ''; ?>>
								<p class="tibbw-photo-empty-title">No photo yet</p>
								<p class="tibbw-photo-empty-help">Choose a file or library photo — preview appears here.</p>
							</div>
							<img class="tibbw-photo-img" src="<?php echo $thumb_url ? esc_url( $thumb_url ) : ''; ?>" alt="<?php echo $thumb_url ? 'Current photo' : ''; ?>" data-tibbw-preview-img <?php echo $thumb_url ? '' : 'hidden'; ?>>
							<div class="tibbw-focus-overlay" data-tibbw-featured-focus-overlay hidden>
								<?php echo self::focus_nudge_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</div>
						<div class="tibbw-focal-bar" data-tibbw-focal-bar>
							<input type="hidden" name="tibbw_focal_x" id="tibbw_focal_x" value="<?php echo esc_attr( (string) $focal['x'] ); ?>">
							<input type="hidden" name="tibbw_focal_y" id="tibbw_focal_y" value="<?php echo esc_attr( (string) $focal['y'] ); ?>">
							<input type="hidden" name="tibbw_focal_mx" id="tibbw_focal_mx" value="<?php echo esc_attr( (string) $focal['mx'] ); ?>">
							<input type="hidden" name="tibbw_focal_my" id="tibbw_focal_my" value="<?php echo esc_attr( (string) $focal['my'] ); ?>">
							<?php echo self::focus_meta_html( round( $focal['x'] ), round( $focal['y'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<p class="tibbw-help">Arrows on the photo move the focus. Desk preview shows the 16∶9 crop.</p>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $legacy ) : ?>
					<div class="tibbw-field">
						<label for="tibbw_content">Article <span class="tibbw-required">*</span></label>
						<?php
						wp_editor(
							self::body_value(),
							'tibbw_content',
							array(
								'textarea_name'    => 'tibbw_content',
								'textarea_rows'    => 16,
								'media_buttons'    => false,
								'teeny'            => true,
								'quicktags'        => false,
								'drag_drop_upload' => false,
							)
						);
						?>
					</div>
				<?php elseif ( $pack ) : ?>
					<?php self::render_section_fields( $pack, $sections ); ?>
				<?php endif; ?>

				<div class="tibbw-actions">
					<div class="tibbw-actions-left">
						<button type="submit" name="tibbw_intent" value="draft" class="tibbw-btn tibbw-btn-draft">Save draft</button>
						<?php if ( self::$editing && TIBBW_Access::user_can_delete_item( self::$editing ) ) : ?>
							<button type="button" class="tibbw-btn-x" data-tibbw-delete="<?php echo (int) $edit_id; ?>" aria-label="Delete post" title="Delete post"><svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true" focusable="false"><path d="M4 4l8 8M12 4L4 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
						<?php endif; ?>
					</div>
					<div class="tibbw-actions-right">
						<?php if ( TIBBW_Access::user_must_submit() ) : ?>
							<button type="submit" name="tibbw_intent" value="submit" class="tibbw-btn tibbw-btn-primary">Submit for review</button>
						<?php else : ?>
							<button type="submit" name="tibbw_intent" value="publish" class="tibbw-btn tibbw-btn-primary">Publish now</button>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	private static function eye_icon_svg(): string {
		return '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
	}

	private static function focus_nudge_html(): string {
		return '<div class="tibbw-focus-nudge" data-tibbw-focus-nudge="featured" role="group" aria-label="Move photo focus">'
			. '<button type="button" class="tibbw-focus-nudge-btn is-up" data-tibbw-focus-dir="up" aria-label="Move focus up">↑</button>'
			. '<button type="button" class="tibbw-focus-nudge-btn is-left" data-tibbw-focus-dir="left" aria-label="Move focus left">←</button>'
			. '<button type="button" class="tibbw-focus-nudge-btn is-right" data-tibbw-focus-dir="right" aria-label="Move focus right">→</button>'
			. '<button type="button" class="tibbw-focus-nudge-btn is-down" data-tibbw-focus-dir="down" aria-label="Move focus down">↓</button>'
			. '</div>';
	}

	private static function focus_meta_html( float $x, float $y ): string {
		return '<div class="tibbw-focus-meta-row" data-tibbw-featured-focus>'
			. '<span class="tibbw-help tibbw-focal-mode" id="tibbw-focal-mode" data-tibbw-focal-mode-label>Desktop focus</span>'
			. '<span class="tibbw-help tibbw-focal-readout" id="tibbw-focal-readout">'
			. esc_html( (string) $x . '% · ' . (string) $y . '%' )
			. '</span>'
			. '<button type="button" class="tibbw-focus-switch" data-tibbw-focus-switch="mobile">Switch to Mobile</button>'
			. '</div>';
	}

	/**
	 * @param array<string,mixed>       $pack
	 * @param list<array<string,mixed>> $sections
	 */
	private static function render_section_fields( array $pack, array $sections ): void {
		$by_id = array();
		foreach ( $sections as $row ) {
			$by_id[ $row['id'] ] = $row;
		}

		echo '<div class="tibbw-sections" data-tibbw-sections>';
		$i = 0;
		foreach ( $pack['sections'] as $sec ) {
			$id   = $sec['id'];
			$type = (string) ( $sec['type'] ?? 'body' );
			$row  = $by_id[ $id ] ?? TIBBW_Templates::normalize_slot_row(
				array(
					'id'   => $id,
					'type' => $type,
				),
				$type
			);
			$row['type'] = $type;
			$base        = (string) ( $sec['label'] ?? TIBBW_Templates::default_label_for_type( $type, $i + 1 ) );
			$numbered    = ( $i + 1 ) . ' - ' . preg_replace( '/^\d+\s*[-–.]\s*/', '', $base );
			self::render_slot_editor( $row, $numbered );
			++$i;
		}
		echo '</div>';
	}

	/**
	 * @param array<string,mixed> $row
	 */
	private static function render_slot_editor( array $row, string $label ): void {
		$row  = TIBBW_Templates::normalize_slot_row( $row );
		$id   = $row['id'];
		$type = $row['type'];
		$name = 'tibbw_sec[' . $id . ']';
		$eid  = 'tibbw_sec_' . $id . '_body';
		?>
		<section class="tibbw-section" data-tibbw-section="<?php echo esc_attr( $id ); ?>" data-tibbw-slot-type="<?php echo esc_attr( $type ); ?>" data-heading-mode="<?php echo 'section' === $type ? 'editable' : 'none'; ?>">
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[type]" value="<?php echo esc_attr( $type ); ?>">
			<div class="tibbw-section-head">
				<div class="tibbw-section-title-row">
					<h3 class="tibbw-section-label"><?php echo esc_html( $label ); ?></h3>
					<button type="button" class="tibbw-btn-icon tibbw-btn-eye" data-tibbw-focus-preview aria-label="Show in preview" title="Show in preview"><?php echo self::eye_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				</div>
			</div>
			<?php if ( 'section' === $type ) : ?>
				<div class="tibbw-field tibbw-field-heading-row">
					<label for="<?php echo esc_attr( 'tibbw_sec_' . $id . '_heading' ); ?>">Section heading</label>
					<input type="text" id="<?php echo esc_attr( 'tibbw_sec_' . $id . '_heading' ); ?>" name="<?php echo esc_attr( $name ); ?>[heading]" maxlength="160" value="<?php echo esc_attr( $row['heading'] ); ?>" data-tibbw-sec-heading="<?php echo esc_attr( $id ); ?>">
				</div>
			<?php endif; ?>
			<div class="tibbw-field">
				<label for="<?php echo esc_attr( $eid ); ?>">Body</label>
				<?php
				wp_editor(
					(string) $row['body'],
					$eid,
					array(
						'textarea_name'    => $name . '[body]',
						'textarea_rows'    => 8,
						'media_buttons'    => false,
						'teeny'            => true,
						'quicktags'        => false,
						'drag_drop_upload' => false,
						'editor_class'     => 'tibbw-sec-editor',
					)
				);
				?>
			</div>
		</section>
		<?php
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	private static function sections_value( string $pack_id ): array {
		if ( '' === $pack_id ) {
			return array();
		}
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_sections'] ) && is_array( $stash['tibbw_sections'] ) ) {
			return TIBBW_Templates::remap_sections( $pack_id, $stash['tibbw_sections'] );
		}
		if ( self::$editing ) {
			$saved = TIBBW_Templates::sections_for_post( (int) self::$editing->ID );
			if ( is_array( $saved ) ) {
				return TIBBW_Templates::remap_sections( $pack_id, $saved );
			}
		}
		return TIBBW_Templates::blank_sections( $pack_id );
	}

	/**
	 * @param list<int> $selected
	 */
	private static function render_category_checks( array $selected ): void {
		$terms = get_categories(
			array(
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( ! $terms ) {
			echo '<p class="tibbw-help">No categories yet. Create one under Posts → Categories, then refresh.</p>';
			return;
		}

		echo '<div class="tibbw-cats">';
		foreach ( $terms as $term ) {
			$id = (int) $term->term_id;
			printf(
				'<label class="tibbw-check"><input type="checkbox" name="tibbw_cats[]" value="%1$s" %2$s> %3$s</label>',
				esc_attr( (string) $id ),
				checked( in_array( $id, $selected, true ), true, false ),
				esc_html( $term->name )
			);
		}
		echo '</div>';
	}

	/**
	 * @param list<int> $selected
	 */
	private static function render_tag_checks( array $selected ): void {
		$terms = get_tags(
			array(
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
				'number'     => 200,
			)
		);

		if ( ! $terms || is_wp_error( $terms ) ) {
			echo '<p class="tibbw-help">No tags yet. Type new ones below, or create them under Posts → Tags.</p>';
			return;
		}

		echo '<div class="tibbw-cats tibbw-tags">';
		foreach ( $terms as $term ) {
			$id = (int) $term->term_id;
			printf(
				'<label class="tibbw-check"><input type="checkbox" name="tibbw_tags[]" value="%1$s" %2$s> %3$s</label>',
				esc_attr( (string) $id ),
				checked( in_array( $id, $selected, true ), true, false ),
				esc_html( $term->name )
			);
		}
		echo '</div>';
	}

	private static function render_own_items(): void {
		$page = isset( $_GET['tibbw_page'] ) ? max( 1, absint( wp_unslash( $_GET['tibbw_page'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args = array(
			'post_type'      => 'post',
			'post_status'    => array( 'draft', 'publish', 'pending', 'future' ),
			'posts_per_page' => self::LIST_PER_PAGE,
			'paged'          => $page,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);

		$see_all = current_user_can( 'edit_others_posts' );
		if ( $see_all ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- writer desk scope.
				array(
					'key'   => '_tibbw_writer',
					'value' => '1',
				),
			);
		} else {
			$args['author'] = get_current_user_id();
		}

		$q            = new WP_Query( $args );
		$status_label = static function ( string $status ): string {
			$map = array(
				'publish' => 'Published',
				'draft'   => 'Draft',
				'pending' => 'Pending',
				'future'  => 'Scheduled',
			);
			return $map[ $status ] ?? $status;
		};
		?>
		<div class="tibbw-own" data-tibbw-own data-tibbw-own-label="<?php echo esc_attr( $see_all ? 'Writer posts' : 'Your posts' ); ?>">
			<h2 class="tibbw-own-title"><?php echo $see_all ? 'Writer posts' : 'Your posts'; ?></h2>
			<p class="tibbw-help tibbw-own-empty" data-tibbw-own-empty <?php echo $q->have_posts() ? 'hidden' : ''; ?>>No drafts or published posts from this desk yet.</p>
			<div class="tibbw-own-table" role="table" aria-label="<?php echo esc_attr( $see_all ? 'Writer posts' : 'Your posts' ); ?>" data-tibbw-own-table <?php echo $q->have_posts() ? '' : 'hidden'; ?>>
				<div class="tibbw-own-row tibbw-own-head" role="row">
					<span class="tibbw-own-col tibbw-own-col-status" role="columnheader">Status</span>
					<span class="tibbw-own-col tibbw-own-col-title" role="columnheader">Title</span>
					<span class="tibbw-own-col tibbw-own-col-actions" role="columnheader"><span class="screen-reader-text">Actions</span></span>
				</div>
				<?php
				while ( $q->have_posts() ) :
					$q->the_post();
					$id       = get_the_ID();
					$row_post = get_post( (int) $id );
					$status   = get_post_status( $id );
					$edit     = TIBBW_Access::edit_url( (int) $id );
					$view     = ( 'publish' === $status ) ? get_permalink( $id ) : get_preview_post_link( $id );
					?>
					<div class="tibbw-own-row" role="row" data-tibbw-own-id="<?php echo (int) $id; ?>">
						<span class="tibbw-own-col tibbw-own-col-status" role="cell">
							<span class="tibbw-own-status"><?php echo esc_html( $status_label( (string) $status ) ); ?></span>
						</span>
						<span class="tibbw-own-col tibbw-own-col-title" role="cell">
							<strong><?php echo esc_html( get_the_title() ); ?></strong>
						</span>
						<span class="tibbw-own-col tibbw-own-col-actions" role="cell">
							<?php if ( $row_post instanceof WP_Post && TIBBW_Access::user_can_edit_item( $row_post ) ) : ?>
								<a href="<?php echo esc_url( $edit ); ?>">Edit</a>
							<?php endif; ?>
							<?php if ( $view ) : ?>
								<a href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener noreferrer" data-tibbw-own-view>View</a>
							<?php endif; ?>
							<?php if ( $row_post instanceof WP_Post && TIBBW_Access::user_can_delete_item( $row_post ) ) : ?>
								<button type="button" class="tibbw-btn-x tibbw-btn-x-inline" data-tibbw-delete="<?php echo (int) $id; ?>" aria-label="Delete post" title="Delete post"><svg viewBox="0 0 16 16" width="10" height="10" aria-hidden="true" focusable="false"><path d="M4 4l8 8M12 4L4 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
							<?php endif; ?>
						</span>
					</div>
				<?php endwhile; ?>
			</div>
			<?php
			if ( $q->max_num_pages > 1 ) {
				echo '<p class="tibbw-help">';
				$links = paginate_links(
					array(
						'base'    => add_query_arg( 'tibbw_page', '%#%', TIBBW_Page::url() ),
						'format'  => '',
						'current' => $page,
						'total'   => (int) $q->max_num_pages,
					)
				);
				echo is_string( $links ) ? wp_kses_post( $links ) : '';
				echo '</p>';
			}
			wp_reset_postdata();
			?>
		</div>
		<?php
	}

	private static function render_delete_modal(): void {
		?>
		<div class="tibbw-modal" id="tibbw-delete-modal" hidden>
			<div class="tibbw-modal-backdrop" data-tibbw-modal-close></div>
			<div class="tibbw-modal-card" role="dialog" aria-modal="true" aria-labelledby="tibbw-delete-title">
				<h2 id="tibbw-delete-title" class="tibbw-modal-title">Delete this post?</h2>
				<p class="tibbw-modal-body">This cannot be undone. The post will be removed permanently.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tibbw-delete-form">
					<input type="hidden" name="action" value="tibbw_delete">
					<input type="hidden" name="tibbw_post_id" id="tibbw-delete-post-id" value="">
					<?php wp_nonce_field( 'tibbw_delete', 'tibbw_delete_nonce' ); ?>
					<div class="tibbw-modal-actions">
						<button type="button" class="tibbw-btn tibbw-btn-secondary" data-tibbw-modal-close>Cancel</button>
						<button type="submit" class="tibbw-btn tibbw-btn-danger-solid">Delete permanently</button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	private static function render_unsaved_modal(): void {
		?>
		<div class="tibbw-modal" id="tibbw-unsaved-modal" hidden>
			<div class="tibbw-modal-backdrop" data-tibbw-unsaved-close></div>
			<div class="tibbw-modal-card" role="dialog" aria-modal="true" aria-labelledby="tibbw-unsaved-title">
				<h2 id="tibbw-unsaved-title" class="tibbw-modal-title">Save before a new post?</h2>
				<p class="tibbw-modal-body">You have unsaved changes. Save a draft first, or leave without saving.</p>
				<div class="tibbw-modal-actions tibbw-modal-actions-triple">
					<button type="button" class="tibbw-btn tibbw-btn-secondary" data-tibbw-unsaved-close>Cancel</button>
					<button type="button" class="tibbw-btn tibbw-btn-secondary" data-tibbw-unsaved-leave>Leave without saving</button>
					<button type="button" class="tibbw-btn tibbw-btn-primary" data-tibbw-unsaved-save>Save draft</button>
				</div>
			</div>
		</div>
		<?php
	}

	private static function render_pack_modal(): void {
		?>
		<div class="tibbw-modal" id="tibbw-pack-modal" hidden>
			<div class="tibbw-modal-backdrop" data-tibbw-pack-close></div>
			<div class="tibbw-modal-card" role="dialog" aria-modal="true" aria-labelledby="tibbw-pack-title">
				<h2 id="tibbw-pack-title" class="tibbw-modal-title">Change template?</h2>
				<p class="tibbw-modal-body">Changing template may drop sections that do not map across.</p>
				<div class="tibbw-modal-actions">
					<button type="button" class="tibbw-btn tibbw-btn-secondary" data-tibbw-pack-close>Cancel</button>
					<button type="button" class="tibbw-btn tibbw-btn-primary" data-tibbw-pack-confirm>Change template</button>
				</div>
			</div>
		</div>
		<?php
	}

	private static function render_messages(): void {
		// Flash query args only (post-redirect).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$get = wp_unslash( $_GET );

		if ( ! empty( $get['tibbw_saved'] ) ) {
			self::emit_message( 'Draft saved', 'You can keep editing or publish when ready.', 'ok' );
		}
		if ( ! empty( $get['tibbw_published'] ) ) {
			$view  = isset( $get['tibbw_view'] ) ? absint( $get['tibbw_view'] ) : 0;
			$link  = $view ? get_permalink( $view ) : '';
			$extra = $link ? ' <a href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">View live</a>' : '';
			self::emit_message( 'Published', 'Your post is on the blog.' . $extra, 'ok' );
		}
		if ( ! empty( $get['tibbw_pending'] ) ) {
			self::emit_message( 'Submitted', 'Your post has been submitted for review by an editor.', 'ok' );
		}
		if ( ! empty( $get['tibbw_deleted'] ) ) {
			self::emit_message( 'Deleted', 'That post has been removed.', 'ok' );
		}
		if ( ! empty( $get['tibbw_error'] ) ) {
			$raw = sanitize_text_field( (string) $get['tibbw_error'] );
			$map = array(
				'title'           => 'Add a title.',
				'content'         => 'Add some article text.',
				'featured_upload' => 'The photo did not upload. Try again.',
				'save'            => 'Could not save. Try again.',
			);
			$parts = array();
			foreach ( explode( ',', $raw ) as $key ) {
				$parts[] = $map[ $key ] ?? 'Check the form and try again.';
			}
			if ( ! empty( $get['tibbw_msg'] ) ) {
				$parts[] = sanitize_text_field( rawurldecode( (string) $get['tibbw_msg'] ) );
			}
			self::emit_message( 'Could not save', implode( ' ', array_unique( $parts ) ), 'warning' );
		}
	}

	private static function emit_message( string $title, string $body, string $kind ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- message_box() escapes title/body.
		echo self::message_box( $title, $body, $kind );
	}

	private static function message_box( string $title, string $body, string $kind ): string {
		$class = 'tibbw-alert tibbw-alert-' . sanitize_html_class( $kind );
		$auto  = ( 'ok' === $kind ) ? ' data-tibbw-autohide="1"' : '';
		return '<div class="' . esc_attr( $class ) . '"' . $auto . '><strong>' . esc_html( $title ) . '</strong><p>' . wp_kses_post( $body ) . '</p></div>';
	}

	private static function value( string $key, string $fallback ): string {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash[ $key ] ) ) {
			return (string) $stash[ $key ];
		}
		return $fallback;
	}

	private static function body_value(): string {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_content'] ) ) {
			return (string) $stash['tibbw_content'];
		}
		return self::$editing ? (string) self::$editing->post_content : '';
	}

	private static function byline_value(): string {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_byline'] ) && '' !== (string) $stash['tibbw_byline'] ) {
			return (string) $stash['tibbw_byline'];
		}
		if ( self::$editing ) {
			return TIBBW_Byline::for_post( (int) self::$editing->ID );
		}
		return TIBBW_Byline::default_for_user( get_current_user_id() );
	}

	private static function lede_value(): string {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_lede'] ) ) {
			return (string) $stash['tibbw_lede'];
		}
		if ( self::$editing ) {
			return TIBBW_Media::get_lede( (int) self::$editing->ID );
		}
		return '';
	}

	/**
	 * @return list<int>
	 */
	private static function selected_category_ids(): array {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_cats'] ) && is_array( $stash['tibbw_cats'] ) ) {
			return array_map( 'absint', $stash['tibbw_cats'] );
		}
		if ( self::$editing ) {
			return array_map( 'intval', wp_get_post_categories( self::$editing->ID ) );
		}
		return array();
	}

	/**
	 * @return list<int>
	 */
	private static function selected_tag_ids(): array {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_tags'] ) && is_array( $stash['tibbw_tags'] ) ) {
			return array_map( 'absint', $stash['tibbw_tags'] );
		}
		if ( self::$editing ) {
			$ids = wp_get_post_tags( (int) self::$editing->ID, array( 'fields' => 'ids' ) );
			return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
		}
		return array();
	}

	private static function tags_new_value(): string {
		$stash = get_transient( TIBBW_Submission::stash_key() );
		if ( is_array( $stash ) && isset( $stash['tibbw_tags_new'] ) ) {
			return (string) $stash['tibbw_tags_new'];
		}
		return '';
	}
}
