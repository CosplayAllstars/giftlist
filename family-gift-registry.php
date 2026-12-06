<?php
/**
 * Plugin Name: Family Gift Registry
 * Description: A private, front-end family gift list with owner-controlled entries and private gift reservations.
 * Version: 0.1.3
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: K2Joom
 * Text Domain: family-gift-registry
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package FamilyGiftRegistry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 */
define( 'FGR_VERSION', '0.1.3' );

/**
 * Database version.
 *
 * This remains unchanged because version 0.1.3 does not require
 * any changes to the existing database structure.
 */
define( 'FGR_DB_VERSION', '1.0' );

/**
 * Plugin file and directory paths.
 */
define( 'FGR_FILE', __FILE__ );
define( 'FGR_PATH', plugin_dir_path( __FILE__ ) );
define( 'FGR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load the plugin classes.
 */
require_once FGR_PATH . 'includes/class-fgr-plugin.php';
require_once FGR_PATH . 'includes/class-fgr-importer.php';

/**
 * Register activation and deactivation hooks.
 */
register_activation_hook( __FILE__, array( 'FGR_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'FGR_Plugin', 'deactivate' ) );

/**
 * Initialise the plugin.
 */
FGR_Plugin::instance();