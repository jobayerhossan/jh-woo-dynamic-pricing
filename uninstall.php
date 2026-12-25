<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
if ( ! empty( get_option( 'jh_wdp_settings', array() )['remove_data'] ) ) {
    delete_option( 'jh_wdp_rules' );
    delete_option( 'jh_wdp_settings' );
}
