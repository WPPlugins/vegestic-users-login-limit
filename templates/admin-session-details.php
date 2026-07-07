<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This file is a template partial always include()'d from inside WPLL_Admin::render_session_details_page(); its local/loop variables live in that method's scope (PHP include() shares the calling function's variable table), not the global namespace, so plugin-prefixing is not applicable here.

$back_url            = admin_url( 'admin.php?page=vegestic-users-login-limit-block-users' );
$history_rows        = ! empty( $history_rows ) ? $history_rows : [];
$session_rows        = ! empty( $sessions ) ? $sessions : [];
$stats               = isset( $stats ) && is_array( $stats ) ? $stats : [];
$enabled_label       = ! empty( $config['enabled'] ) ? __( 'Enabled', 'vegestic-users-login-limit' ) : __( 'Disabled', 'vegestic-users-login-limit' );
$enabled_class       = ! empty( $config['enabled'] ) ? 'wpll-status-pill--success' : 'wpll-status-pill--warning';
$limit_value         = isset( $config['limit'] ) ? absint( $config['limit'] ) : 1;
$last_login          = ! empty( $login_meta['last_login_at'] ) ? $login_meta['last_login_at'] : '—';
$last_ip             = ! empty( $login_meta['last_ip'] ) ? $login_meta['last_ip'] : '—';
$last_location       = ! empty( $login_meta['last_location'] ) ? $login_meta['last_location'] : '—';
$last_agent          = ! empty( $login_meta['last_user_agent'] ) ? $login_meta['last_user_agent'] : '—';
$selected_user_valid = ! empty( $selected_user_valid );
$history_page        = max( 1, absint( $history_page ?? 1 ) );
$history_total_pages = max( 1, absint( $history_total_pages ?? 1 ) );
$history_total       = max( 0, absint( $history_total ?? 0 ) );
$history_base_url    = ! empty( $history_base_url ) ? $history_base_url : admin_url( 'admin.php?page=vegestic-users-login-limit-user-details&user_id=' . absint( $user_id ) );
$history_export_url  = ! empty( $history_export_url ) ? $history_export_url : '';
$history_start       = $history_total > 0 ? ( ( $history_page - 1 ) * 10 ) + 1 : 0;
$history_end         = min( $history_total, $history_page * 10 );
?>
<div class="wrap wpll-wrap">
    <div class="wpll-page-head">
        <div>
            <h1><?php esc_html_e( 'User Details', 'vegestic-users-login-limit' ); ?></h1>
            <p class="description"><?php esc_html_e( 'Select a protected user to view login limits, active sessions, and login history.', 'vegestic-users-login-limit' ); ?></p>
        </div>
        <div class="wpll-page-head__meta">
            <a class="button" href="<?php echo esc_url( $back_url ); ?>">&larr; <?php esc_html_e( 'Back to Protected Users', 'vegestic-users-login-limit' ); ?></a>
        </div>
    </div>

    <?php if ( empty( $protected_users ) ) : ?>
        <div class="notice notice-info"><p><strong><?php esc_html_e( 'No protected users found. Add a user on the Block Users page first.', 'vegestic-users-login-limit' ); ?></strong></p></div>
    <?php else : ?>
        <div class="wpll-card">
            <div class="wpll-card__head">
                <h2><?php esc_html_e( 'Select Protected User', 'vegestic-users-login-limit' ); ?></h2>
                <span class="wpll-card__sub"><?php esc_html_e( 'Choose a user from the block list to view their details.', 'vegestic-users-login-limit' ); ?></span>
            </div>
            <form method="get" class="wpll-form-grid" style="grid-template-columns: minmax(0, 1fr) auto; align-items:end;">
                <input type="hidden" name="page" value="vegestic-users-login-limit-user-details">
                <div class="wpll-form-field">
                    <label for="wpll-detail-user-id"><strong><?php esc_html_e( 'Protected user', 'vegestic-users-login-limit' ); ?></strong></label>
                    <select id="wpll-detail-user-id" name="user_id" required>
                        <option value=""><?php esc_html_e( 'Select User', 'vegestic-users-login-limit' ); ?></option>
                        <?php foreach ( $protected_users as $protected_user_id => $protected_user ) : ?>
                            <option value="<?php echo esc_attr( $protected_user_id ); ?>" <?php selected( $user_id, $protected_user_id ); ?>>
                                <?php echo esc_html( $protected_user->display_name . ' (' . $protected_user->user_login . ')' ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="wpll-form-field wpll-form-field--actions">
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Select', 'vegestic-users-login-limit' ); ?></button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if ( ! $selected_user_valid ) : ?>
        <?php if ( ! empty( $protected_users ) ) : ?>
            <div class="notice notice-warning"><p><?php esc_html_e( 'Please select a protected user to see full details.', 'vegestic-users-login-limit' ); ?></p></div>
        <?php endif; ?>
    <?php else : ?>

        <div class="wpll-detail-hero wpll-card">
            <div class="wpll-detail-hero__main">
                <div>
                    <h2><?php echo esc_html( $user->display_name ); ?></h2>
                    <p class="description"><?php echo esc_html( $user->user_login . ' · ' . $user->user_email ); ?></p>
                </div>
                <div class="wpll-detail-hero__badges">
                    <span class="wpll-status-pill <?php echo esc_attr( $enabled_class ); ?>"><?php echo esc_html( $enabled_label ); ?></span>
                    <span class="wpll-count-pill"><?php echo esc_html( number_format_i18n( $active_sessions ) ); ?> <?php esc_html_e( 'active', 'vegestic-users-login-limit' ); ?></span>
                </div>
            </div>
            <div class="wpll-detail-hero__actions">
                <form method="post" class="wpll-detail-actions">
                    <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
                    <input type="hidden" name="wpll_action" value="update_user">
                    <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-block-users">
                    <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                    <label>
                        <span class="screen-reader-text"><?php esc_html_e( 'Session limit', 'vegestic-users-login-limit' ); ?></span>
                        <input type="number" name="session_limit" min="1" value="<?php echo esc_attr( $limit_value ); ?>" class="wpll-small-input">
                    </label>
                    <label class="wpll-switch">
                        <input type="checkbox" name="user_enabled" value="1" <?php checked( ! empty( $config['enabled'] ) ); ?>>
                        <span class="wpll-switch__track"><span class="wpll-switch__thumb"></span></span>
                        <span class="wpll-switch__label"><?php esc_html_e( 'Enable limits', 'vegestic-users-login-limit' ); ?></span>
                    </label>
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'vegestic-users-login-limit' ); ?></button>
                </form>

                <form method="post" class="wpll-inline-form">
                    <?php wp_nonce_field( 'wpll_nonce_action' ); ?>
                    <input type="hidden" name="wpll_action" value="logout_all">
                    <input type="hidden" name="wpll_page" value="vegestic-users-login-limit-block-users">
                    <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                    <button type="submit" class="button wpll-confirm-logout"><?php esc_html_e( 'Logout All Sessions', 'vegestic-users-login-limit' ); ?></button>
                </form>
            </div>
        </div>

        <div class="wpll-stats-grid">
            <div class="wpll-stat-card wpll-card">
                <span class="wpll-stat-label"><?php esc_html_e( 'Session Limit', 'vegestic-users-login-limit' ); ?></span>
                <strong class="wpll-stat-value"><?php echo esc_html( number_format_i18n( $stats['limit'] ?? $limit_value ) ); ?></strong>
                <span class="wpll-stat-note"><?php esc_html_e( 'Allowed concurrent logins', 'vegestic-users-login-limit' ); ?></span>
            </div>
            <div class="wpll-stat-card wpll-card">
                <span class="wpll-stat-label"><?php esc_html_e( 'Active Sessions', 'vegestic-users-login-limit' ); ?></span>
                <strong class="wpll-stat-value"><?php echo esc_html( number_format_i18n( $active_sessions ) ); ?></strong>
                <span class="wpll-stat-note"><?php esc_html_e( 'Currently open devices', 'vegestic-users-login-limit' ); ?></span>
            </div>
            <div class="wpll-stat-card wpll-card">
                <span class="wpll-stat-label"><?php esc_html_e( 'Successful Logins', 'vegestic-users-login-limit' ); ?></span>
                <strong class="wpll-stat-value"><?php echo esc_html( number_format_i18n( $stats['total_logins'] ?? 0 ) ); ?></strong>
                <span class="wpll-stat-note"><?php esc_html_e( 'All recorded login events', 'vegestic-users-login-limit' ); ?></span>
            </div>
            <div class="wpll-stat-card wpll-card">
                <span class="wpll-stat-label"><?php esc_html_e( 'Blocked Attempts', 'vegestic-users-login-limit' ); ?></span>
                <strong class="wpll-stat-value"><?php echo esc_html( number_format_i18n( $stats['blocked_logins'] ?? 0 ) ); ?></strong>
                <span class="wpll-stat-note"><?php esc_html_e( 'Logins stopped by the limit', 'vegestic-users-login-limit' ); ?></span>
            </div>
        </div>

        <div class="wpll-grid wpll-grid--detail">
            <div class="wpll-card">
                <div class="wpll-card__head">
                    <h2><?php esc_html_e( 'Security Summary', 'vegestic-users-login-limit' ); ?></h2>
                    <span class="wpll-card__sub"><?php esc_html_e( 'Latest connection data', 'vegestic-users-login-limit' ); ?></span>
                </div>
                <div class="wpll-summary-list">
                    <div class="wpll-feature-row">
                        <strong><?php esc_html_e( 'Last login', 'vegestic-users-login-limit' ); ?></strong>
                        <span><?php echo esc_html( $last_login ); ?></span>
                    </div>
                    <div class="wpll-feature-row">
                        <strong><?php esc_html_e( 'Last IP', 'vegestic-users-login-limit' ); ?></strong>
                        <span><?php echo esc_html( $last_ip ); ?></span>
                    </div>
                    <div class="wpll-feature-row">
                        <strong><?php esc_html_e( 'Location', 'vegestic-users-login-limit' ); ?></strong>
                        <span><?php echo esc_html( $last_location ); ?></span>
                    </div>
                    <div class="wpll-feature-row">
                        <strong><?php esc_html_e( 'User agent', 'vegestic-users-login-limit' ); ?></strong>
                        <span><?php echo esc_html( $last_agent ); ?></span>
                    </div>
                    <div class="wpll-feature-row">
                        <strong><?php esc_html_e( 'Last blocked attempt', 'vegestic-users-login-limit' ); ?></strong>
                        <span><?php echo esc_html( ! empty( $login_meta['last_blocked_at'] ) ? $login_meta['last_blocked_at'] : '—' ); ?></span>
                    </div>
                </div>
            </div>

            <div class="wpll-card">
                <div class="wpll-card__head">
                    <div>
                        <h2><?php esc_html_e( 'Account Info', 'vegestic-users-login-limit' ); ?></h2>
                        <span class="wpll-card__sub"><?php esc_html_e( 'WordPress profile data', 'vegestic-users-login-limit' ); ?></span>
                    </div>
                </div>
                <div class="wpll-summary-list">
                    <div><strong><?php esc_html_e( 'Username', 'vegestic-users-login-limit' ); ?></strong><span><?php echo esc_html( $user->user_login ); ?></span></div>
                    <div><strong><?php esc_html_e( 'Email', 'vegestic-users-login-limit' ); ?></strong><span><?php echo esc_html( $user->user_email ); ?></span></div>
                    <div><strong><?php esc_html_e( 'Role', 'vegestic-users-login-limit' ); ?></strong><span><?php echo esc_html( implode( ', ', (array) $user->roles ) ); ?></span></div>
                    <div><strong><?php esc_html_e( 'Registered', 'vegestic-users-login-limit' ); ?></strong><span><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $user->user_registered ) ); ?></span></div>
                </div>
            </div>
        </div>

        <div class="wpll-card">
            <div class="wpll-card__head">
                <div>
                    <h2><?php esc_html_e( 'Active Login Sessions', 'vegestic-users-login-limit' ); ?></h2>
                    <span class="wpll-card__sub"><?php esc_html_e( 'Current session tokens from WordPress', 'vegestic-users-login-limit' ); ?></span>
                </div>
            </div>

            <?php if ( empty( $session_rows ) ) : ?>
                <p><?php esc_html_e( 'No active sessions found for this user.', 'vegestic-users-login-limit' ); ?></p>
            <?php else : ?>
                <div class="wpll-table-wrap">
                    <table class="widefat striped wpll-detail-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Status', 'vegestic-users-login-limit' ); ?></th>
                                <th><?php esc_html_e( 'Login Time', 'vegestic-users-login-limit' ); ?></th>
                                <th><?php esc_html_e( 'IP', 'vegestic-users-login-limit' ); ?></th>
                                <th><?php esc_html_e( 'Location', 'vegestic-users-login-limit' ); ?></th>
                                <th><?php esc_html_e( 'User Agent', 'vegestic-users-login-limit' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $session_rows as $session ) : ?>
                                <tr>
                                    <td>
                                        <span class="wpll-status-pill <?php echo esc_attr( $session['status'] === 'active' ? 'wpll-status-pill--success' : 'wpll-status-pill--warning' ); ?>">
                                            <?php echo esc_html( ucfirst( $session['status'] ) ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( $session['login'] ); ?></td>
                                    <td><?php echo esc_html( ! empty( $session['ip'] ) ? $session['ip'] : '—' ); ?></td>
                                    <td><?php echo esc_html( ! empty( $session['location'] ) ? $session['location'] : '—' ); ?></td>
                                    <td><?php echo esc_html( ! empty( $session['user_agent'] ) ? $session['user_agent'] : '—' ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="wpll-card">
            <div class="wpll-card__head">
                <div>
                    <h2><?php esc_html_e( 'Login History', 'vegestic-users-login-limit' ); ?></h2>
                    <span class="wpll-card__sub"><?php esc_html_e( 'Recent login and blocked attempts', 'vegestic-users-login-limit' ); ?></span>
                </div>
                <div class="wpll-page-head__meta">
                    <span class="wpll-card__sub">
                        <?php
                        echo esc_html(
                            $history_total > 0
                                ? sprintf(
                                    /* translators: 1: start entry, 2: end entry, 3: total */
                                    __( 'Showing %1$s–%2$s of %3$s entries', 'vegestic-users-login-limit' ),
                                    number_format_i18n( $history_start ),
                                    number_format_i18n( $history_end ),
                                    number_format_i18n( $history_total )
                                )
                                : __( 'No history entries yet.', 'vegestic-users-login-limit' )
                        );
                        ?>
                    </span>
                    <?php if ( ! empty( $history_export_url ) ) : ?>
                        <a class="button" href="<?php echo esc_url( $history_export_url ); ?>"><?php esc_html_e( 'Export CSV', 'vegestic-users-login-limit' ); ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="wpll-table-wrap">
                <table class="widefat striped wpll-detail-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Time', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'IP', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Location', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'User Agent', 'vegestic-users-login-limit' ); ?></th>
                            <th><?php esc_html_e( 'Details', 'vegestic-users-login-limit' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $history_rows ) ) : ?>
                            <tr><td colspan="6"><?php esc_html_e( 'No login history recorded yet.', 'vegestic-users-login-limit' ); ?></td></tr>
                        <?php else : ?>
                            <?php foreach ( $history_rows as $entry ) : ?>
                                <tr>
                                    <td><?php echo esc_html( ! empty( $entry['time'] ) ? $entry['time'] : '—' ); ?></td>
                                    <td>
                                        <span class="wpll-status-pill <?php echo esc_attr( ( $entry['status'] ?? '' ) === 'blocked' ? 'wpll-status-pill--warning' : 'wpll-status-pill--success' ); ?>">
                                            <?php echo esc_html( ( $entry['status'] ?? 'success' ) === 'blocked' ? __( 'Blocked', 'vegestic-users-login-limit' ) : __( 'Success', 'vegestic-users-login-limit' ) ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( ! empty( $entry['ip'] ) ? $entry['ip'] : '—' ); ?></td>
                                    <td><?php echo esc_html( ! empty( $entry['location'] ) ? $entry['location'] : '—' ); ?></td>
                                    <td><?php echo esc_html( ! empty( $entry['user_agent'] ) ? $entry['user_agent'] : '—' ); ?></td>
                                    <td>
                                        <?php if ( ( $entry['status'] ?? '' ) === 'blocked' ) : ?>
                                            <?php /* translators: 1: Configured session limit. 2: Number of active sessions detected when the login attempt was blocked. */ ?>
                                            <?php echo esc_html( sprintf( __( 'Limit %1$d reached with %2$d active session(s).', 'vegestic-users-login-limit' ), absint( $entry['limit'] ?? 0 ), absint( $entry['active_sessions'] ?? 0 ) ) ); ?>
                                        <?php else : ?>
                                            <?php esc_html_e( 'Session recorded successfully.', 'vegestic-users-login-limit' ); ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ( $history_total_pages > 1 ) : ?>
                <div class="wpll-action-stack" style="justify-content:space-between; margin-top:14px;">
                    <div class="wpll-card__sub">
                        <?php /* translators: 1: Current page number. 2: Total number of pages. */ ?>
                        <?php echo esc_html( sprintf( __( 'Page %1$s of %2$s', 'vegestic-users-login-limit' ), number_format_i18n( $history_page ), number_format_i18n( $history_total_pages ) ) ); ?>
                    </div>
                    <div class="wpll-action-stack">
                        <?php
                        $prev_url = add_query_arg( 'history_page', max( 1, $history_page - 1 ), $history_base_url );
                        $next_url = add_query_arg( 'history_page', min( $history_total_pages, $history_page + 1 ), $history_base_url );
                        ?>
                        <a class="button <?php echo esc_attr( $history_page <= 1 ? 'disabled' : '' ); ?>" href="<?php echo esc_url( $prev_url ); ?>"><?php esc_html_e( 'Previous', 'vegestic-users-login-limit' ); ?></a>
                        <a class="button <?php echo esc_attr( $history_page >= $history_total_pages ? 'disabled' : '' ); ?>" href="<?php echo esc_url( $next_url ); ?>"><?php esc_html_e( 'Next', 'vegestic-users-login-limit' ); ?></a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</div>
