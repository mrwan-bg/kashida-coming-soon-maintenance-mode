<?php
/**
 * Plugin Name:       Kashida Coming Soon & Maintenance Mode
 * Description:       Coming Soon and Maintenance Mode pages with secure private client preview links.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Kashida Media Services
 * Author URI:        https://kashida.ly
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kashida-coming-soon-maintenance-mode
 * Domain Path:       /languages
 *
 * @package Kashida_Coming_Soon_Maintenance_Mode
 */

defined( 'ABSPATH' ) || exit;

define( 'KCSMM_VERSION', '1.2.0' );
define( 'KCSMM_FILE', __FILE__ );
define( 'KCSMM_PATH', plugin_dir_path( __FILE__ ) );
define( 'KCSMM_URL', plugin_dir_url( __FILE__ ) );

require_once KCSMM_PATH . 'includes/class-kcsmm-settings.php';
require_once KCSMM_PATH . 'includes/class-kcsmm-access.php';
require_once KCSMM_PATH . 'includes/class-kcsmm-icons.php';
require_once KCSMM_PATH . 'includes/class-kcsmm-renderer.php';
require_once KCSMM_PATH . 'includes/class-kcsmm-request.php';
require_once KCSMM_PATH . 'includes/class-kcsmm-admin.php';

final class Kcsmm_Plugin {

	public static function init() {
		add_action( 'update_option_' . Kcsmm_Settings::OPTION, array( 'Kcsmm_Settings', 'reset_cache' ) );
		add_action( 'add_option_' . Kcsmm_Settings::OPTION, array( 'Kcsmm_Settings', 'reset_cache' ) );
		Kcsmm_Request::init();
		Kcsmm_Admin::init();
	}

	public static function activate( $network_wide = false ) {
		if ( false === get_option( Kcsmm_Settings::OPTION, false ) ) {
			add_option( Kcsmm_Settings::OPTION, Kcsmm_Settings::defaults() );
		}
		Kcsmm_Access::get_link();
		if ( ! $network_wide ) {
			set_transient( 'kcsmm_activation_redirect', get_current_user_id(), 60 );
		}
	}

	public static function deactivate() {
		$s = get_option( Kcsmm_Settings::OPTION );
		if ( is_array( $s ) ) {
			$s['enabled'] = 0;
			update_option( Kcsmm_Settings::OPTION, $s );
		}
		Kcsmm_Access::revoke_sessions();
		delete_transient( 'kcsmm_activation_redirect' );
	}
}

register_activation_hook( __FILE__, array( 'Kcsmm_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Kcsmm_Plugin', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'Kcsmm_Plugin', 'init' ) );
