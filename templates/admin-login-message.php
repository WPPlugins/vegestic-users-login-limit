<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap wpll-wrap">
    <div class="wpll-page-head">
        <div>
            <h1><?php esc_html_e( 'Login Message', 'vegestic-users-login-limit' ); ?></h1>
            <p class="description"><?php esc_html_e( 'Edit the message shown to users when their account reaches its session limit.', 'vegestic-users-login-limit' ); ?></p>
        </div>
    </div>

    <?php
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag set by our own nonce-verified POST handler (see handle_actions()) purely to decide whether to show the success notice; nothing is processed here.
    if ( ! empty( $_GET['updated'] ) ) :
    ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Login message updated successfully.', 'vegestic-users-login-limit' ); ?></strong></p></div>
    <?php endif; ?>

    <div class="wpll-card">
        <div class="wpll-card__head">
            <div>
                <h2><?php esc_html_e( 'Custom Login Attempt Message', 'vegestic-users-login-limit' ); ?></h2>
                <span class="wpll-card__sub"><?php esc_html_e( 'This message is shown on the login page when a user reaches their allowed session limit.', 'vegestic-users-login-limit' ); ?></span>
            </div>
        </div>

        <form method="post">
            <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
            <input type="hidden" name="wpll_action" value="save_login_message">
            <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-login-message">

            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Message Text', 'vegestic-users-login-limit' ); ?></th>
                    <td>
                        <?php /* translators: %d: Maximum number of concurrent login sessions allowed for the account. */ ?>
                        <textarea name="login_limit_message" rows="5" class="large-text" placeholder="<?php esc_attr_e( 'Only %d session(s) are allowed for this account. Please log out from another device and try again.', 'vegestic-users-login-limit' ); ?>"><?php echo esc_textarea( $settings['login_limit_message'] ); ?></textarea>
                        <?php /* translators: %d: Literal placeholder token the admin should type into the message to insert the session limit number. */ ?>
                        <p class="description"><?php esc_html_e( 'Use %d where you want the session limit number to appear.', 'vegestic-users-login-limit' ); ?></p>
                    </td>
                </tr>
            </table>

            <p>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Message', 'vegestic-users-login-limit' ); ?></button>
            </p>
        </form>
    </div>
</div>
