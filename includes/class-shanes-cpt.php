<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SHANES_CPT {

	const POST_TYPE = 'shanes_signature';
	const META_KEY  = '_shanes_config';

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Email Signatures', 'shanuman-email-signatures' ),
					'singular_name' => __( 'Email Signature', 'shanuman-email-signatures' ),
					'add_new'       => __( 'Add New Signature', 'shanuman-email-signatures' ),
					'add_new_item'  => __( 'Add New Email Signature', 'shanuman-email-signatures' ),
					'edit_item'     => __( 'Edit Email Signature', 'shanuman-email-signatures' ),
					'new_item'      => __( 'New Email Signature', 'shanuman-email-signatures' ),
					'search_items'  => __( 'Search Signatures', 'shanuman-email-signatures' ),
					'not_found'     => __( 'No email signatures found.', 'shanuman-email-signatures' ),
					'all_items'     => __( 'All Signatures', 'shanuman-email-signatures' ),
					'menu_name'     => __( 'Email Signatures', 'shanuman-email-signatures' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 31,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);

		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_admin_header' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'set_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
	}

	public static function get_default_config() {
		$defaults = array(
			'layout'       => 'classic-horizontal',
			'accent_color' => '#a8640a',
			'text_color'   => '#1e293b',
			'muted_color'  => '#64748b',
			'font_family'  => 'sans',
			'full_name'    => 'Alex Morgan',
			'job_title'    => 'Creative Director',
			'company'      => 'Harbour & Pine Studio',
			'phone'        => '+61 8 8950 0123',
			'mobile'       => '+61 400 123 456',
			'email'        => 'alex@harbourpine.example',
			'website'      => 'https://harbourpine.example',
			'address'      => 'Alice Springs, NT, Australia',
			'logo_url'     => '',
			'logo_width'   => 84,
			'linkedin'     => 'https://linkedin.com/in/example',
			'instagram'    => '',
			'x_url'        => '',
			'facebook'     => '',
			'banner_url'   => '',
			'banner_link'  => '',
			'disclaimer'   => 'This email and any attachments are confidential and intended solely for the addressee.',
		);
		return apply_filters( 'shanes_default_config', $defaults );
	}

	public static function get_config( $post_id ) {
		$saved = get_post_meta( $post_id, self::META_KEY, true );
		if ( ! is_array( $saved ) ) {
			return self::get_default_config();
		}
		return wp_parse_args( $saved, self::get_default_config() );
	}

	public static function enqueue_admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'shanes-admin-builder',
			SHANES_URL . 'assets/css/admin-builder.css',
			array(),
			SHANES_VERSION . '.' . filemtime( SHANES_PATH . 'assets/css/admin-builder.css' )
		);
		wp_enqueue_script(
			'shanes-admin-builder',
			SHANES_URL . 'assets/js/admin-builder.js',
			array(),
			SHANES_VERSION . '.' . filemtime( SHANES_PATH . 'assets/js/admin-builder.js' ),
			true
		);
		wp_localize_script(
			'shanes-admin-builder',
			'shanesAdminData',
			array(
				'placeholderHeadshot' => SHANES_URL . 'assets/img/placeholder-headshot.png',
				'placeholderBanner'   => SHANES_URL . 'assets/img/placeholder-banner.png',
			)
		);
	}

	public static function render_admin_header() {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || 'edit' !== $screen->base ) {
			return;
		}
		?>
		<div class="shanes-admin-header">
			<div>
				<h1><?php esc_html_e( 'Shanuman Email Signatures', 'shanuman-email-signatures' ); ?></h1>
				<p><?php esc_html_e( 'Build universal, table-based HTML email signatures for Outlook, Gmail, and Apple Mail.', 'shanuman-email-signatures' ); ?></p>
			</div>
			<span class="shanes-version-pill">Core v<?php echo esc_html( SHANES_VERSION ); ?></span>
		</div>
		<?php
	}

	public static function add_meta_boxes() {
		add_meta_box(
			'shanes_signature_builder',
			__( 'Signature Builder & Live Preview', 'shanuman-email-signatures' ),
			array( __CLASS__, 'render_builder_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public static function render_builder_meta_box( $post ) {
		wp_nonce_field( 'shanes_save_signature', 'shanes_signature_nonce' );
		$c       = self::get_config( $post->ID );
		$layouts = SHANES_Renderer::get_layouts();
		$preview = SHANES_Renderer::render_html( $c, $post->ID, true );
		?>
		<div class="shanes-builder-grid" id="shanes-builder-root">
			<div class="shanes-builder-form">
				<div class="shanes-card">
					<h3><?php esc_html_e( '1. Layout & Brand Styling', 'shanuman-email-signatures' ); ?></h3>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_layout"><?php esc_html_e( 'Base Layout', 'shanuman-email-signatures' ); ?></label>
							<select id="shanes_layout" name="shanes_config[layout]" data-shanes-live>
								<?php foreach ( $layouts as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['layout'], $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="shanes-field">
							<label for="shanes_font_family"><?php esc_html_e( 'Email-Safe Font', 'shanuman-email-signatures' ); ?></label>
							<select id="shanes_font_family" name="shanes_config[font_family]" data-shanes-live>
								<option value="sans" <?php selected( $c['font_family'], 'sans' ); ?>>Arial / Helvetica (Sans)</option>
								<option value="georgia" <?php selected( $c['font_family'], 'georgia' ); ?>>Georgia (Serif)</option>
								<option value="verdana" <?php selected( $c['font_family'], 'verdana' ); ?>>Verdana</option>
								<option value="tahoma" <?php selected( $c['font_family'], 'tahoma' ); ?>>Tahoma</option>
							</select>
						</div>
					</div>
					<div class="shanes-field-row shanes-colors-row">
						<div class="shanes-field">
							<label for="shanes_accent_color"><?php esc_html_e( 'Accent', 'shanuman-email-signatures' ); ?></label>
							<input type="color" id="shanes_accent_color" name="shanes_config[accent_color]" value="<?php echo esc_attr( $c['accent_color'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_text_color"><?php esc_html_e( 'Text', 'shanuman-email-signatures' ); ?></label>
							<input type="color" id="shanes_text_color" name="shanes_config[text_color]" value="<?php echo esc_attr( $c['text_color'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_muted_color"><?php esc_html_e( 'Muted', 'shanuman-email-signatures' ); ?></label>
							<input type="color" id="shanes_muted_color" name="shanes_config[muted_color]" value="<?php echo esc_attr( $c['muted_color'] ); ?>" data-shanes-live>
						</div>
					</div>
				</div>

				<div class="shanes-card">
					<h3><?php esc_html_e( '2. Contact Details', 'shanuman-email-signatures' ); ?></h3>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_full_name"><?php esc_html_e( 'Full Name', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="shanes_full_name" name="shanes_config[full_name]" value="<?php echo esc_attr( $c['full_name'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_job_title"><?php esc_html_e( 'Job Title / Role', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="shanes_job_title" name="shanes_config[job_title]" value="<?php echo esc_attr( $c['job_title'] ); ?>" data-shanes-live>
						</div>
					</div>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_company"><?php esc_html_e( 'Company / Agency', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="shanes_company" name="shanes_config[company]" value="<?php echo esc_attr( $c['company'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_address"><?php esc_html_e( 'Location / Address', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="shanes_address" name="shanes_config[address]" value="<?php echo esc_attr( $c['address'] ); ?>" data-shanes-live>
						</div>
					</div>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_phone"><?php esc_html_e( 'Phone', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="shanes_phone" name="shanes_config[phone]" value="<?php echo esc_attr( $c['phone'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_mobile"><?php esc_html_e( 'Mobile', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="shanes_mobile" name="shanes_config[mobile]" value="<?php echo esc_attr( $c['mobile'] ); ?>" data-shanes-live>
						</div>
					</div>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_email"><?php esc_html_e( 'Email Address', 'shanuman-email-signatures' ); ?></label>
							<input type="email" id="shanes_email" name="shanes_config[email]" value="<?php echo esc_attr( $c['email'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_website"><?php esc_html_e( 'Website URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="shanes_website" name="shanes_config[website]" value="<?php echo esc_attr( $c['website'] ); ?>" data-shanes-live>
						</div>
					</div>
				</div>

				<div class="shanes-card">
					<h3><?php esc_html_e( '3. Logo, Banner & Social Links', 'shanuman-email-signatures' ); ?></h3>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_logo_url"><?php esc_html_e( 'Logo / Headshot URL', 'shanuman-email-signatures' ); ?></label>
							<div class="shanes-media-row">
								<input type="url" id="shanes_logo_url" name="shanes_config[logo_url]" value="<?php echo esc_attr( $c['logo_url'] ); ?>" data-shanes-live placeholder="https://...">
								<button type="button" class="button shanes-media-btn" data-target="shanes_logo_url"><?php esc_html_e( 'Choose', 'shanuman-email-signatures' ); ?></button>
							</div>
							<p class="description shanes-field-hint"><?php esc_html_e( 'Recommended: 200 × 200 px square PNG or JPG (2× retina). Avoid SVG for Outlook compatibility.', 'shanuman-email-signatures' ); ?></p>
						</div>
						<div class="shanes-field">
							<label for="shanes_logo_width"><?php esc_html_e( 'Logo / Headshot Display Width (px)', 'shanuman-email-signatures' ); ?></label>
							<input type="number" id="shanes_logo_width" name="shanes_config[logo_width]" min="32" max="220" value="<?php echo esc_attr( $c['logo_width'] ); ?>" data-shanes-live>
							<p class="description shanes-field-hint"><?php esc_html_e( 'Typical display width: 64–96 px (84 px default) to keep signature under 460 px wide.', 'shanuman-email-signatures' ); ?></p>
						</div>
					</div>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_banner_url"><?php esc_html_e( 'Default / Evergreen Banner URL', 'shanuman-email-signatures' ); ?></label>
							<div class="shanes-media-row">
								<input type="url" id="shanes_banner_url" name="shanes_config[banner_url]" value="<?php echo esc_attr( $c['banner_url'] ); ?>" data-shanes-live placeholder="Optional default banner image">
								<button type="button" class="button shanes-media-btn" data-target="shanes_banner_url"><?php esc_html_e( 'Choose', 'shanuman-email-signatures' ); ?></button>
							</div>
							<p class="description shanes-field-hint"><?php esc_html_e( 'Recommended: 920 × 160 px PNG or JPG (460 px display width). Shown automatically whenever no scheduled campaign banner is active.', 'shanuman-email-signatures' ); ?></p>
						</div>
						<div class="shanes-field">
							<label for="shanes_banner_link"><?php esc_html_e( 'Banner Click URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="shanes_banner_link" name="shanes_config[banner_link]" value="<?php echo esc_attr( $c['banner_link'] ); ?>" data-shanes-live placeholder="https://...">
							<p class="description shanes-field-hint"><?php esc_html_e( 'Optional landing page or calendar booking URL when recipients click the banner.', 'shanuman-email-signatures' ); ?></p>
						</div>
					</div>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_linkedin"><?php esc_html_e( 'LinkedIn URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="shanes_linkedin" name="shanes_config[linkedin]" value="<?php echo esc_attr( $c['linkedin'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_instagram"><?php esc_html_e( 'Instagram URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="shanes_instagram" name="shanes_config[instagram]" value="<?php echo esc_attr( $c['instagram'] ); ?>" data-shanes-live>
						</div>
					</div>
					<div class="shanes-field-row">
						<div class="shanes-field">
							<label for="shanes_x_url"><?php esc_html_e( 'X / Twitter URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="shanes_x_url" name="shanes_config[x_url]" value="<?php echo esc_attr( $c['x_url'] ); ?>" data-shanes-live>
						</div>
						<div class="shanes-field">
							<label for="shanes_facebook"><?php esc_html_e( 'Facebook URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="shanes_facebook" name="shanes_config[facebook]" value="<?php echo esc_attr( $c['facebook'] ); ?>" data-shanes-live>
						</div>
					</div>
					<div class="shanes-field">
						<label for="shanes_disclaimer"><?php esc_html_e( 'Footer Disclaimer / Confidentiality Note', 'shanuman-email-signatures' ); ?></label>
						<textarea id="shanes_disclaimer" name="shanes_config[disclaimer]" rows="2" data-shanes-live><?php echo esc_textarea( $c['disclaimer'] ); ?></textarea>
					</div>
				</div>

				<?php do_action( 'shanes_after_builder_meta_box', $post, $c ); ?>
			</div>

			<div class="shanes-builder-preview">
				<div class="shanes-preview-sticky">
					<div class="shanes-preview-toolbar">
						<strong><?php esc_html_e( 'Live Email Preview', 'shanuman-email-signatures' ); ?></strong>
						<div class="shanes-preview-modes" role="group">
							<button type="button" class="button is-active" data-shanes-mode="desktop"><?php esc_html_e( 'Desktop', 'shanuman-email-signatures' ); ?></button>
							<button type="button" class="button" data-shanes-mode="mobile"><?php esc_html_e( 'Mobile', 'shanuman-email-signatures' ); ?></button>
							<button type="button" class="button" data-shanes-mode="dark"><?php esc_html_e( 'Dark Mode', 'shanuman-email-signatures' ); ?></button>
						</div>
					</div>

					<div class="shanes-email-canvas" id="shanes-email-canvas">
						<div class="shanes-email-mock-hdr">
							<span><strong>To:</strong> client@company.com</span>
							<span><strong>Subject:</strong> Project Update</span>
						</div>
						<div class="shanes-email-mock-body">
							<p>Hi there,<br>Please let us know your thoughts on the staging preview.</p>
							<div id="shanes-live-output"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside SHANES_Renderer::render_html(). ?></div>
						</div>
					</div>

					<div class="shanes-export-actions">
						<button type="button" class="button button-primary" id="shanes-copy-rich"><?php esc_html_e( 'Copy Signature (Gmail / Outlook)', 'shanuman-email-signatures' ); ?></button>
						<button type="button" class="button" id="shanes-copy-raw"><?php esc_html_e( 'Copy Raw HTML', 'shanuman-email-signatures' ); ?></button>
						<button type="button" class="button" id="shanes-download-html"><?php esc_html_e( 'Download .html', 'shanuman-email-signatures' ); ?></button>
					</div>
					<p class="description shanes-copy-status" id="shanes-copy-status"></p>
				</div>
			</div>
		</div>
		<?php
	}

	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['shanes_signature_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['shanes_signature_nonce'] ) ), 'shanes_save_signature' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['shanes_config'] ) && is_array( $_POST['shanes_config'] ) ? wp_unslash( $_POST['shanes_config'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$d   = self::get_default_config();

		$clean = array(
			'layout'       => sanitize_key( $raw['layout'] ?? $d['layout'] ),
			'accent_color' => sanitize_hex_color( $raw['accent_color'] ?? $d['accent_color'] ) ?: $d['accent_color'],
			'text_color'   => sanitize_hex_color( $raw['text_color'] ?? $d['text_color'] ) ?: $d['text_color'],
			'muted_color'  => sanitize_hex_color( $raw['muted_color'] ?? $d['muted_color'] ) ?: $d['muted_color'],
			'font_family'  => sanitize_key( $raw['font_family'] ?? 'sans' ),
			'full_name'    => sanitize_text_field( $raw['full_name'] ?? '' ),
			'job_title'    => sanitize_text_field( $raw['job_title'] ?? '' ),
			'company'      => sanitize_text_field( $raw['company'] ?? '' ),
			'phone'        => sanitize_text_field( $raw['phone'] ?? '' ),
			'mobile'       => sanitize_text_field( $raw['mobile'] ?? '' ),
			'email'        => sanitize_email( $raw['email'] ?? '' ),
			'website'      => esc_url_raw( $raw['website'] ?? '' ),
			'address'      => sanitize_text_field( $raw['address'] ?? '' ),
			'logo_url'     => esc_url_raw( $raw['logo_url'] ?? '' ),
			'logo_width'   => max( 32, min( 220, absint( $raw['logo_width'] ?? 84 ) ) ),
			'linkedin'     => esc_url_raw( $raw['linkedin'] ?? '' ),
			'instagram'    => esc_url_raw( $raw['instagram'] ?? '' ),
			'x_url'        => esc_url_raw( $raw['x_url'] ?? '' ),
			'facebook'     => esc_url_raw( $raw['facebook'] ?? '' ),
			'banner_url'   => esc_url_raw( $raw['banner_url'] ?? '' ),
			'banner_link'  => esc_url_raw( $raw['banner_link'] ?? '' ),
			'disclaimer'   => sanitize_textarea_field( $raw['disclaimer'] ?? '' ),
		);

		$clean = apply_filters( 'shanes_save_signature_config', $clean, $post_id );
		update_post_meta( $post_id, self::META_KEY, $clean );
	}

	public static function set_columns( $cols ) {
		return array(
			'cb'            => $cols['cb'],
			'title'         => __( 'Signature', 'shanuman-email-signatures' ),
			'shanes_person' => __( 'Person & Role', 'shanuman-email-signatures' ),
			'shanes_layout' => __( 'Layout', 'shanuman-email-signatures' ),
			'date'          => $cols['date'],
		);
	}

	public static function render_column( $col, $post_id ) {
		$c = self::get_config( $post_id );
		if ( 'shanes_person' === $col ) {
			echo esc_html( trim( $c['full_name'] . ' — ' . $c['company'], ' —' ) );
		} elseif ( 'shanes_layout' === $col ) {
			$layouts = SHANES_Renderer::get_layouts();
			echo esc_html( $layouts[ $c['layout'] ] ?? $c['layout'] );
		}
	}
}
