<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPLL_Auth {

    private static $instance = null;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'authenticate', [ $this, 'check_login_limit' ], 100, 3 );
        add_action( 'wp_login', [ $this, 'track_login' ], 10, 2 );
    }

    public function check_login_limit( $user, $username, $password ) {
        if ( is_wp_error( $user ) || ! ( $user instanceof WP_User ) ) {
            return $user;
        }

        $settings = WPLL_Database::get_settings();

        if ( empty( $settings['enabled'] ) ) {
            return $user;
        }

        if ( empty( $settings['users'] ) || ! isset( $settings['users'][ $user->ID ] ) ) {
            return $user;
        }

        $user_config = $settings['users'][ $user->ID ];

        if ( empty( $user_config['enabled'] ) ) {
            return $user;
        }

        $limit = isset( $user_config['limit'] ) ? absint( $user_config['limit'] ) : 0;

        if ( $limit < 1 ) {
            return $user;
        }

        $active_sessions = WPLL_Database::get_active_sessions( $user->ID );

        if ( $active_sessions >= $limit ) {
            $ip         = WPLL_Database::get_ip_address();
            $location   = WPLL_Database::resolve_location_for_ip( $ip );
            $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] )
                ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
                : '';

            WPLL_Database::record_blocked_login( $user->ID, $ip, $location, $user_agent, $limit, $active_sessions );

            return new WP_Error(
                'wpll_limit_reached',
                WPLL_Database::get_login_limit_message( $limit )
            );
        }

        return $user;
    }

    public function track_login( $user_login, $user ) {
        if ( ! ( $user instanceof WP_User ) ) {
            return;
        }

        $settings = WPLL_Database::get_settings();

        if ( empty( $settings['enabled'] ) ) {
            return;
        }

        if ( empty( $settings['users'] ) || ! isset( $settings['users'][ $user->ID ] ) ) {
            return;
        }

        $user_config = $settings['users'][ $user->ID ];

        if ( empty( $user_config['enabled'] ) ) {
            return;
        }

        $ip           = WPLL_Database::get_ip_address();
        $location     = WPLL_Database::resolve_location_for_ip( $ip );
        $user_agent   = isset( $_SERVER['HTTP_USER_AGENT'] )
            ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
            : '';
        $session_token = function_exists( 'wp_get_session_token' ) ? (string) wp_get_session_token() : '';

        WPLL_Database::record_login( $user->ID, $ip, $location, $user_agent, $session_token );
    }
}
