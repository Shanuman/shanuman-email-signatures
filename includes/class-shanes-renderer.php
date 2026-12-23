<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SHANES_Renderer {

	/**
	 * Returns registered base layouts (filterable by Pro).
	 */
	public static function get_layouts() {
		$layouts = array(
			'classic-horizontal' => __( 'Classic Horizontal (Logo Left)', 'shanuman-email-signatures' ),
			'stacked-minimal'    => __( 'Stacked Minimal (Top-to-Bottom)', 'shanuman-email-signatures' ),
			'compact-left-bar'   => __( 'Compact Left Accent Bar', 'shanuman-email-signatures' ),
			'executive-card'     => __( 'Executive Framed Card', 'shanuman-email-signatures' ),
		);

		return apply_filters( 'shanes_registered_layouts', $layouts );
	}

	/**
	 * Renders a universally compatible, table-based HTML email signature with 100% inline CSS.
	 *
	 * @param array $config            Saved configuration.
	 * @param int   $post_id           Optional signature post ID.
	 * @param bool  $use_placeholders  Whether blank image fields should show neutral preview placeholders.
	 */
	public static function render_html( $config, $post_id = 0, $use_placeholders = false ) {
		$d = SHANES_CPT::get_default_config();
		$c = wp_parse_args( is_array( $config ) ? $config : array(), $d );

		$layout      = sanitize_key( $c['layout'] ?? 'classic-horizontal' );
		$accent      = sanitize_hex_color( $c['accent_color'] ?? '#a8640a' ) ?: '#a8640a';
		$text_color  = sanitize_hex_color( $c['text_color'] ?? '#1e293b' ) ?: '#1e293b';
		$muted_color = sanitize_hex_color( $c['muted_color'] ?? '#64748b' ) ?: '#64748b';
		$font_family = self::safe_font_stack( $c['font_family'] ?? 'sans' );

		$name    = esc_html( $c['full_name'] ?? '' );
		$role    = esc_html( $c['job_title'] ?? '' );
		$company = esc_html( $c['company'] ?? '' );
		$phone   = esc_html( $c['phone'] ?? '' );
		$mobile  = esc_html( $c['mobile'] ?? '' );
		$email   = sanitize_email( $c['email'] ?? '' );
		$website = esc_url( $c['website'] ?? '' );
		$address = esc_html( $c['address'] ?? '' );

		$logo_url   = esc_url( $c['logo_url'] ?? '' );
		$logo_w     = max( 32, min( 220, absint( $c['logo_width'] ?? 84 ) ) );
		$banner_url = esc_url( $c['banner_url'] ?? '' );
		$banner_lnk = esc_url( $c['banner_link'] ?? '' );
		$disclaimer = esc_html( $c['disclaimer'] ?? '' );

		if ( $use_placeholders && '' === $logo_url ) {
			$logo_url = esc_url( SHANES_URL . 'assets/img/placeholder-headshot.png' );
		}
		if ( $use_placeholders && '' === $banner_url ) {
			$banner_url = esc_url( SHANES_URL . 'assets/img/placeholder-banner.png' );
		}

		// Contact lines
		$contact_parts = array();
		if ( $phone !== '' ) {
			$tel_href        = 'tel:' . preg_replace( '/[^0-9+\-]/', '', $c['phone'] );
			$contact_parts[] = '<span data-shanes-role="muted" style="color:' . $muted_color . ';">P:</span> <a data-shanes-role="text" href="' . esc_url( $tel_href ) . '" style="color:' . $text_color . ';text-decoration:none;">' . $phone . '</a>';
		}
		if ( $mobile !== '' ) {
			$mob_href        = 'tel:' . preg_replace( '/[^0-9+\-]/', '', $c['mobile'] );
			$contact_parts[] = '<span data-shanes-role="muted" style="color:' . $muted_color . ';">M:</span> <a data-shanes-role="text" href="' . esc_url( $mob_href ) . '" style="color:' . $text_color . ';text-decoration:none;">' . $mobile . '</a>';
		}

		$web_parts = array();
		if ( $email !== '' ) {
			$web_parts[] = '<a data-shanes-role="accent" href="mailto:' . esc_attr( $email ) . '" style="color:' . $accent . ';text-decoration:none;">' . esc_html( $email ) . '</a>';
		}
		if ( $website !== '' ) {
			$display_url = preg_replace( '#^https?://#i', '', rtrim( $website, '/' ) );
			$web_parts[] = '<a data-shanes-role="accent" href="' . $website . '" style="color:' . $accent . ';text-decoration:none;">' . esc_html( $display_url ) . '</a>';
		}

		// Social links
		$socials = array();
		foreach ( array(
			'linkedin'  => 'LinkedIn',
			'instagram' => 'Instagram',
			'x_url'     => 'X',
			'facebook'  => 'Facebook',
		) as $key => $label ) {
			$u = esc_url( $c[ $key ] ?? '' );
			if ( $u !== '' ) {
				$socials[] = '<a data-shanes-role="accent" href="' . $u . '" style="color:' . $accent . ';text-decoration:none;font-weight:600;font-size:12px;">' . esc_html( $label ) . '</a>';
			}
		}

		$details_html = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' . $font_family . ';font-size:13px;line-height:1.45;color:' . $text_color . ';">';
		if ( $name !== '' ) {
			$details_html .= '<tr><td data-shanes-role="text" style="padding:0 0 2px 0;font-size:16px;font-weight:700;color:' . $text_color . ';line-height:1.25;">' . $name . '</td></tr>';
		}
		if ( $role !== '' || $company !== '' ) {
			$sub = trim( $role . ( $role !== '' && $company !== '' ? ' &bull; ' : '' ) . $company );
			$details_html .= '<tr><td data-shanes-role="accent" style="padding:0 0 8px 0;font-size:13px;font-weight:600;color:' . $accent . ';line-height:1.3;">' . $sub . '</td></tr>';
		}
		if ( ! empty( $contact_parts ) ) {
			$contact_count = count( $contact_parts );
			$contact_spans = array();
			foreach ( $contact_parts as $idx => $part ) {
				$pad             = ( $idx < $contact_count - 1 ) ? 'padding-right:12px;' : '';
				$contact_spans[] = '<span style="display:inline-block;white-space:nowrap;' . $pad . '">' . $part . '</span>';
			}
			$details_html .= '<tr><td data-shanes-role="text" style="padding:0 0 2px 0;font-size:12.5px;color:' . $text_color . ';">' . implode( ' ', $contact_spans ) . '</td></tr>';
		}
		if ( ! empty( $web_parts ) ) {
			$web_count = count( $web_parts );
			$web_spans = array();
			foreach ( $web_parts as $idx => $part ) {
				$pad         = ( $idx < $web_count - 1 ) ? 'padding-right:12px;' : '';
				$web_spans[] = '<span style="display:inline-block;white-space:nowrap;' . $pad . '">' . $part . '</span>';
			}
			$details_html .= '<tr><td style="padding:0 0 2px 0;font-size:12.5px;">' . implode( ' ', $web_spans ) . '</td></tr>';
		}
		if ( $address !== '' ) {
			$details_html .= '<tr><td data-shanes-role="muted" style="padding:2px 0 0 0;font-size:12px;color:' . $muted_color . ';">' . $address . '</td></tr>';
		}
		if ( ! empty( $socials ) ) {
			$details_html .= '<tr><td style="padding:8px 0 0 0;font-size:12px;">' . implode( ' &nbsp;&middot;&nbsp; ', $socials ) . '</td></tr>';
		}
		$details_html .= '</table>';

		$logo_img = '';
		if ( $logo_url !== '' ) {
			$logo_img = '<img src="' . $logo_url . '" alt="' . ( $company !== '' ? $company : $name ) . '" width="' . $logo_w . '" style="display:block;width:' . $logo_w . 'px;max-width:100%;height:auto;border:0;outline:none;text-decoration:none;border-radius:6px;" />';
		}

		// Layout assembly
		$body_table = '';
		if ( 'stacked-minimal' === $layout ) {
			$body_table .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' . $font_family . ';">';
			if ( $logo_img !== '' ) {
				$body_table .= '<tr><td style="padding:0 0 10px 0;">' . $logo_img . '</td></tr>';
			}
			$body_table .= '<tr><td style="border-top:2px solid ' . $accent . ';padding-top:10px;">' . $details_html . '</td></tr>';
			$body_table .= '</table>';
		} elseif ( 'compact-left-bar' === $layout ) {
			$body_table .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' . $font_family . ';"><tr>';
			$body_table .= '<td style="border-left:3px solid ' . $accent . ';padding:2px 0 2px 14px;vertical-align:top;">';
			if ( $logo_img !== '' ) {
				$body_table .= '<div style="margin-bottom:8px;">' . $logo_img . '</div>';
			}
			$body_table .= $details_html . '</td></tr></table>';
		} elseif ( 'executive-card' === $layout ) {
			$body_table .= '<table data-shanes-role="card" role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' . $font_family . ';border:1px solid #e2e8f0;border-top:3px solid ' . $accent . ';border-radius:8px;background-color:#ffffff;"><tr>';
			if ( $logo_img !== '' ) {
				$body_table .= '<td style="padding:14px 14px 14px 16px;vertical-align:top;">' . $logo_img . '</td>';
				$body_table .= '<td style="padding:14px 18px 14px 4px;vertical-align:top;">' . $details_html . '</td>';
			} else {
				$body_table .= '<td style="padding:14px 18px;vertical-align:top;">' . $details_html . '</td>';
			}
			$body_table .= '</tr></table>';
		} else {
			// classic-horizontal (default)
			$body_table .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' . $font_family . ';"><tr>';
			if ( $logo_img !== '' ) {
				$body_table .= '<td style="padding:0 16px 0 0;vertical-align:top;">' . $logo_img . '</td>';
				$body_table .= '<td style="border-left:2px solid ' . $accent . ';padding:0 0 0 16px;vertical-align:top;">' . $details_html . '</td>';
			} else {
				$body_table .= '<td style="vertical-align:top;">' . $details_html . '</td>';
			}
			$body_table .= '</tr></table>';
		}

		// Optional promo / seasonal banner + legal disclaimer
		$out  = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' . $font_family . ';width:100%;max-width:460px;">';
		$out .= '<tr><td>' . $body_table . '</td></tr>';

		if ( $banner_url !== '' ) {
			$banner_img = '<img src="' . $banner_url . '" alt="Announcement" width="460" style="display:block;width:460px;max-width:100%;height:auto;border:0;border-radius:6px;" />';
			if ( $banner_lnk !== '' ) {
				$banner_img = '<a href="' . $banner_lnk . '" style="text-decoration:none;">' . $banner_img . '</a>';
			}
			$out .= '<tr><td style="padding:12px 0 0 0;">' . $banner_img . '</td></tr>';
		}

		if ( $disclaimer !== '' ) {
			$out .= '<tr><td data-shanes-role="muted" style="padding:10px 0 0 0;font-size:11px;line-height:1.4;color:' . $muted_color . ';">' . $disclaimer . '</td></tr>';
		}

		$out .= '</table>';

		return apply_filters( 'shanes_rendered_signature_html', $out, $c, $post_id );
	}

	private static function safe_font_stack( $key ) {
		$stacks = array(
			'sans'    => 'Arial, Helvetica, sans-serif',
			'georgia' => 'Georgia, "Times New Roman", serif',
			'verdana' => 'Verdana, Geneva, sans-serif',
			'tahoma'  => 'Tahoma, Geneva, sans-serif',
		);

		return isset( $stacks[ $key ] ) ? $stacks[ $key ] : $stacks['sans'];
	}
}
