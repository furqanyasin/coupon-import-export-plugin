<?php
/**
 * Plugin Name: Coupon Import/Export
 * Plugin URI: https://couponscodedeal.com/
 * Description: Import and export coupons via CSV with support for multiple date formats, column aliases, and store management.
 * Version: 1.0.0
 * Author: Furqan
 * Author URI: https://couponscodedeal.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: coupon-import-export
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CIE_VERSION', '1.0.0');
define('CIE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CIE_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include the main class
require_once CIE_PLUGIN_DIR . 'includes/class-coupon-importer-exporter.php';

// Initialize the plugin
function cie_init()
{
    $importer_exporter = new Coupon_Importer_Exporter();
    $importer_exporter->init();
}
add_action('plugins_loaded', 'cie_init');

// Activation hook
register_activation_hook(__FILE__, 'cie_activate');
function cie_activate()
{
    // Activation tasks if needed
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'cie_deactivate');
function cie_deactivate()
{
    // Cleanup tasks if needed
}
