<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPLL_Admin {

    private static $instance = null;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_init', [ $this, 'handle_actions' ] );
        add_action( 'admin_init', [ $this, 'handle_history_export' ] );
    }

    public function register_menu() {
        add_menu_page(
            __( 'Vegestic - Users Login Limit', 'vegestic-users-login-limit' ),
            __( 'Vegestic - Users Login Limit', 'vegestic-users-login-limit' ),
            'manage_options',
            'vegestic-users-login-limit',
            [ $this, 'render_dashboard_page' ],
            'dashicons-shield',
            80
        );

        add_submenu_page(
            'vegestic-users-login-limit',
            __( 'Dashboard', 'vegestic-users-login-limit' ),
            __( 'Dashboard', 'vegestic-users-login-limit' ),
            'manage_options',
            'vegestic-users-login-limit',
            [ $this, 'render_dashboard_page' ]
        );

        add_submenu_page(
            'vegestic-users-login-limit',
            __( 'Block Users', 'vegestic-users-login-limit' ),
            __( 'Block Users', 'vegestic-users-login-limit' ),
            'manage_options',
            'vegestic-users-login-limit-block-users',
            [ $this, 'render_block_users_page' ]
        );

        add_submenu_page(
            'vegestic-users-login-limit',
            __( 'Login Message', 'vegestic-users-login-limit' ),
            __( 'Login Message', 'vegestic-users-login-limit' ),
            'manage_options',
            'vegestic-users-login-limit-login-message',
            [ $this, 'render_login_message_page' ]
        );

        add_submenu_page(
            'vegestic-users-login-limit',
            __( 'User Details', 'vegestic-users-login-limit' ),
            __( 'User Details', 'vegestic-users-login-limit' ),
            'manage_options',
            'vegestic-users-login-limit-user-details',
            [ $this, 'render_session_details_page' ]
        );
    }

    public function handle_actions() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( empty( $_POST['wpll_action'] ) ) {
            return;
        }

        check_admin_referer( 'wpll_nonce_action' );

        $action   = sanitize_text_field( wp_unslash( $_POST['wpll_action'] ) );
        $page     = isset( $_POST['wpll_page'] ) ? sanitize_text_field( wp_unslash( $_POST['wpll_page'] ) ) : 'vegestic-users-login-limit';
        $redirect = 'admin.php?page=' . $page;

        switch ( $action ) {

            case 'save_settings':
                $settings            = WPLL_Database::get_settings();
                $settings['enabled'] = isset( $_POST['enabled'] ) ? 1 : 0;
                WPLL_Database::save_settings( $settings );
                break;

            case 'save_login_message':
                $settings  = WPLL_Database::get_settings();
                $message   = isset( $_POST['login_limit_message'] )
                    ? sanitize_textarea_field( wp_unslash( $_POST['login_limit_message'] ) )
                    : '';
                if ( $message === '' ) {
                    $message = WPLL_Database::get_default_settings()['login_limit_message'];
                }
                $settings['login_limit_message'] = $message;
                WPLL_Database::save_settings( $settings );
                break;

            case 'add_user':
                $user_id = absint( $_POST['user_id'] ?? 0 );
                $limit   = absint( $_POST['session_limit'] ?? 1 );
                $enabled = isset( $_POST['user_enabled'] ) ? 1 : 0;

                if ( $user_id > 0 ) {
                    $result = WPLL_Database::add_user( $user_id, $limit, $enabled );
                    if ( is_wp_error( $result ) ) {
                        wp_safe_redirect( admin_url( $redirect . '&error=' . rawurlencode( $result->get_error_message() ) ) );
                        exit;
                    }
                }
                break;

            case 'remove_user':
                $user_id = absint( $_POST['user_id'] ?? 0 );
                WPLL_Database::remove_user( $user_id );
                break;

            case 'update_user':
                $user_id = absint( $_POST['user_id'] ?? 0 );
                $limit   = absint( $_POST['session_limit'] ?? 1 );
                $enabled = isset( $_POST['user_enabled'] ) ? 1 : 0;
                WPLL_Database::update_user_limit( $user_id, $limit );
                WPLL_Database::set_user_status( $user_id, $enabled );
                break;

            case 'logout_all':
                $user_id = absint( $_POST['user_id'] ?? 0 );
                WPLL_Database::destroy_all_sessions( $user_id );
                break;
        }

        wp_safe_redirect( admin_url( $redirect . '&updated=1' ) );
        exit;
    }

    public function handle_history_export() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( empty( $_GET['wpll_export_history'] ) ) {
            return;
        }

        $user_id = absint( $_GET['user_id'] ?? 0 );
        if ( $user_id <= 0 ) {
            return;
        }

        check_admin_referer( 'wpll_export_history_' . $user_id );

        $user = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            wp_die( esc_html__( 'Invalid user selected for CSV export.', 'vegestic-users-login-limit' ) );
        }

        $meta        = WPLL_Database::get_login_meta( $user_id );
        $all_history = isset( $meta['history'] ) && is_array( $meta['history'] ) ? $meta['history'] : [];

        $safe_name = sanitize_title( $user->user_login ?: ( 'user-' . $user_id ) );
        $filename  = 'vegestic-users-login-limit-history-' . $safe_name . '-' . gmdate( 'Y-m-d' ) . '.csv';

        nocache_headers();
        if ( ! headers_sent() ) {
            header( 'Content-Type: text/csv; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
            header( 'Pragma: no-cache' );
            header( 'Expires: 0' );
        }

        if ( function_exists( 'ob_get_length' ) && ob_get_length() ) {
            // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
            @ob_end_clean();
        }

        $output = fopen( 'php://output', 'w' );
        if ( ! $output ) {
            wp_die( esc_html__( 'Unable to generate CSV export.', 'vegestic-users-login-limit' ) );
        }

        fputcsv( $output, [ 'Time', 'Status', 'IP', 'Location', 'User Agent', 'Details' ] );

        foreach ( $all_history as $entry ) {
            $status = ( ( $entry['status'] ?? '' ) === 'blocked' ) ? 'Blocked' : 'Success';

            $details = ( $status === 'Blocked' )
                ? 'Limit ' . absint( $entry['limit'] ?? 0 ) . ' reached with ' . absint( $entry['active_sessions'] ?? 0 ) . ' active session(s).'
                : 'Session recorded successfully.';

            fputcsv( $output, [
                ! empty( $entry['time'] ) ? $entry['time'] : '—',
                $status,
                ! empty( $entry['ip'] ) ? $entry['ip'] : '—',
                ! empty( $entry['location'] ) ? $entry['location'] : '—',
                ! empty( $entry['user_agent'] ) ? $entry['user_agent'] : '—',
                $details,
            ] );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing a php://output stream used to deliver a CSV download to the browser, not a local filesystem handle; WP_Filesystem does not support output streams.
        fclose( $output );
        exit;
    }

    public function render_dashboard_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings       = WPLL_Database::get_settings();
        $managed_users  = WPLL_Database::get_users();
        $user_count     = count( $managed_users );
        $total_sessions = 0;

        foreach ( $managed_users as $user_id => $config ) {
            $total_sessions += WPLL_Database::get_active_sessions( $user_id );
        }

        include WPLL_PLUGIN_DIR . 'templates/admin-dashboard.php';
    }

    public function render_block_users_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings      = WPLL_Database::get_settings();
        $managed_users = WPLL_Database::get_users();
        $all_users     = get_users( [
            'orderby' => 'display_name',
            'order'   => 'ASC',
            'number'  => 500,
        ] );

        include WPLL_PLUGIN_DIR . 'templates/admin-block-users.php';
    }

    public function render_login_message_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings = WPLL_Database::get_settings();
        include WPLL_PLUGIN_DIR . 'templates/admin-login-message.php';
    }

    public function render_session_details_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selector for which protected user's details to display; nothing is created, updated, or deleted based on this value.
        $user_id         = absint( $_GET['user_id'] ?? 0 );
        $user            = $user_id ? get_user_by( 'id', $user_id ) : false;
        $config          = $user_id ? WPLL_Database::get_user( $user_id ) : false;
        $managed_users   = WPLL_Database::get_users();
        $protected_users = [];

        foreach ( $managed_users as $managed_user_id => $managed_config ) {
            $managed_user = get_user_by( 'id', $managed_user_id );
            if ( $managed_user ) {
                $protected_users[ $managed_user_id ] = $managed_user;
            }
        }

        $selected_user_valid = ( $user_id > 0 && $user && $config );
        $login_meta          = $selected_user_valid ? WPLL_Database::get_login_meta( $user_id ) : [];
        $sessions            = $selected_user_valid ? WPLL_Database::get_session_details( $user_id ) : [];
        $active_sessions     = $selected_user_valid ? WPLL_Database::get_active_sessions( $user_id ) : 0;
        $stats               = $selected_user_valid ? WPLL_Database::get_user_login_stats( $user_id ) : [];

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination index for the login-history table; nothing is created, updated, or deleted based on this value.
        $history_page        = max( 1, absint( $_GET['history_page'] ?? 1 ) );
        $history_per_page    = 10;
        $history_rows        = [];
        $history_total       = 0;
        $history_total_pages = 1;
        $history_base_url    = admin_url( 'admin.php?page=vegestic-users-login-limit-user-details&user_id=' . $user_id );
        $history_export_url  = '';

        if ( $selected_user_valid ) {
            $meta        = WPLL_Database::get_login_meta( $user_id );
            $all_history = isset( $meta['history'] ) && is_array( $meta['history'] ) ? $meta['history'] : [];

            $history_total       = count( $all_history );
            $history_total_pages = max( 1, (int) ceil( $history_total / $history_per_page ) );
            $history_page        = min( $history_page, $history_total_pages );

            $offset       = ( $history_page - 1 ) * $history_per_page;
            $history_rows = array_slice( $all_history, $offset, $history_per_page );

            $history_export_url = wp_nonce_url(
                add_query_arg( 'wpll_export_history', 1, $history_base_url ),
                'wpll_export_history_' . $user_id
            );
        }

        include WPLL_PLUGIN_DIR . 'templates/admin-session-details.php';
    }
}
