<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SES_CPT {

	public static function register() {
		register_post_type(
			'ses_signature',
			array(
				'labels'          => array(
					'name'               => __( 'Email Signatures', 'shanuman-email-signatures' ),
					'singular_name'      => __( 'Email Signature', 'shanuman-email-signatures' ),
					'add_new'            => __( 'Add New Signature', 'shanuman-email-signatures' ),
					'add_new_item'       => __( 'Add New Email Signature', 'shanuman-email-signatures' ),
					'edit_item'          => __( 'Edit Email Signature', 'shanuman-email-signatures' ),
					'new_item'           => __( 'New Email Signature', 'shanuman-email-signatures' ),
					'search_items'       => __( 'Search Signatures', 'shanuman-email-signatures' ),
					'not_found'          => __( 'No email signatures found.', 'shanuman-email-signatures' ),
					'all_items'          => __( 'All Signatures', 'shanuman-email-signatures' ),
					'menu_name'          => __( 'Email Signatures', 'shanuman-email-signatures' ),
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
		add_action( 'save_post_ses_signature', array( __CLASS__, 'save_meta' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_admin_header' ) );
		add_filter( 'manage_ses_signature_posts_columns', array( __CLASS__, 'set_columns' ) );
		add_action( 'manage_ses_signature_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
	}

	public static function get_default_config() {
		return array(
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
	}

	public static function get_config( $post_id ) {
		$saved = get_post_meta( $post_id, '_ses_config', true );
		if ( ! is_array( $saved ) ) {
			return self::get_default_config();
		}
		return wp_parse_args( $saved, self::get_default_config() );
	}

	public static function enqueue_admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || 'ses_signature' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'ses-admin-builder',
			SES_URL . 'assets/css/admin-builder.css',
			array(),
			SES_VERSION . '.' . filemtime( SES_PATH . 'assets/css/admin-builder.css' )
		);
		wp_enqueue_script(
			'ses-admin-builder',
			SES_URL . 'assets/js/admin-builder.js',
			array(),
			SES_VERSION . '.' . filemtime( SES_PATH . 'assets/js/admin-builder.js' ),
			true
		);
		wp_localize_script(
			'ses-admin-builder',
			'sesAdminData',
			array(
				'placeholderHeadshot' => SES_URL . 'assets/img/placeholder-headshot.png',
				'placeholderBanner'   => SES_URL . 'assets/img/placeholder-banner.png',
			)
		);
	}

	public static function render_admin_header() {
		$screen = get_current_screen();
		if ( ! $screen || 'ses_signature' !== $screen->post_type || 'edit' !== $screen->base ) {
			return;
		}
		?>
		<div class="ses-admin-header">
			<div>
				<h1><?php esc_html_e( 'Shanuman Email Signatures', 'shanuman-email-signatures' ); ?></h1>
				<p><?php esc_html_e( 'Build universal, table-based HTML email signatures for Outlook, Gmail, and Apple Mail.', 'shanuman-email-signatures' ); ?></p>
			</div>
			<span class="ses-version-pill">Core v<?php echo esc_html( SES_VERSION ); ?></span>
		</div>
		<?php
	}

	public static function add_meta_boxes() {
		add_meta_box(
			'ses_signature_builder',
			__( 'Signature Builder & Live Preview', 'shanuman-email-signatures' ),
			array( __CLASS__, 'render_builder_meta_box' ),
			'ses_signature',
			'normal',
			'high'
		);
	}

	public static function render_builder_meta_box( $post ) {
		wp_nonce_field( 'ses_save_signature', 'ses_signature_nonce' );
		$c       = self::get_config( $post->ID );
		$layouts = SES_Renderer::get_layouts();
		$preview = SES_Renderer::render_html( $c, $post->ID, true );
		?>
		<div class="ses-builder-grid" id="ses-builder-root">
			<div class="ses-builder-form">
				<div class="ses-card">
					<h3><?php esc_html_e( '1. Layout & Brand Styling', 'shanuman-email-signatures' ); ?></h3>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_layout"><?php esc_html_e( 'Base Layout', 'shanuman-email-signatures' ); ?></label>
							<select id="ses_layout" name="ses_config[layout]" data-ses-live>
								<?php foreach ( $layouts as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['layout'], $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ses-field">
							<label for="ses_font_family"><?php esc_html_e( 'Email-Safe Font', 'shanuman-email-signatures' ); ?></label>
							<select id="ses_font_family" name="ses_config[font_family]" data-ses-live>
								<option value="sans" <?php selected( $c['font_family'], 'sans' ); ?>>Arial / Helvetica (Sans)</option>
								<option value="georgia" <?php selected( $c['font_family'], 'georgia' ); ?>>Georgia (Serif)</option>
								<option value="verdana" <?php selected( $c['font_family'], 'verdana' ); ?>>Verdana</option>
								<option value="tahoma" <?php selected( $c['font_family'], 'tahoma' ); ?>>Tahoma</option>
							</select>
						</div>
					</div>
					<div class="ses-field-row ses-colors-row">
						<div class="ses-field">
							<label for="ses_accent_color"><?php esc_html_e( 'Accent', 'shanuman-email-signatures' ); ?></label>
							<input type="color" id="ses_accent_color" name="ses_config[accent_color]" value="<?php echo esc_attr( $c['accent_color'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_text_color"><?php esc_html_e( 'Text', 'shanuman-email-signatures' ); ?></label>
							<input type="color" id="ses_text_color" name="ses_config[text_color]" value="<?php echo esc_attr( $c['text_color'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_muted_color"><?php esc_html_e( 'Muted', 'shanuman-email-signatures' ); ?></label>
							<input type="color" id="ses_muted_color" name="ses_config[muted_color]" value="<?php echo esc_attr( $c['muted_color'] ); ?>" data-ses-live>
						</div>
					</div>
				</div>

				<div class="ses-card">
					<h3><?php esc_html_e( '2. Contact Details', 'shanuman-email-signatures' ); ?></h3>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_full_name"><?php esc_html_e( 'Full Name', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="ses_full_name" name="ses_config[full_name]" value="<?php echo esc_attr( $c['full_name'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_job_title"><?php esc_html_e( 'Job Title / Role', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="ses_job_title" name="ses_config[job_title]" value="<?php echo esc_attr( $c['job_title'] ); ?>" data-ses-live>
						</div>
					</div>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_company"><?php esc_html_e( 'Company / Agency', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="ses_company" name="ses_config[company]" value="<?php echo esc_attr( $c['company'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_address"><?php esc_html_e( 'Location / Address', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="ses_address" name="ses_config[address]" value="<?php echo esc_attr( $c['address'] ); ?>" data-ses-live>
						</div>
					</div>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_phone"><?php esc_html_e( 'Phone', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="ses_phone" name="ses_config[phone]" value="<?php echo esc_attr( $c['phone'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_mobile"><?php esc_html_e( 'Mobile', 'shanuman-email-signatures' ); ?></label>
							<input type="text" id="ses_mobile" name="ses_config[mobile]" value="<?php echo esc_attr( $c['mobile'] ); ?>" data-ses-live>
						</div>
					</div>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_email"><?php esc_html_e( 'Email Address', 'shanuman-email-signatures' ); ?></label>
							<input type="email" id="ses_email" name="ses_config[email]" value="<?php echo esc_attr( $c['email'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_website"><?php esc_html_e( 'Website URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="ses_website" name="ses_config[website]" value="<?php echo esc_attr( $c['website'] ); ?>" data-ses-live>
						</div>
					</div>
				</div>

				<div class="ses-card">
					<h3><?php esc_html_e( '3. Logo, Banner & Social Links', 'shanuman-email-signatures' ); ?></h3>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_logo_url"><?php esc_html_e( 'Logo / Headshot URL', 'shanuman-email-signatures' ); ?></label>
							<div class="ses-media-row">
								<input type="url" id="ses_logo_url" name="ses_config[logo_url]" value="<?php echo esc_attr( $c['logo_url'] ); ?>" data-ses-live placeholder="https://...">
								<button type="button" class="button ses-media-btn" data-target="ses_logo_url"><?php esc_html_e( 'Choose', 'shanuman-email-signatures' ); ?></button>
							</div>
							<p class="description ses-field-hint"><?php esc_html_e( 'Recommended: 200 × 200 px square PNG or JPG (2× retina). Avoid SVG for Outlook compatibility.', 'shanuman-email-signatures' ); ?></p>
						</div>
						<div class="ses-field">
							<label for="ses_logo_width"><?php esc_html_e( 'Logo / Headshot Display Width (px)', 'shanuman-email-signatures' ); ?></label>
							<input type="number" id="ses_logo_width" name="ses_config[logo_width]" min="32" max="220" value="<?php echo esc_attr( $c['logo_width'] ); ?>" data-ses-live>
							<p class="description ses-field-hint"><?php esc_html_e( 'Typical display width: 64–96 px (84 px default) to keep signature under 460 px wide.', 'shanuman-email-signatures' ); ?></p>
						</div>
					</div>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_banner_url"><?php esc_html_e( 'Promo / Seasonal Banner URL', 'shanuman-email-signatures' ); ?></label>
							<div class="ses-media-row">
								<input type="url" id="ses_banner_url" name="ses_config[banner_url]" value="<?php echo esc_attr( $c['banner_url'] ); ?>" data-ses-live placeholder="Optional banner image">
								<button type="button" class="button ses-media-btn" data-target="ses_banner_url"><?php esc_html_e( 'Choose', 'shanuman-email-signatures' ); ?></button>
							</div>
							<p class="description ses-field-hint"><?php esc_html_e( 'Recommended: 920 × 160 px PNG or JPG (locks automatically to 460 px signature width).', 'shanuman-email-signatures' ); ?></p>
						</div>
						<div class="ses-field">
							<label for="ses_banner_link"><?php esc_html_e( 'Banner Click URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="ses_banner_link" name="ses_config[banner_link]" value="<?php echo esc_attr( $c['banner_link'] ); ?>" data-ses-live placeholder="https://...">
							<p class="description ses-field-hint"><?php esc_html_e( 'Optional landing page or calendar booking URL when recipients click the banner.', 'shanuman-email-signatures' ); ?></p>
						</div>
					</div>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_linkedin"><?php esc_html_e( 'LinkedIn URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="ses_linkedin" name="ses_config[linkedin]" value="<?php echo esc_attr( $c['linkedin'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_instagram"><?php esc_html_e( 'Instagram URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="ses_instagram" name="ses_config[instagram]" value="<?php echo esc_attr( $c['instagram'] ); ?>" data-ses-live>
						</div>
					</div>
					<div class="ses-field-row">
						<div class="ses-field">
							<label for="ses_x_url"><?php esc_html_e( 'X / Twitter URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="ses_x_url" name="ses_config[x_url]" value="<?php echo esc_attr( $c['x_url'] ); ?>" data-ses-live>
						</div>
						<div class="ses-field">
							<label for="ses_facebook"><?php esc_html_e( 'Facebook URL', 'shanuman-email-signatures' ); ?></label>
							<input type="url" id="ses_facebook" name="ses_config[facebook]" value="<?php echo esc_attr( $c['facebook'] ); ?>" data-ses-live>
						</div>
					</div>
					<div class="ses-field">
						<label for="ses_disclaimer"><?php esc_html_e( 'Footer Disclaimer / Confidentiality Note', 'shanuman-email-signatures' ); ?></label>
						<textarea id="ses_disclaimer" name="ses_config[disclaimer]" rows="2" data-ses-live><?php echo esc_textarea( $c['disclaimer'] ); ?></textarea>
					</div>
				</div>

				<?php do_action( 'ses_after_builder_meta_box', $post, $c ); ?>
			</div>

			<div class="ses-builder-preview">
				<div class="ses-preview-sticky">
					<div class="ses-preview-toolbar">
						<strong><?php esc_html_e( 'Live Email Preview', 'shanuman-email-signatures' ); ?></strong>
						<div class="ses-preview-modes" role="group">
							<button type="button" class="button is-active" data-ses-mode="desktop"><?php esc_html_e( 'Desktop', 'shanuman-email-signatures' ); ?></button>
							<button type="button" class="button" data-ses-mode="mobile"><?php esc_html_e( 'Mobile', 'shanuman-email-signatures' ); ?></button>
							<button type="button" class="button" data-ses-mode="dark"><?php esc_html_e( 'Dark Mode', 'shanuman-email-signatures' ); ?></button>
						</div>
					</div>

					<div class="ses-email-canvas" id="ses-email-canvas">
						<div class="ses-email-mock-hdr">
							<span><strong>To:</strong> client@company.com</span>
							<span><strong>Subject:</strong> Project Update</span>
						</div>
						<div class="ses-email-mock-body">
							<p>Hi there,<br>Please let us know your thoughts on the staging preview.</p>
							<div id="ses-live-output"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside SES_Renderer::render_html(). ?></div>
						</div>
					</div>

					<div class="ses-export-actions">
						<button type="button" class="button button-primary" id="ses-copy-rich"><?php esc_html_e( 'Copy Signature (Gmail / Outlook)', 'shanuman-email-signatures' ); ?></button>
						<button type="button" class="button" id="ses-copy-raw"><?php esc_html_e( 'Copy Raw HTML', 'shanuman-email-signatures' ); ?></button>
						<button type="button" class="button" id="ses-download-html"><?php esc_html_e( 'Download .html', 'shanuman-email-signatures' ); ?></button>
					</div>
					<p class="description ses-copy-status" id="ses-copy-status"></p>
				</div>
			</div>
		</div>
		<?php
	}

	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['ses_signature_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ses_signature_nonce'] ) ), 'ses_save_signature' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['ses_config'] ) && is_array( $_POST['ses_config'] ) ? wp_unslash( $_POST['ses_config'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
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

		$clean = apply_filters( 'ses_save_signature_config', $clean, $post_id );
		update_post_meta( $post_id, '_ses_config', $clean );
	}

	public static function set_columns( $cols ) {
		return array(
			'cb'         => $cols['cb'],
			'title'      => __( 'Signature', 'shanuman-email-signatures' ),
			'ses_person' => __( 'Person & Role', 'shanuman-email-signatures' ),
			'ses_layout' => __( 'Layout', 'shanuman-email-signatures' ),
			'date'       => $cols['date'],
		);
	}

	public static function render_column( $col, $post_id ) {
		$c = self::get_config( $post_id );
		if ( 'ses_person' === $col ) {
			echo esc_html( trim( $c['full_name'] . ' — ' . $c['company'], ' —' ) );
		} elseif ( 'ses_layout' === $col ) {
			$layouts = SES_Renderer::get_layouts();
			echo esc_html( $layouts[ $c['layout'] ] ?? $c['layout'] );
		}
	}
}
