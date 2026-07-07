<?php
/**
 * Plugin Name: Vegestic - Users Login Limit
 * Plugin URI: https://wordpress.org/plugins/vegestic-users-login-limit/
 * Description: Control concurrent login sessions per user. Set per-account session limits, monitor login history, track IP addresses and locations, and force-logout devices — all from your WordPress dashboard.
 * Version: 1.0.0
 * Author: Vegestic Solutions (Aqif Aziz)
 * Author URI: https://profiles.wordpress.org/vegesticsolutions/
 * Text Domain: vegestic-users-login-limit
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WPLL_VERSION',    '1.0.1' );
define( 'WPLL_PLUGIN_FILE', __FILE__ );
define( 'WPLL_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'WPLL_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );

require_once WPLL_PLUGIN_DIR . 'includes/class-wpll-database.php';
require_once WPLL_PLUGIN_DIR . 'includes/class-wpll-auth.php';
require_once WPLL_PLUGIN_DIR . 'includes/class-wpll-admin.php';

register_activation_hook( __FILE__, function () {
    WPLL_Database::activate();
} );

register_deactivation_hook( __FILE__, function () {
    flush_rewrite_rules();
} );

add_action( 'plugins_loaded', function () {
    WPLL_Admin::instance();
    WPLL_Auth::instance();
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
    $allowed_hooks = [
        'toplevel_page_vegestic-users-login-limit',
        'vegestic-users-login-limit_page_vegestic-users-login-limit-block-users',
        'vegestic-users-login-limit_page_vegestic-users-login-limit-login-message',
        'vegestic-users-login-limit_page_vegestic-users-login-limit-user-details',
        'vegestic-users-login-limit_page_vegestic-users-login-limit-about',
    ];

    if ( ! in_array( $hook, $allowed_hooks, true ) ) {
        return;
    }

    $css_path = WPLL_PLUGIN_DIR . 'assets/admin.css';
    $js_path  = WPLL_PLUGIN_DIR . 'assets/admin.js';

    wp_enqueue_style(
        'wpll-admin',
        WPLL_PLUGIN_URL . 'assets/admin.css',
        [],
        file_exists( $css_path ) ? (string) filemtime( $css_path ) : WPLL_VERSION
    );

    wp_enqueue_script(
        'wpll-admin',
        WPLL_PLUGIN_URL . 'assets/admin.js',
        [ 'jquery' ],
        file_exists( $js_path ) ? (string) filemtime( $js_path ) : WPLL_VERSION,
        true
    );
} );

if ( ! function_exists( 'wpll_get_settings' ) ) {
    function wpll_get_settings() {
        return wp_parse_args( get_option( 'wpll_settings', [] ), WPLL_Database::get_default_settings() );
    }
}

if ( ! function_exists( 'wpll_update_settings' ) ) {
    function wpll_update_settings( $settings ) {
        update_option( 'wpll_settings', $settings );
    }
}

/* -----------------------------------------------------------------------
 * Privacy: Data Exporter
 * --------------------------------------------------------------------- */
add_filter( 'wp_privacy_personal_data_exporters', function ( $exporters ) {
    $exporters['wpll'] = [
        'exporter_friendly_name' => __( 'Vegestic - Users Login Limit Data', 'vegestic-users-login-limit' ),
        'callback'               => 'wpll_privacy_exporter',
    ];
    return $exporters;
} );

function wpll_privacy_exporter( $email, $page = 1 ) {
    $user = get_user_by( 'email', $email );
    $data = [];

    if ( $user ) {
        $meta   = get_user_meta( $user->ID, 'wpll_login_meta', true );
        $data[] = [
            'group_id'    => 'wpll',
            'group_label' => 'Vegestic - Users Login Limit',
            'item_id'     => 'wpll-' . $user->ID,
            'data'        => [ [ 'name' => 'Login Data', 'value' => wp_json_encode( $meta ) ] ],
        ];
    }

    return [ 'data' => $data, 'done' => true ];
}

/* -----------------------------------------------------------------------
 * Privacy: Data Eraser
 * --------------------------------------------------------------------- */
add_filter( 'wp_privacy_personal_data_erasers', function ( $erasers ) {
    $erasers['wpll'] = [
        'eraser_friendly_name' => __( 'Vegestic - Users Login Limit Data', 'vegestic-users-login-limit' ),
        'callback'             => 'wpll_privacy_eraser',
    ];
    return $erasers;
} );

function wpll_privacy_eraser( $email, $page = 1 ) {
    $user    = get_user_by( 'email', $email );
    $removed = false;

    if ( $user ) {
        delete_user_meta( $user->ID, 'wpll_login_meta' );
        $removed = true;
    }

    return [ 'items_removed' => $removed, 'items_retained' => false, 'messages' => [], 'done' => true ];
}
