<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Shop_Inspector_Elementor {

    public static function init() {
        add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
        add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
    }

    public static function enqueue_assets() {
        wp_enqueue_style(
            'shop-inspector-elementor',
            SHOP_INSPECTOR_URL . 'assets/css/elementor.css',
            array(),
            SHOP_INSPECTOR_VERSION
        );
    }

    public static function register_category( $elements_manager ) {
        $elements_manager->add_category(
            'shop-inspector',
            array(
                'title' => esc_html__( 'Shop Inspector', 'shop-inspector-for-woocommerce' ),
                'icon'  => 'fa fa-shopping-bag',
            )
        );
    }

    public static function register_widget( $widgets_manager ) {
        if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
            return;
        }

        require_once SHOP_INSPECTOR_PATH . 'includes/class-elementor-widget.php';

        if ( method_exists( $widgets_manager, 'register' ) ) {
            $widgets_manager->register( new Shop_Inspector_Elementor_Product_Health_Widget() );
        } elseif ( method_exists( $widgets_manager, 'register_widget_type' ) ) {
            $widgets_manager->register_widget_type( new Shop_Inspector_Elementor_Product_Health_Widget() );
        }
    }
}
