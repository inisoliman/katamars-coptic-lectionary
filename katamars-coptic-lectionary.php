<?php
/**
 * Plugin Name: Katamars Coptic Lectionary
 * Plugin URI: https://github.com/yourusername/katamars-coptic-lectionary
 * Description: A WordPress plugin to display daily Coptic Orthodox readings based on the Coptic calendar.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: katamars-coptic-lectionary
 * Domain Path: /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Currently plugin version.
 */
if ( ! defined( 'KATAMARS_VERSION' ) ) {
    define( 'KATAMARS_VERSION', '1.0.0' );
}
if ( ! defined( 'KATAMARS_PLUGIN_DIR' ) ) {
    define( 'KATAMARS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'KATAMARS_PLUGIN_URL' ) ) {
    define( 'KATAMARS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * The code that runs during plugin activation.
 */
function activate_katamars() {
    require_once KATAMARS_PLUGIN_DIR . 'includes/class-katamars-activator.php';
    Katamars_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_katamars() {
    require_once KATAMARS_PLUGIN_DIR . 'includes/class-katamars-deactivator.php';
    Katamars_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_katamars' );
register_deactivation_hook( __FILE__, 'deactivate_katamars' );

/**
 * The core plugin class.
 */
require KATAMARS_PLUGIN_DIR . 'includes/class-katamars.php';

/**
 * Begins execution of the plugin.
 */
function run_katamars() {
    $plugin = new Katamars();
    $plugin->run();
}
run_katamars();
