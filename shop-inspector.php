<?php
/**
 * Plugin Name: Shop Inspector for WooCommerce
 * Description: Inspect WooCommerce product quality, surface catalog issues, and improve product health scores.
 * Version: 1.5.09.62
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

define( 'SHOP_INSPECTOR_VERSION', '1.5.09.62' );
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

/**
 * Convert a Gregorian date to the tabular Islamic civil calendar.
 *
 * @param int $year  Gregorian year.
 * @param int $month Gregorian month.
 * @param int $day   Gregorian day.
 * @return array
 */
function shop_inspector_gregorian_to_islamic( $year, $month, $day ) {
    $a  = (int) floor( ( 14 - $month ) / 12 );
    $y  = $year + 4800 - $a;
    $m  = $month + ( 12 * $a ) - 3;
    $jd = $day + (int) floor( ( 153 * $m + 2 ) / 5 ) + ( 365 * $y ) +
        (int) floor( $y / 4 ) - (int) floor( $y / 100 ) +
        (int) floor( $y / 400 ) - 32045;

    $islamic_year = (int) floor( ( 30 * ( $jd - 1948440 ) + 10646 ) / 10631 );
    $islamic_to_jd = function( $iy, $im, $id ) {
        return $id + (int) ceil( 29.5 * ( $im - 1 ) ) +
            ( $iy - 1 ) * 354 + (int) floor( ( 3 + 11 * $iy ) / 30 ) + 1948439;
    };

    $islamic_month = (int) min(
        12,
        max( 1, ceil( ( $jd - 29 - $islamic_to_jd( $islamic_year, 1, 1 ) ) / 29.5 ) + 1 )
    );
    $islamic_day = $jd - $islamic_to_jd( $islamic_year, $islamic_month, 1 ) + 1;

    while ( $islamic_day < 1 && $islamic_month > 1 ) {
        $islamic_month--;
        $islamic_day = $jd - $islamic_to_jd( $islamic_year, $islamic_month, 1 ) + 1;
    }
    while ( $islamic_month < 12 && $islamic_day > 30 ) {
        $islamic_month++;
        $islamic_day = $jd - $islamic_to_jd( $islamic_year, $islamic_month, 1 ) + 1;
    }

    return array( $islamic_year, $islamic_month, (int) $islamic_day );
}

/**
 * Format an Islamic date using Umm al-Qura when PHP Intl is available.
 *
 * @param int $year  Gregorian year.
 * @param int $month Gregorian month.
 * @param int $day   Gregorian day.
 * @return string
 */
function shop_inspector_format_islamic_date( $year, $month, $day ) {
    if ( class_exists( 'IntlDateFormatter' ) ) {
        $formatter = new IntlDateFormatter(
            'en_US@calendar=islamic-umalqura',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'UTC',
            IntlDateFormatter::TRADITIONAL,
            'yyyy/MM/dd'
        );
        $timestamp = gmmktime( 0, 0, 0, $month, $day, $year );
        $formatted = $formatter->format( $timestamp );
        if ( false !== $formatted ) {
            return $formatted;
        }
    }

    $islamic = shop_inspector_gregorian_to_islamic( $year, $month, $day );
    return sprintf( '%04d/%02d/%02d', $islamic[0], $islamic[1], $islamic[2] );
}

function shop_inspector_get_default_date_calendar() {
    $locale = function_exists( 'determine_locale' )
        ? determine_locale()
        : ( function_exists( 'get_locale' ) ? get_locale() : 'en_US' );

    return 1 === preg_match( '/^fa(?:_|$)/', $locale ) ? 'jalali' : 'gregorian';
}

function shop_inspector_get_date_calendar() {
    $calendar = get_option( 'shop_inspector_date_calendar', false );
    $customized = '1' === get_option( 'shop_inspector_date_calendar_customized', '0' );
    if ( $customized && in_array( $calendar, array( 'gregorian', 'jalali', 'islamic' ), true ) ) {
        return $calendar;
    }

    if ( in_array( $calendar, array( 'jalali', 'islamic' ), true ) ) {
        return $calendar;
    }

    return shop_inspector_get_default_date_calendar();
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
    $calendar = shop_inspector_get_date_calendar();
    if ( 'jalali' === $calendar ) {
        $jalali = shop_inspector_gregorian_to_jalali( $year, $month, $day );
        $date   = sprintf( '%04d/%02d/%02d', $jalali[0], $jalali[1], $jalali[2] );
    } elseif ( 'islamic' === $calendar ) {
        $date = shop_inspector_format_islamic_date( $year, $month, $day );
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

add_action( 'init', function () {
    load_plugin_textdomain(
        'shop-inspector-for-woocommerce',
        false,
        dirname( plugin_basename( SHOP_INSPECTOR_FILE ) ) . '/languages'
    );
} );
