<?php
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
delete_option('wpll_settings');
delete_site_option('wpll_settings');
delete_metadata('user', 0, 'wpll_login_meta', '', true);
