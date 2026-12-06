<?php
/**
 * Plugin Name:       TasikHost Modal Popups
 * Plugin URI:        https://tasikhost.co.id
 * Description:       Plugin popup banner dan konten HTML/Text Editor yang fleksibel dengan pengaturan pemicu waktu (durasi) atau scroll halaman, dukungan upload media (JPG, PNG, JPEG, GIF, WEBP), link target tab baru, serta aturan frekuensi kemunculan.
 * Version:           1.2.0
 * Author:            TasikHost Team
 * Author URI:        https://profiles.wordpress.org/tasikhost/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tasikhost-modal-popups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MPTH_VERSION', '1.2.0' );
define( 'MPTH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MPTH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MPTH_OPTION_KEY', 'mpth_popup_settings' );

require_once MPTH_PLUGIN_DIR . 'includes/class-admin-settings.php';
require_once MPTH_PLUGIN_DIR . 'includes/class-frontend-popup.php';

/**
 * Set default options on plugin activation.
 */
function mpth_activate_plugin() {
	if ( false === get_option( MPTH_OPTION_KEY ) ) {
		update_option( MPTH_OPTION_KEY, mpth_get_default_settings() );
	}
}
register_activation_hook( __FILE__, 'mpth_activate_plugin' );

/**
 * Default plugin settings.
 *
 * @return array
 */
function mpth_get_default_settings() {
	return array(
		'enabled'             => 0,
		'trigger_type'        => 'delay', // 'delay' | 'scroll'
		'trigger_delay'       => 3,       // seconds
		'trigger_scroll'      => 30,      // percentage 1-100
		'content_type'           => 'banner', // 'banner' | 'editor' | 'donation'
		'banner_image_url'       => '',
		'banner_image_id'        => 0,
		'banner_link_url'        => '',
		'banner_link_target'     => '_blank', // '_blank' | '_self'
		'banner_max_width'       => 650,
		'editor_content'         => '',
		'editor_max_width'       => 600,
		'editor_bg_color'        => '#ffffff',
		'donation_title'         => 'Dukung TasikHost Untuk Terus Aktif',
		'donation_subtitle'      => 'Setiap donasi kamu membantu menjaga server tetap aktif dan terus memberikan info menarik dan bermanfaat',
		'donation_qris_url'      => '',
		'donation_qris_id'       => 0,
		'donation_download_text' => 'Download Kode QRIS',
		'donation_payment_note'  => 'Mendukung pembayaran melalui GoPay, OVO, DANA, ShopeePay, LinkAja, dan seluruh Mobile Banking.',
		'donation_thanks_note'   => 'Terima kasih atas dukungan Anda',
		'donation_accent_color'  => '#2563eb',
		'donation_max_width'     => 460,
		'frequency'           => 'daily', // 'always' | 'session' | 'daily' | 'weekly'
		'page_target'         => 'all',   // 'all' | 'home'
		'close_on_overlay'       => 1,
		'close_on_esc'           => 1,
		'close_delay'            => 0,
		'border_radius'          => 12,
		'freq_version'        => 1,
	);
}

/**
 * Get merged plugin settings.
 *
 * @return array
 */
function mpth_get_settings() {
	$saved    = get_option( MPTH_OPTION_KEY, array() );
	$defaults = mpth_get_default_settings();
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, $defaults );
}

/**
 * Initialize plugin classes.
 */
function mpth_init_plugin() {
	if ( is_admin() ) {
		new MPTH_Admin_Settings();
	}
	new MPTH_Frontend_Popup();
}
add_action( 'plugins_loaded', 'mpth_init_plugin' );
