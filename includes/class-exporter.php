<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
class Shop_Inspector_Exporter {
    public static function download_csv() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'Access denied', 'shop-inspector-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        check_admin_referer( 'shop_inspector_export_csv' );
        $rows = get_option( SHOP_INSPECTOR_OPTION_RESULTS, array() );
        if ( ! is_array( $rows ) ) {
            $rows = array();
        }
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        $filename_date = shop_inspector_format_datetime( current_time( 'mysql'), false );
        $filename_date = str_replace( '/', '-', $filename_date );
        header( 'Content-Disposition: attachment; filename=shop-inspector-report-' . $filename_date . '.csv' );
        $out = fopen( 'php://output', 'w' );
        // UTF-8 BOM for correct text display in Excel.
        echo "\xEF\xBB\xBF";
        fputcsv( $out, array(
            'ID',
            __( 'Product name', 'shop-inspector-for-woocommerce' ),
            'SKU',
            __( 'Health score', 'shop-inspector-for-woocommerce' ),
            __( 'Issues', 'shop-inspector-for-woocommerce' ),
            __( 'Edit link', 'shop-inspector-for-woocommerce' ),
        ) );
        foreach ( $rows as $row ) {
    if ( ! Shop_Inspector_Admin::is_valid_report_row( $row ) ) {
        continue;
    }
            $labels = array();
            $issues = isset( $row['issues'] ) && is_array( $row['issues'] ) ? $row['issues'] : array();
            foreach ( $issues as $issue ) {
                if ( is_array( $issue ) && isset( $issue['label'] ) && is_scalar( $issue['label'] ) ) {
                    $labels[] = (string) $issue['label'];
                }
            }
            $cells = array(
                isset( $row['id'] ) && is_scalar( $row['id'] ) ? $row['id'] : '',
                isset( $row['name'] ) && is_scalar( $row['name'] ) ? $row['name'] : '',
                isset( $row['sku'] ) && is_scalar( $row['sku'] ) ? $row['sku'] : '',
                isset( $row['score'] ) && is_scalar( $row['score'] ) ? $row['score'] : '',
                implode( ' | ', $labels ),
                isset( $row['edit_url'] ) && is_scalar( $row['edit_url'] ) ? $row['edit_url'] : '',
            );
            // جلوگیری از اجرای فرمول‌های ناخواسته هنگام باز کردن CSV در Excel.
            foreach ( $cells as &$cell ) {
                if ( is_string( $cell ) && preg_match( '/^(?:[\x00-\x1F\x7F-\x9F]|[\s]*[=+\-@])/', $cell ) ) {
                    $cell = "'" . $cell;
                }
            }
            unset( $cell );
            fputcsv( $out, $cells );
        }
        exit;
    }
}
