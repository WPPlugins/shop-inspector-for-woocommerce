<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
class Shop_Inspector_Plugin {
    private static $instance = null;
    public static function instance() {
        if ( null === self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }
    public function run() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', array( $this, 'woocommerce_notice' ) );
            return;
        }
        Shop_Inspector_Admin::instance()->init();
        Shop_Inspector_Ajax::instance()->init();
        if ( did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' ) ) {
            Shop_Inspector_Elementor::init();
        } else {
            add_action( 'elementor/loaded', array( 'Shop_Inspector_Elementor', 'init' ) );
        }
    }
    public function woocommerce_notice() {
        if ( ! current_user_can( 'activate_plugins' ) ) { return; }
        echo '<div class="notice notice-warning"><p>' .
            esc_html__( 'To use Shop Inspector, install and activate WooCommerce first.', 'shop-inspector-for-woocommerce' ) .
            '</p></div>';
    }
}
