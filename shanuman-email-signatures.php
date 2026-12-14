<?php
/**
 * Plugin Name: Shanuman Email Signatures
 * Plugin URI: https://github.com/Shanuman/shanuman-email-signatures
 * Description: Lightweight, zero-jQuery WordPress email signature builder outputting clean, table-based HTML signatures that render reliably in Outlook, Gmail, and Apple Mail.
 * Version: 1.0.0
 * Author: Shanuman
 * Author URI: https://github.com/Shanuman/shanuman-email-signatures
 * Text Domain: shanuman-email-signatures
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SES_VERSION', '1.0.0' );
define( 'SES_PATH', plugin_dir_path( __FILE__ ) );
define( 'SES_URL', plugin_dir_url( __FILE__ ) );

require_once SES_PATH . 'includes/class-ses-renderer.php';
require_once SES_PATH . 'includes/class-ses-cpt.php';

/**
 * Initialize plugin hooks.
 */
function ses_init() {
	SES_CPT::register();
}
add_action( 'init', 'ses_init' );

/**
 * Install a sample signature on first activation so users have an instant starting point.
 */
function ses_activate() {
	SES_CPT::register();
	flush_rewrite_rules();

	if ( get_option( 'ses_starter_installed' ) ) {
		return;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'ses_signature',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( empty( $existing ) ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'ses_signature',
				'post_status' => 'publish',
				'post_title'  => 'Sample Agency Signature',
			)
		);

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_ses_config', SES_CPT::get_default_config() );
		}
	}

	update_option( 'ses_starter_installed', 1 );
}
register_activation_hook( __FILE__, 'ses_activate' );
