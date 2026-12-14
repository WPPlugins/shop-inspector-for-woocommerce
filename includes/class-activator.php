<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Shop_Inspector_Activator {

    public static function activate() {

        if ( false === get_option( SHOP_INSPECTOR_OPTION_RESULTS, false ) ) {
            add_option( SHOP_INSPECTOR_OPTION_RESULTS, array(), '', false );
        }

        if ( false === get_option( SHOP_INSPECTOR_OPTION_META, false ) ) {
            add_option( SHOP_INSPECTOR_OPTION_META, array(), '', false );
        }

        if ( false === get_option( SHOP_INSPECTOR_OPTION_STAGING, false ) ) {
            add_option( SHOP_INSPECTOR_OPTION_STAGING, array(), '', false );
        }

        if ( false === get_option( 'shop_inspector_date_calendar', false ) ) {
            add_option( 'shop_inspector_date_calendar', 'gregorian', '', false );
        }
    }

    public static function deactivate() {
        // Scan reports are preserved; nothing needs to be released on deactivation.
    }
}
