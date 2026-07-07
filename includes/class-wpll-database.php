<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPLL_Database {

    public static function get_default_settings() {
        return [
            'enabled'             => 1,
            // translators: %d: Maximum number of concurrent login sessions allowed for the account.
            'login_limit_message' => __( 'Only %d session(s) are allowed for this account. Please log out from another device and try again.', 'vegestic-users-login-limit' ),
            'users'               => [],
        ];
    }

    public static function get_default_login_meta() {
        return [
            'last_ip'         => '',
            'last_location'   => '',
            'last_login_at'   => '',
            'last_blocked_at' => '',
            'last_user_agent' => '',
            'total_logins'    => 0,
            'blocked_logins'  => 0,
            'sessions'        => [],
            'history'         => [],
        ];
    }

    public static function activate() {
        if ( get_option( 'wpll_settings', null ) === null ) {
            add_option( 'wpll_settings', self::get_default_settings() );
            return;
        }
        $settings = self::get_settings();
        $settings = wp_parse_args( $settings, self::get_default_settings() );
        self::save_settings( $settings );
    }

    public static function get_settings() {
        return wp_parse_args(
            get_option( 'wpll_settings', [] ),
            self::get_default_settings()
        );
    }

    public static function save_settings( array $settings ) {
        update_option( 'wpll_settings', wp_parse_args( $settings, self::get_default_settings() ) );
    }

    public static function get_users() {
        $settings = self::get_settings();
        return ! empty( $settings['users'] ) && is_array( $settings['users'] )
            ? $settings['users']
            : [];
    }

    public static function get_managed_user_count() {
        return count( self::get_users() );
    }

    public static function user_exists( $user_id ) {
        $users = self::get_users();
        return isset( $users[ absint( $user_id ) ] );
    }

    public static function add_user( $user_id, $limit = 1, $enabled = 1 ) {
        $user_id = absint( $user_id );

        if ( ! $user_id ) {
            return new WP_Error( 'wpll_invalid_user', __( 'Invalid user selected.', 'vegestic-users-login-limit' ) );
        }

        $settings = self::get_settings();
        $users    = isset( $settings['users'] ) && is_array( $settings['users'] ) ? $settings['users'] : [];

        $users[ $user_id ] = [
            'limit'   => max( 1, absint( $limit ) ),
            'enabled' => $enabled ? 1 : 0,
        ];

        $settings['users'] = $users;
        self::save_settings( $settings );

        return true;
    }

    public static function remove_user( $user_id ) {
        $settings = self::get_settings();
        $user_id  = absint( $user_id );

        if ( isset( $settings['users'][ $user_id ] ) ) {
            unset( $settings['users'][ $user_id ] );
            self::save_settings( $settings );
            return true;
        }

        return false;
    }

    public static function update_user_limit( $user_id, $limit ) {
        $settings = self::get_settings();
        $user_id  = absint( $user_id );

        if ( ! isset( $settings['users'][ $user_id ] ) ) {
            return false;
        }

        $settings['users'][ $user_id ]['limit'] = max( 1, absint( $limit ) );
        self::save_settings( $settings );
        return true;
    }

    public static function set_user_status( $user_id, $enabled ) {
        $settings = self::get_settings();
        $user_id  = absint( $user_id );

        if ( ! isset( $settings['users'][ $user_id ] ) ) {
            return false;
        }

        $settings['users'][ $user_id ]['enabled'] = $enabled ? 1 : 0;
        self::save_settings( $settings );
        return true;
    }

    public static function get_user( $user_id ) {
        $users   = self::get_users();
        $user_id = absint( $user_id );
        return isset( $users[ $user_id ] ) ? $users[ $user_id ] : false;
    }

    public static function get_active_sessions( $user_id ) {
        if ( ! class_exists( 'WP_Session_Tokens' ) ) {
            return 0;
        }

        $manager  = WP_Session_Tokens::get_instance( absint( $user_id ) );
        $sessions = $manager->get_all();

        if ( ! is_array( $sessions ) ) {
            return 0;
        }

        $count = 0;
        $time  = time();
        foreach ( $sessions as $session ) {
            if ( isset( $session['expiration'] ) && $session['expiration'] > $time ) {
                $count++;
            }
        }

        return $count;
    }

    public static function destroy_all_sessions( $user_id ) {
        if ( ! class_exists( 'WP_Session_Tokens' ) ) {
            return;
        }
        $manager = WP_Session_Tokens::get_instance( absint( $user_id ) );
        $manager->destroy_all();
    }

    public static function get_ip_address() {
        $candidates = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_REAL_IP',
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        ];

        foreach ( $candidates as $key ) {
            if ( empty( $_SERVER[ $key ] ) ) {
                continue;
            }

            $value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );

            if ( $key === 'HTTP_X_FORWARDED_FOR' ) {
                $parts = array_map( 'trim', explode( ',', $value ) );
                $value = reset( $parts );
            }

            if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
                return $value;
            }
        }

        return '';
    }

    /**
     * Maximum number of geo-location transients this plugin will store.
     * This prevents unbounded database growth if many distinct IPs are
     * seen (e.g. via spoofed forwarding headers). Once the cap is reached,
     * new IPs are looked up live but their result is not cached.
     */
    const GEO_TRANSIENT_CAP = 500;

    public static function resolve_location_for_ip( $ip ) {
        $ip = trim( (string) $ip );

        // Reject empty or malformed values immediately — covers spoofed headers
        // that don't contain a valid IP string.
        if ( $ip === '' || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            return '';
        }

        // Private / reserved / loopback ranges never need an external lookup and
        // must never be cached — they are not publicly routable addresses, and
        // writing a transient for every spoofed private-range header would still
        // allow unbounded database growth. Return immediately without touching
        // the transient table.
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
            return __( 'Local Network', 'vegestic-users-login-limit' );
        }

        // The cache key is derived from a validated, publicly routable IP only,
        // so only well-formed public IP addresses can produce distinct transient keys.
        $cache_key = 'wpll_geo_' . md5( $ip );
        $cached    = get_transient( $cache_key );

        if ( $cached !== false ) {
            return (string) $cached;
        }

        // Guard against unbounded transient growth caused by many distinct IPs
        // (e.g. via spoofed X-Forwarded-For headers). If the stored count has
        // already reached the cap, perform the lookup but skip caching the result.
        $transient_count_key = 'wpll_geo_count';
        $current_count       = (int) get_transient( $transient_count_key );
        $can_cache           = $current_count < self::GEO_TRANSIENT_CAP;

        $providers = apply_filters( 'wpll_geo_api_providers', [
            'https://ipapi.co/%s/json/',
            'https://ipwho.is/%s',
            'https://freeipapi.com/api/json/%s',
            'https://ip-api.com/json/%s?fields=status,message,country,countryCode,regionName,city,query',
        ] );

        if ( ! is_array( $providers ) || empty( $providers ) ) {
            $providers = [ 'https://ipapi.co/%s/json/' ];
        }

        foreach ( $providers as $provider ) {
            $provider = trim( (string) $provider );
            if ( $provider === '' ) {
                continue;
            }

            $request_url = sprintf( $provider, rawurlencode( $ip ) );

            $response = wp_remote_get( $request_url, [
                'timeout'     => 7,
                'redirection' => 2,
                'sslverify'   => true,
                'headers'     => [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
                ],
            ] );

            if ( is_wp_error( $response ) ) {
                continue;
            }

            $body = wp_remote_retrieve_body( $response );
            $data = json_decode( $body, true );

            if ( ! is_array( $data ) || empty( $data ) ) {
                continue;
            }

            if ( ( isset( $data['success'] ) && $data['success'] === false ) ||
                 ( isset( $data['status'] ) && $data['status'] === 'fail' ) ) {
                continue;
            }

            $location = self::format_geo_location_data( $data );

            if ( $location !== '' ) {
                if ( $can_cache ) {
                    set_transient( $cache_key, $location, 12 * HOUR_IN_SECONDS );
                    // Increment the stored transient count (tracked separately for 48 h).
                    set_transient( $transient_count_key, $current_count + 1, 2 * DAY_IN_SECONDS );
                }
                return $location;
            }
        }

        return '';
    }

    private static function format_geo_location_data( array $data ) {
        $field_groups = [
            [ 'city', 'cityName', 'city_name' ],
            [ 'region', 'regionName', 'region_name', 'state', 'stateName', 'state_name' ],
            [ 'country_name', 'countryName', 'country', 'country_code', 'countryCode' ],
        ];

        $parts = [];

        foreach ( $field_groups as $group ) {
            foreach ( $group as $field ) {
                if ( ! empty( $data[ $field ] ) ) {
                    $value = sanitize_text_field( (string) $data[ $field ] );
                    if ( $value !== '' && ! in_array( $value, $parts, true ) ) {
                        $parts[] = $value;
                    }
                    break;
                }
            }
        }

        return implode( ', ', $parts );
    }

    public static function get_login_meta( $user_id ) {
        $meta = get_user_meta( absint( $user_id ), 'wpll_login_meta', true );
        return wp_parse_args( is_array( $meta ) ? $meta : [], self::get_default_login_meta() );
    }

    private static function save_login_meta( $user_id, array $meta ) {
        update_user_meta( absint( $user_id ), 'wpll_login_meta', wp_parse_args( $meta, self::get_default_login_meta() ) );
    }

    public static function record_login( $user_id, $ip = '', $location = '', $user_agent = '', $session_token = '' ) {
        $user_id = absint( $user_id );
        if ( ! $user_id ) {
            return;
        }

        $meta = self::get_login_meta( $user_id );

        $session_token = trim( (string) $session_token );
        if ( $session_token === '' ) {
            $session_token = function_exists( 'wp_get_session_token' ) ? (string) wp_get_session_token() : '';
        }
        if ( $session_token === '' ) {
            $session_token = md5( $user_id . '|' . $ip . '|' . microtime( true ) );
        }

        $entry = [
            'token'      => $session_token,
            'status'     => 'success',
            'time'       => current_time( 'mysql' ),
            'timestamp'  => current_time( 'timestamp' ),
            'ip'         => sanitize_text_field( $ip ),
            'location'   => sanitize_text_field( $location ),
            'user_agent' => sanitize_text_field( $user_agent ),
        ];

        $history = isset( $meta['history'] ) && is_array( $meta['history'] ) ? $meta['history'] : [];
        array_unshift( $history, $entry );
        $meta['history'] = array_slice( $history, 0, 50 );

        $sessions                     = isset( $meta['sessions'] ) && is_array( $meta['sessions'] ) ? $meta['sessions'] : [];
        $sessions[ $session_token ]   = $entry;

        $meta['last_ip']         = $entry['ip'];
        $meta['last_location']   = $entry['location'];
        $meta['last_login_at']   = $entry['time'];
        $meta['last_user_agent'] = $entry['user_agent'];
        $meta['total_logins']    = absint( $meta['total_logins'] ) + 1;
        $meta['sessions']        = $sessions;

        self::save_login_meta( $user_id, $meta );
    }

    public static function record_blocked_login( $user_id, $ip = '', $location = '', $user_agent = '', $limit = 0, $active_sessions = 0 ) {
        $user_id = absint( $user_id );
        if ( ! $user_id ) {
            return;
        }

        $meta  = self::get_login_meta( $user_id );
        $entry = [
            'token'           => md5( $user_id . '|blocked|' . $ip . '|' . microtime( true ) ),
            'status'          => 'blocked',
            'reason'          => 'limit_reached',
            'limit'           => absint( $limit ),
            'active_sessions' => absint( $active_sessions ),
            'time'            => current_time( 'mysql' ),
            'timestamp'       => current_time( 'timestamp' ),
            'ip'              => sanitize_text_field( $ip ),
            'location'        => sanitize_text_field( $location ),
            'user_agent'      => sanitize_text_field( $user_agent ),
        ];

        $history = isset( $meta['history'] ) && is_array( $meta['history'] ) ? $meta['history'] : [];
        array_unshift( $history, $entry );
        $meta['history'] = array_slice( $history, 0, 50 );

        $meta['last_ip']         = $entry['ip'];
        $meta['last_location']   = $entry['location'];
        $meta['last_blocked_at'] = $entry['time'];
        $meta['last_user_agent'] = $entry['user_agent'];
        $meta['blocked_logins']  = absint( $meta['blocked_logins'] ) + 1;

        self::save_login_meta( $user_id, $meta );
    }

    public static function get_login_history( $user_id, $limit = 20 ) {
        $meta    = self::get_login_meta( $user_id );
        $history = isset( $meta['history'] ) && is_array( $meta['history'] ) ? $meta['history'] : [];
        return array_slice( $history, 0, max( 1, absint( $limit ) ) );
    }

    public static function get_session_details( $user_id ) {
        $user_id = absint( $user_id );
        if ( ! $user_id || ! class_exists( 'WP_Session_Tokens' ) ) {
            return [];
        }

        $manager  = WP_Session_Tokens::get_instance( $user_id );
        $sessions = $manager->get_all();

        if ( ! is_array( $sessions ) || empty( $sessions ) ) {
            return [];
        }

        $meta  = self::get_login_meta( $user_id );
        $cache = isset( $meta['sessions'] ) && is_array( $meta['sessions'] ) ? $meta['sessions'] : [];
        $now   = time();
        $items = [];

        foreach ( $sessions as $token => $session ) {
            $token      = (string) $token;
            $expiration = isset( $session['expiration'] ) ? absint( $session['expiration'] ) : 0;
            $ip         = isset( $session['ip'] ) ? sanitize_text_field( $session['ip'] ) : '';
            $ua         = isset( $session['ua'] ) ? sanitize_text_field( $session['ua'] ) : '';
            $login_ts   = isset( $session['login'] ) ? absint( $session['login'] ) : 0;

            $stored   = isset( $cache[ $token ] ) && is_array( $cache[ $token ] ) ? $cache[ $token ] : [];
            $location = ! empty( $stored['location'] ) ? sanitize_text_field( $stored['location'] ) : '';

            if ( $location === '' && $ip !== '' ) {
                $location = self::resolve_location_for_ip( $ip );
            }

            $items[] = [
                'token'         => $token,
                'ip'            => $ip,
                'location'      => $location,
                'user_agent'    => $ua,
                'login_ts'      => $login_ts,
                'expiration_ts' => $expiration,
                'login'         => $login_ts ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $login_ts ) : '—',
                'expiration'    => $expiration ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $expiration ) : '—',
                'status'        => ( $expiration && $expiration > $now ) ? 'active' : 'expired',
            ];
        }

        usort( $items, static function ( $a, $b ) {
            if ( $a['status'] !== $b['status'] ) {
                return $a['status'] === 'active' ? -1 : 1;
            }
            return ( $b['login_ts'] <=> $a['login_ts'] ) ?: ( $b['expiration_ts'] <=> $a['expiration_ts'] );
        } );

        return $items;
    }

    public static function get_user_login_stats( $user_id ) {
        $config = self::get_user( $user_id );
        $meta   = self::get_login_meta( $user_id );

        return [
            'limit'           => $config && isset( $config['limit'] ) ? absint( $config['limit'] ) : 0,
            'enabled'         => $config && ! empty( $config['enabled'] ),
            'active_sessions' => self::get_active_sessions( $user_id ),
            'total_logins'    => absint( $meta['total_logins'] ),
            'blocked_logins'  => absint( $meta['blocked_logins'] ),
            'last_ip'         => ! empty( $meta['last_ip'] ) ? (string) $meta['last_ip'] : '',
            'last_location'   => ! empty( $meta['last_location'] ) ? (string) $meta['last_location'] : '',
            'last_login_at'   => ! empty( $meta['last_login_at'] ) ? (string) $meta['last_login_at'] : '',
            'last_blocked_at' => ! empty( $meta['last_blocked_at'] ) ? (string) $meta['last_blocked_at'] : '',
            'last_user_agent' => ! empty( $meta['last_user_agent'] ) ? (string) $meta['last_user_agent'] : '',
        ];
    }

    public static function get_login_limit_message( $limit ) {
        $settings = self::get_settings();
        $message  = ! empty( $settings['login_limit_message'] )
            ? (string) $settings['login_limit_message']
            // translators: %d: Maximum number of concurrent login sessions allowed for the account.
            : __( 'Only %d session(s) are allowed for this account. Please log out from another device and try again.', 'vegestic-users-login-limit' );

        $limit = absint( $limit );

        if ( strpos( $message, '%d' ) !== false ) {
            return sprintf( $message, $limit );
        }

        return $message;
    }
}
