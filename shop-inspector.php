<?php
/**
 * Plugin Name: Shop Inspector for WooCommerce
 * Description: Inspect WooCommerce product quality, surface catalog issues, and improve product health scores.
 * Version: 1.5.09.38
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * Elementor: compatible
 * Author: Mahdi Shobeiri
 * Text Domain: shop-inspector-for-woocommerce
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'SHOP_INSPECTOR_VERSION', '1.5.09.38' );
define( 'SHOP_INSPECTOR_FILE', __FILE__ );
define( 'SHOP_INSPECTOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHOP_INSPECTOR_URL', plugin_dir_url( __FILE__ ) );
define( 'SHOP_INSPECTOR_OPTION_RESULTS', 'shop_inspector_scan_results' );
define( 'SHOP_INSPECTOR_OPTION_META', 'shop_inspector_scan_meta' );
define( 'SHOP_INSPECTOR_OPTION_STAGING', 'shop_inspector_scan_staging' );
define( 'SHOP_INSPECTOR_OPTION_LOCK', 'shop_inspector_scan_lock' );

/**
 * تبدیل تاریخ میلادی به شمسی بدون وابستگی به افزونه خارجی.
 *
 * @param int $year  Gregorian year.
 * @param int $month Gregorian month.
 * @param int $day   Gregorian day.
 * @return array
 */
function shop_inspector_gregorian_to_jalali( $year, $month, $day ) {
    $is_jalali_leap = function( $jy ) {
        $remainder = $jy % 33;
        $leap_remainders = array( 1, 5, 9, 13, 17, 22, 26, 30 );
        return in_array( $remainder, $leap_remainders, true );
    };

    $year_length = function( $jy ) use ( $is_jalali_leap ) {
        return $is_jalali_leap( $jy ) ? 366 : 365;
    };

    $anchor_year = 1403;
    $anchor_gregorian = gmmktime( 0, 0, 0, 3, 20, 2024 );
    $year_start = function( $jy ) use ( $anchor_year, $anchor_gregorian, $year_length ) {
        $days = 0;

        if ( $jy >= $anchor_year ) {
            for ( $y = $anchor_year; $y < $jy; $y++ ) {
                $days += $year_length( $y );
            }
        } else {
            for ( $y = $jy; $y < $anchor_year; $y++ ) {
                $days -= $year_length( $y );
            }
        }

        return (int) floor( $anchor_gregorian / 86400 ) * 86400 + $days * 86400;
    };

    $target = gmmktime( 0, 0, 0, $month, $day, $year );
    $jy = $year - 621;

    if ( $jy < 1 ) {
        $jy = 1;
    }

    while ( $year_start( $jy + 1 ) <= $target ) {
        $jy++;
    }
    while ( $year_start( $jy ) > $target ) {
        $jy--;
    }

    $offset = (int) floor( ( $target - $year_start( $jy ) ) / 86400 );
    $jm = 1;
    $jd = 1;

    for ( $month_index = 1; $month_index <= 12; $month_index++ ) {
        $length = $month_index <= 6 ? 31 : ( $month_index <= 11 ? 30 : ( $is_jalali_leap( $jy ) ? 30 : 29 ) );

        if ( $offset < $length ) {
            $jm = $month_index;
            $jd = $offset + 1;
            break;
        }

        $offset -= $length;
    }

    return array( $jy, $jm, $jd );
}

function shop_inspector_format_datetime( $value, $include_time = true ) {
    $value = is_string( $value ) ? trim( $value ) : '';
    if ( '' === $value ) {
        return '—';
    }

    // Scan dates are stored as site-local MySQL datetimes. Convert only the
    // calendar portion so the site's local time is preserved exactly.
    if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}:\d{2}))?/', $value, $matches ) ) {
        return $value;
    }

    $year  = (int) $matches[1];
    $month = (int) $matches[2];
    $day   = (int) $matches[3];
    if ( ! checkdate( $month, $day, $year ) ) {
        return $value;
    }

    $date = sprintf( '%04d-%02d-%02d', $year, $month, $day );
    if ( 'jalali' === get_option( 'shop_inspector_date_calendar', 'gregorian' ) ) {
        $jalali = shop_inspector_gregorian_to_jalali( $year, $month, $day );
        $date   = sprintf( '%04d/%02d/%02d', $jalali[0], $jalali[1], $jalali[2] );
    }

    if ( ! $include_time || empty( $matches[4] ) ) {
        return $date;
    }

    return $date . ' ' . $matches[4];
}

require_once SHOP_INSPECTOR_PATH . 'includes/class-activator.php';
require_once SHOP_INSPECTOR_PATH . 'includes/class-scanner.php';
require_once SHOP_INSPECTOR_PATH . 'includes/class-exporter.php';
require_once SHOP_INSPECTOR_PATH . 'includes/class-donation.php';
require_once SHOP_INSPECTOR_PATH . 'admin/class-admin.php';
require_once SHOP_INSPECTOR_PATH . 'includes/class-ajax.php';
require_once SHOP_INSPECTOR_PATH . 'includes/class-plugin.php';
require_once SHOP_INSPECTOR_PATH . 'includes/class-elementor.php';

register_activation_hook( __FILE__, array( 'Shop_Inspector_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Shop_Inspector_Activator', 'deactivate' ) );

add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            SHOP_INSPECTOR_FILE,
            true
        );
    }
} );

add_action( 'plugins_loaded', function () {
    Shop_Inspector_Plugin::instance()->run();
} );
