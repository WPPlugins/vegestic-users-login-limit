<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only flags set by our own nonce-verified POST handler (see handle_actions()) purely to decide which admin notice to show; nothing is processed here.
$wpll_show_updated = isset( $_GET['updated'] );
$wpll_error_msg    = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended
?>
<div class="wrap wpll-wrap">
    <h1>Vegestic - Users Login Limit</h1>

    <?php if ( $wpll_show_updated ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Settings updated successfully.', 'vegestic-users-login-limit' ); ?></strong></p></div>
    <?php endif; ?>

    <?php if ( ! empty( $wpll_error_msg ) ) : ?>
        <div class="notice notice-error is-dismissible"><p><strong><?php echo esc_html( $wpll_error_msg ); ?></strong></p></div>
    <?php endif; ?>

    <div class="wpll-grid">
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'Managed Users', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi"><?php echo esc_html( number_format_i18n( $user_count ) ); ?></p>
            <p><?php esc_html_e( 'Total users added to the session limit list.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'Active Sessions', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi"><?php echo esc_html( number_format_i18n( $total_sessions ) ); ?></p>
            <p><?php esc_html_e( 'Currently active sessions across managed accounts.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'Plugin Status', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi"><?php echo esc_html( ! empty( $settings['enabled'] ) ? __( 'Active', 'vegestic-users-login-limit' ) : __( 'Paused', 'vegestic-users-login-limit' ) ); ?></p>
            <p><?php esc_html_e( 'Toggle session limiting on or off globally.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'IP Tracking', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi"><?php esc_html_e( 'Enabled', 'vegestic-users-login-limit' ); ?></p>
            <p><?php esc_html_e( 'Login IP address and geolocation are recorded automatically.', 'vegestic-users-login-limit' ); ?></p>
        </div>
    </div>

    <div class="wpll-card">
        <h2><?php esc_html_e( 'Global Settings', 'vegestic-users-login-limit' ); ?></h2>
        <form method="post">
            <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
            <input type="hidden" name="wpll_action" value="save_settings">
            <input type="hidden" name="wpll_page" value="vegestic-users-login-limit">
            <label class="wpll-switch" style="margin-bottom:12px; display:inline-flex;">
                <input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>>
                <span class="wpll-switch__track"><span class="wpll-switch__thumb"></span></span>
                <span class="wpll-switch__label"><?php esc_html_e( 'Enable session limiting globally', 'vegestic-users-login-limit' ); ?></span>
            </label>
            <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'vegestic-users-login-limit' ); ?></button></p>
        </form>
    </div>

    <div class="wpll-card">
        <h2><?php esc_html_e( 'Quick Actions', 'vegestic-users-login-limit' ); ?></h2>
        <p>
            <a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=vegestic-users-login-limit-block-users' ) ); ?>"><?php esc_html_e( 'Manage Protected Users', 'vegestic-users-login-limit' ); ?></a>
            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=vegestic-users-login-limit-user-details' ) ); ?>"><?php esc_html_e( 'View User Details', 'vegestic-users-login-limit' ); ?></a>
            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=vegestic-users-login-limit-login-message' ) ); ?>"><?php esc_html_e( 'Edit Login Message', 'vegestic-users-login-limit' ); ?></a>
        </p>
    </div>

    <div class="wpll-card" style="border-top: 3px solid var(--wpll-primary, #0a3d3f);">
        <h2><?php esc_html_e( 'Enjoying the Plugin?', 'vegestic-users-login-limit' ); ?></h2>
        <p><?php esc_html_e( 'If Vegestic - Users Login Limit helps protect your site, please take a moment to leave a review on WordPress.org. It helps others discover the plugin and keeps development going.', 'vegestic-users-login-limit' ); ?></p>
        <p>
            <a class="button button-secondary" href="https://wordpress.org/support/plugin/vegestic-users-login-limit/reviews/#new-post" target="_blank" rel="noopener noreferrer">⭐ <?php esc_html_e( 'Rate on WordPress.org', 'vegestic-users-login-limit' ); ?></a>
        </p>
    </div>
</div>
