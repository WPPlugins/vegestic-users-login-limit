<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This file is a template partial always include()'d from inside WPLL_Admin::render_block_users_page(); its local/loop variables live in that method's scope (PHP include() shares the calling function's variable table), not the global namespace, so plugin-prefixing is not applicable here.

$managed_count = count( $managed_users );

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only flags set by our own nonce-verified POST handler (see handle_actions()) purely to decide which admin notice to show; nothing is processed here.
$wpll_show_updated = isset( $_GET['updated'] );
$wpll_error_msg    = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended
?>
<div class="wrap wpll-wrap">
    <div class="wpll-page-head">
        <div>
            <h1><?php esc_html_e( 'Protected Users', 'vegestic-users-login-limit' ); ?></h1>
            <p class="description"><?php esc_html_e( 'Add users, set per-account login limits, and open a dedicated details page for each protected account.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-page-head__meta" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=vegestic-users-login-limit-user-details' ) ); ?>"><?php esc_html_e( 'Open User Details', 'vegestic-users-login-limit' ); ?></a>
        </div>
    </div>

    <?php if ( $wpll_show_updated ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Settings updated successfully.', 'vegestic-users-login-limit' ); ?></strong></p></div>
    <?php endif; ?>

    <?php if ( ! empty( $wpll_error_msg ) ) : ?>
        <div class="notice notice-error is-dismissible"><p><strong><?php echo esc_html( $wpll_error_msg ); ?></strong></p></div>
    <?php endif; ?>

    <div class="wpll-admin-notice wpll-admin-notice--danger">
        <strong>⚠️ <?php esc_html_e( 'Important:', 'vegestic-users-login-limit' ); ?></strong> <?php esc_html_e( 'Do not apply limits to your own admin account — it may prevent you from logging in.', 'vegestic-users-login-limit' ); ?>
    </div>

    <div class="wpll-grid wpll-grid--summary">
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'Protected Accounts', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi"><?php echo esc_html( number_format_i18n( $managed_count ) ); ?></p>
            <p><?php esc_html_e( 'Users currently monitored by the limit system.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'Active Sessions', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi">
                <?php
                $total_sessions = 0;
                foreach ( $managed_users as $uid => $cfg ) {
                    $total_sessions += WPLL_Database::get_active_sessions( $uid );
                }
                echo esc_html( number_format_i18n( $total_sessions ) );
                ?>
            </p>
            <p><?php esc_html_e( 'All currently active logins across protected users.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-card wpll-card--summary">
            <h2><?php esc_html_e( 'Plugin Status', 'vegestic-users-login-limit' ); ?></h2>
            <p class="wpll-kpi"><?php echo esc_html( ! empty( $settings['enabled'] ) ? __( 'Active', 'vegestic-users-login-limit' ) : __( 'Paused', 'vegestic-users-login-limit' ) ); ?></p>
            <p><?php esc_html_e( 'Global session limiting toggle.', 'vegestic-users-login-limit' ); ?></p>
        </div>
    </div>

    <div class="wpll-card">
        <div class="wpll-card__head">
            <h2><?php esc_html_e( 'Add Protected User', 'vegestic-users-login-limit' ); ?></h2>
            <span class="wpll-card__sub"><?php esc_html_e( 'Choose a user, set a session limit, and optionally disable it right away.', 'vegestic-users-login-limit' ); ?></span>
        </div>
        <form method="post" class="wpll-form-grid">
            <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
            <input type="hidden" name="wpll_action" value="add_user">
            <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-block-users">
            <div class="wpll-form-field">
                <label for="wpll-user-id"><strong><?php esc_html_e( 'Select user', 'vegestic-users-login-limit' ); ?></strong></label>
                <select id="wpll-user-id" name="user_id" required>
                    <option value=""><?php esc_html_e( 'Select User', 'vegestic-users-login-limit' ); ?></option>
                    <?php foreach ( $all_users as $u ) : ?>
                        <?php if ( isset( $managed_users[ $u->ID ] ) ) { continue; } ?>
                        <option value="<?php echo esc_attr( $u->ID ); ?>"><?php echo esc_html( $u->display_name . ' (' . $u->user_login . ')' ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="wpll-form-field">
                <label for="wpll-session-limit"><strong><?php esc_html_e( 'Session limit', 'vegestic-users-login-limit' ); ?></strong></label>
                <input id="wpll-session-limit" type="number" min="1" name="session_limit" value="1" required class="wpll-small-input">
            </div>
            <div class="wpll-form-field wpll-form-field--inline">
                <label class="wpll-switch">
                    <input type="checkbox" name="user_enabled" value="1" checked>
                    <span class="wpll-switch__track"><span class="wpll-switch__thumb"></span></span>
                    <span class="wpll-switch__label"><?php esc_html_e( 'Enabled', 'vegestic-users-login-limit' ); ?></span>
                </label>
            </div>
            <div class="wpll-form-field wpll-form-field--actions">
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Add User', 'vegestic-users-login-limit' ); ?></button>
            </div>
        </form>
    </div>

    <div class="wpll-card">
        <div class="wpll-card__head">
            <h2><?php esc_html_e( 'Managed Users', 'vegestic-users-login-limit' ); ?></h2>
            <span class="wpll-card__sub"><?php echo esc_html( number_format_i18n( $managed_count ) . ' ' . __( 'protected account(s)', 'vegestic-users-login-limit' ) ); ?></span>
        </div>
        <?php if ( empty( $managed_users ) ) : ?>
            <p><?php esc_html_e( 'No users added yet. Add a user above to get started.', 'vegestic-users-login-limit' ); ?></p>
        <?php else : ?>
            <div class="wpll-table-wrap">
                <table class="widefat striped fixed wpll-users-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'User', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'vegestic-users-login-limit' ); ?></th>
                            <th style="width:80px;"><?php esc_html_e( 'Limit', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Active Sessions', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Last Login', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'vegestic-users-login-limit' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $managed_users as $user_id => $config ) : ?>
                            <?php
                            $row_user        = get_user_by( 'id', $user_id );
                            if ( ! $row_user ) { continue; }
                            $active_sessions = WPLL_Database::get_active_sessions( $user_id );
                            $login_meta      = WPLL_Database::get_login_meta( $user_id );
                            $detail_url      = admin_url( 'admin.php?page=vegestic-users-login-limit-user-details&user_id=' . absint( $user_id ) );
                            $form_id         = 'wpll-update-form-' . absint( $user_id );
                            $logout_form_id  = 'wpll-logout-form-' . absint( $user_id );
                            $remove_form_id  = 'wpll-remove-form-' . absint( $user_id );
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html( $row_user->display_name ); ?></strong>
                                    <div class="description"><?php echo esc_html( $row_user->user_login ); ?></div>
                                </td>
                                <td><?php echo esc_html( $row_user->user_email ); ?></td>
                                <td style="width:80px; white-space:nowrap; overflow:hidden;">
                                    <input form="<?php echo esc_attr( $form_id ); ?>" type="number" min="1" name="session_limit" value="<?php echo esc_attr( $config['limit'] ); ?>" class="wpll-small-input" style="width:60px !important; min-width:60px; max-width:60px;">
                                </td>
                                <td>
                                    <span class="wpll-count-pill"><?php echo esc_html( number_format_i18n( $active_sessions ) ); ?></span>
                                </td>
                                <td><?php echo esc_html( ! empty( $login_meta['last_login_at'] ) ? $login_meta['last_login_at'] : '—' ); ?></td>
                                <td>
                                    <div class="wpll-status-stack">
                                        <span class="wpll-status-pill <?php echo ! empty( $config['enabled'] ) ? 'wpll-status-pill--success' : 'wpll-status-pill--warning'; ?>">
                                            <?php echo esc_html( ! empty( $config['enabled'] ) ? __( 'Enabled', 'vegestic-users-login-limit' ) : __( 'Disabled', 'vegestic-users-login-limit' ) ); ?>
                                        </span>
                                        <label class="wpll-switch">
                                            <input form="<?php echo esc_attr( $form_id ); ?>" type="checkbox" name="user_enabled" value="1" class="wpll-user-toggle" <?php checked( ! empty( $config['enabled'] ) ); ?>>
                                            <span class="wpll-switch__track"><span class="wpll-switch__thumb"></span></span>
                                            <span class="wpll-switch__label"><?php echo esc_html( ! empty( $config['enabled'] ) ? __( 'On', 'vegestic-users-login-limit' ) : __( 'Off', 'vegestic-users-login-limit' ) ); ?></span>
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    <div class="wpll-action-stack">
                                        <a class="button button-small button-secondary" href="<?php echo esc_url( $detail_url ); ?>"><?php esc_html_e( 'Details', 'vegestic-users-login-limit' ); ?></a>

                                        <form id="<?php echo esc_attr( $form_id ); ?>" method="post" class="wpll-inline-form">
                                            <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
                                            <input type="hidden" name="wpll_action" value="update_user">
                                            <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-block-users">
                                            <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                                        </form>
                                        <button type="submit" class="button button-primary button-small" form="<?php echo esc_attr( $form_id ); ?>"><?php esc_html_e( 'Save', 'vegestic-users-login-limit' ); ?></button>

                                        <form id="<?php echo esc_attr( $logout_form_id ); ?>" method="post" class="wpll-inline-form">
                                            <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
                                            <input type="hidden" name="wpll_action" value="logout_all">
                                            <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-block-users">
                                            <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                                        </form>
                                        <button type="submit" class="button button-small wpll-confirm-logout" form="<?php echo esc_attr( $logout_form_id ); ?>"><?php esc_html_e( 'Logout All', 'vegestic-users-login-limit' ); ?></button>

                                        <form id="<?php echo esc_attr( $remove_form_id ); ?>" method="post" class="wpll-inline-form">
                                            <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
                                            <input type="hidden" name="wpll_action" value="remove_user">
                                            <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-block-users">
                                            <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                                        </form>
                                        <button type="submit" class="button button-link-delete button-small wpll-confirm-remove" form="<?php echo esc_attr( $remove_form_id ); ?>"><?php esc_html_e( 'Remove', 'vegestic-users-login-limit' ); ?></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
