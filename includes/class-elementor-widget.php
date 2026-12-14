<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Shop_Inspector_Elementor_Product_Health_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'shop-inspector-product-health';
    }

    public function get_title() {
        return esc_html__( 'Shop Inspector Product Health', 'shop-inspector-for-woocommerce' );
    }

    public function get_icon() {
        return 'eicon-info-box';
    }

    public function get_categories() {
        return array( 'shop-inspector' );
    }

    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            array(
                'label' => esc_html__( 'Display settings', 'shop-inspector-for-woocommerce' ),
            )
        );

        $this->add_control(
            'product_id',
            array(
                'label'       => esc_html__( 'Custom product ID', 'shop-inspector-for-woocommerce' ),
                'type'        => \Elementor\Controls_Manager::NUMBER,
                'min'         => 1,
                'description' => esc_html__( 'Leave empty in product templates to use the current product.', 'shop-inspector-for-woocommerce' ),
            )
        );

        $this->add_control(
            'show_issues',
            array(
                'label'        => esc_html__( 'Show issues', 'shop-inspector-for-woocommerce' ),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => esc_html__( 'Yes', 'shop-inspector-for-woocommerce' ),
                'label_off'    => esc_html__( 'No', 'shop-inspector-for-woocommerce' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            )
        );

        $this->end_controls_section();
    }

    protected function render() {
        if ( ! function_exists( 'wc_get_product' ) ) {
            echo '<p>' . esc_html__( 'WooCommerce is not active.', 'shop-inspector-for-woocommerce' ) . '</p>';
            return;
        }

        $settings = $this->get_settings_for_display();
        $product_id = ! empty( $settings['product_id'] )
            ? absint( $settings['product_id'] )
            : absint( get_the_ID() );
        $product = $product_id ? wc_get_product( $product_id ) : false;
        $product_post = $product ? get_post( $product->get_id() ) : null;

        if (
            ! $product
            || 'publish' !== $product->get_status()
            || ! $product->is_visible()
            || ! $product_post
            || post_password_required( $product_post )
        ) {
            echo '<p>' . esc_html__( 'No product is available to display.', 'shop-inspector-for-woocommerce' ) . '</p>';
            return;
        }

        $report = ( new Shop_Inspector_Scanner() )->inspect_product_for_display( $product );
        if ( false === $report ) {
            return;
        }

        $status_class = 'good';
        if ( 'warning' === $report['status'] ) {
            $status_class = 'warning';
        } elseif ( 'bad' === $report['status'] ) {
            $status_class = 'bad';
        }

        ?>
        <div class="si-elementor-health si-elementor-health-<?php echo esc_attr( $status_class ); ?>" dir="<?php echo esc_attr( is_rtl() ? 'rtl' : 'ltr' ); ?>">
            <strong><?php echo esc_html( $report['score'] ); ?> / 100</strong>
            <?php if ( 'yes' === (string) ( $settings['show_issues'] ?? 'yes' ) ) : ?>
                <?php if ( empty( $report['issues'] ) ) : ?>
                    <span><?php echo esc_html__( 'No issues found.', 'shop-inspector-for-woocommerce' ); ?></span>
                <?php else : ?>
                    <ul>
                        <?php foreach ( $report['issues'] as $issue ) : ?>
                            <li><?php echo esc_html( $issue['label'] ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }
}
