<?php
/**
 * Plugin Name: DeadLink Doctor
 * Description: Scans posts for broken outbound links and heals them with Wayback Machine snapshots.
 * Version: 1.0.0
 * Author: Vidhen Patel
 * Author URI: https://github.com/vidhenpatel
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DLD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DLD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once DLD_PLUGIN_DIR . 'includes/scanner.php';
require_once DLD_PLUGIN_DIR . 'includes/wayback-api.php';
require_once DLD_PLUGIN_DIR . 'includes/admin-columns.php';

function dld_enqueue_admin_assets( $hook ) {
    if ( 'edit.php' !== $hook ) {
        return;
    }

    wp_enqueue_script(
        'dld-admin-js',
        DLD_PLUGIN_URL . 'assets/admin.js',
        array(),
        '1.0.0',
        true
    );

    wp_localize_script( 'dld-admin-js', 'dldData', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'dld_heal_nonce' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'dld_enqueue_admin_assets' );