<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$vprb_options = array( 'vprb_settings', 'vprb_last_state', 'vprb_pro_extra_ranges' );

foreach ( $vprb_options as $vprb_option ) {
	delete_site_option( $vprb_option );
	delete_option( $vprb_option );
}
delete_site_transient( 'vprb_pro_check' );
