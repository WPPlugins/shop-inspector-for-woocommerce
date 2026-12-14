<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
class Shop_Inspector_Admin {
    private static $instance = null;
    public static function instance() {
        if ( null === self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }
    public function init() {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'admin_post_shop_inspector_export_csv', array( 'Shop_Inspector_Exporter', 'download_csv' ) );
        add_action( 'admin_post_shop_inspector_save_settings', array( $this, 'save_settings' ) );
    }

    /**
     * Static inline SVG icon set. Markup is fixed in code and takes no user input.
     */
    private static function icon( $name, $class = '' ) {
        static $paths = null;
        if ( null === $paths ) {
            $paths = array(
                'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.6"/><rect x="14" y="3" width="7" height="7" rx="1.6"/><rect x="3" y="14" width="7" height="7" rx="1.6"/><rect x="14" y="14" width="7" height="7" rx="1.6"/>',
                'help'      => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.3 1.8c-1.1 1.1-1.9 1.3-1.9 3.2M12 17h.01"/>',
                'settings'  => '<path d="M4 6h9M17 6h3M4 12h3M11 12h9M4 18h11M19 18h1"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>',
                'scan'      => '<path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><circle cx="11.5" cy="11.5" r="3.5"/><path d="M14.2 14.2L17 17"/>',
                'download'  => '<path d="M12 4v11M7.5 10.5L12 15l4.5-4.5M5 20h14"/>',
                'play'        => '<path d="M8 5l11 7-11 7V5z"/>',
                'shield'      => '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z"/><path d="M9 12l2.2 2.2L15 10"/>',
                'alertcircle' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5h.01"/>',
                'rows'      => '<rect x="3" y="4" width="18" height="4" rx="1.2"/><rect x="3" y="10" width="18" height="4" rx="1.2"/><rect x="3" y="16" width="18" height="4" rx="1.2"/>',
                'donate'    => '<path d="M12 21s-7-4.4-9-9.2C1 7 4.2 4 8 5.2c1.7.5 3 2 4 3.2 1-1.2 2.3-2.7 4-3.2C19.8 4 23 7 21 11.8 19 16.6 12 21 12 21z"/>',
                'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4 4"/>',
                'package'   => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
                'alert'     => '<path d="M12 4l9 16H3L12 4z"/><path d="M12 10v4M12 17h.01"/>',
                'check'     => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
                'gauge'     => '<path d="M4 17a8 8 0 1 1 16 0"/><path d="M12 17l4-5"/><circle cx="12" cy="17" r="1"/>',
                'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
                'prev'      => '<path d="M15 6l-6 6 6 6"/>',
                'next'      => '<path d="M9 6l6 6-6 6"/>',
                'external'  => '<path d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
                'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
                'store'     => '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0A2.7 2.7 0 0 0 20 9"/><path d="M5 12v8h14v-8M10 20v-4h4v4"/>',
                'tag'       => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="8.5" r="1"/>',
                'edit'      => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
                'save'      => '<path d="M5 4h11l3 3v13H5V4z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
            );
        }
        if ( ! isset( $paths[ $name ] ) ) {
            return '';
        }
        return '<svg class="si-ico ' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
    }

    /**
     * Allowed markup for the plugin's own inline SVG icons.
     */
    private static function svg_allowed_html() {
        return array(
            'svg'    => array(
                'class'           => true,
                'viewbox'         => true,
                'width'           => true,
                'height'          => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
                'aria-hidden'     => true,
                'focusable'       => true,
            ),
            'path'   => array( 'd' => true ),
            'circle' => array(
                'cx' => true,
                'cy' => true,
                'r'  => true,
            ),
            'rect'   => array(
                'x'      => true,
                'y'      => true,
                'width'  => true,
                'height' => true,
                'rx'     => true,
            ),
        );
    }

    /**
     * Print an inline SVG icon, filtered through wp_kses().
     */
    private static function render_icon( $name, $class = '' ) {
        echo wp_kses( self::icon( $name, $class ), self::svg_allowed_html() );
    }

    /**
     * Monochrome admin menu icon (fill only, so WordPress can recolor it).
     */
    private static function menu_icon() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M8.5 2a6.5 6.5 0 1 0 4.03 11.6l3.9 3.9a1.1 1.1 0 0 0 1.56-1.56l-3.9-3.9A6.5 6.5 0 0 0 8.5 2zm0 2a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9z"/><path fill="black" d="M5.8 8.7l.9-.9 1.2 1.2 2.6-2.7.9.9-3.5 3.6z"/></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode( $svg );
    }

    public function menu() {
        add_menu_page( __( 'Shop Inspector', 'shop-inspector-for-woocommerce' ), __( 'Shop Inspector', 'shop-inspector-for-woocommerce' ), 'manage_woocommerce', 'shop-inspector',
            array( $this, 'render' ), self::menu_icon(), 56 );
    }
    public function assets( $hook ) {
        if ( 'post.php' === $hook ) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display flags; no state is changed.
            $modal = isset( $_GET['shop_inspector_modal'] ) && is_string( $_GET['shop_inspector_modal'] )
                ? sanitize_text_field( wp_unslash( $_GET['shop_inspector_modal'] ) )
                : '';
            $action = isset( $_GET['action'] ) && is_string( $_GET['action'] )
                ? sanitize_key( wp_unslash( $_GET['action'] ) )
                : '';
            $post_id = isset( $_GET['post'] ) && is_string( $_GET['post'] )
                ? absint( wp_unslash( $_GET['post'] ) )
                : 0;
            // phpcs:enable WordPress.Security.NonceVerification.Recommended

            if (
                '1' === $modal &&
                'edit' === $action &&
                $post_id &&
                'product' === get_post_type( $post_id ) &&
                current_user_can( 'edit_post', $post_id )
            ) {
                $style = 'shop-inspector-product-editor-chrome';
                wp_register_style( $style, false, array(), SHOP_INSPECTOR_VERSION );
                wp_enqueue_style( $style );
                wp_add_inline_style( $style, 'html{margin-top:0!important;padding-top:0!important}#wpadminbar,#adminmenumain,#adminmenuback,#adminmenuwrap,#wpfooter,#screen-meta-links,#screen-meta{display:none!important}body.wp-admin #wpcontent{margin-left:0!important;margin-right:0!important}#wpbody{padding-top:0!important}' );
            }
            return;
        }

        if ( 'toplevel_page_shop-inspector' !== $hook ) { return; }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Tab selection only changes read-only admin content.
        $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] )
            ? sanitize_key( wp_unslash( $_GET['tab'] ) )
            : 'dashboard';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $stored_results = 'dashboard' === $tab
            ? get_option( SHOP_INSPECTOR_OPTION_RESULTS, array() )
            : array();

if ( ! is_array( $stored_results ) ) {
    $stored_results = array();
}

$results = array();

foreach ( $stored_results as $row ) {
    if ( self::is_valid_report_row( $row ) ) {
        $results[] = $row;
    }
}
        $css_path = SHOP_INSPECTOR_PATH . 'admin/assets/css/admin.css';
        $js_path  = SHOP_INSPECTOR_PATH . 'admin/assets/js/admin.js';

        $css_version = file_exists( $css_path ) ? (string) filemtime( $css_path ) : SHOP_INSPECTOR_VERSION;
        $js_version  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : SHOP_INSPECTOR_VERSION;

        wp_enqueue_style( 'shop-inspector-admin', SHOP_INSPECTOR_URL . 'admin/assets/css/admin.css', array(), $css_version );
        wp_enqueue_media();
        $script_dependencies = array();
        $donation_methods = Shop_Inspector_Donation::get_methods();
        if ( ! empty( $donation_methods['wallets'] ) ) {
            wp_enqueue_script(
                'shop-inspector-qrcode-generator',
                SHOP_INSPECTOR_URL . 'admin/assets/js/vendor/qrcode-generator.js',
                array(),
                SHOP_INSPECTOR_VERSION,
                true
            );
            $script_dependencies[] = 'shop-inspector-qrcode-generator';
        }
        wp_enqueue_script( 'shop-inspector-admin', SHOP_INSPECTOR_URL . 'admin/assets/js/admin.js', $script_dependencies, $js_version, true );
        wp_localize_script( 'shop-inspector-admin', 'ShopInspectorAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'shop_inspector_admin_nonce' ),
            'results' => $results,
            'locale'  => str_replace( '_', '-', get_user_locale() ),
            'userId'  => get_current_user_id(),
            'strings' => array(
                'tourTitle' => __( 'Welcome to Shop Inspector', 'shop-inspector-for-woocommerce' ),
                'tourIntro' => __( 'Take a quick tour to learn the main areas of the module.', 'shop-inspector-for-woocommerce' ),
                'tourNext' => __( 'Next', 'shop-inspector-for-woocommerce' ),
                'tourPrevious' => __( 'Previous', 'shop-inspector-for-woocommerce' ),
                'tourFinish' => __( 'Finish', 'shop-inspector-for-woocommerce' ),
                'tourSkip' => __( 'Skip tour', 'shop-inspector-for-woocommerce' ),
                'tourHelp' => __( 'Module guide', 'shop-inspector-for-woocommerce' ),
                'tourStep' => __( 'Step {current} of {total}', 'shop-inspector-for-woocommerce' ),
                'tourDashboardTitle' => __( 'Dashboard overview', 'shop-inspector-for-woocommerce' ),
                'tourDashboardText' => __( 'Use these tabs to switch between the dashboard and scan settings.', 'shop-inspector-for-woocommerce' ),
                'tourScanTitle' => __( 'Start a product scan', 'shop-inspector-for-woocommerce' ),
                'tourScanText' => __( 'Start a scan to inspect your WooCommerce products and build a quality report.', 'shop-inspector-for-woocommerce' ),
                'tourStatsTitle' => __( 'Store health summary', 'shop-inspector-for-woocommerce' ),
                'tourStatsText' => __( 'Review the average health score and the number of critical issues, warnings, and healthy products.', 'shop-inspector-for-woocommerce' ),
                'tourResultsTitle' => __( 'Issue details and filters', 'shop-inspector-for-woocommerce' ),
                'tourResultsText' => __( 'Search products, filter detected issues, review health scores, and open products to fix them.', 'shop-inspector-for-woocommerce' ),
                'tourReportsTitle' => __( 'Reports and scan status', 'shop-inspector-for-woocommerce' ),
                'tourReportsText' => __( 'Download the report and check when the latest scan was performed.', 'shop-inspector-for-woocommerce' ),

                'starting' => __( 'Preparing product scan...', 'shop-inspector-for-woocommerce' ),
                'progress' => __( 'Scanning products', 'shop-inspector-for-woocommerce' ),
                'done'     => __( 'Product scan completed.', 'shop-inspector-for-woocommerce' ),
                'error'    => __( 'An error occurred while scanning.', 'shop-inspector-for-woocommerce' ),
                'editProduct' => __( 'Edit product', 'shop-inspector-for-woocommerce' ),
                'editUnavailable' => __( 'Edit unavailable', 'shop-inspector-for-woocommerce' ),
                'noIssuesDetected' => __( 'No issues detected', 'shop-inspector-for-woocommerce' ),
                'noProductsMatch' => __( 'No products match the filter.', 'shop-inspector-for-woocommerce' ),
                'allIssues' => __( 'All issue types', 'shop-inspector-for-woocommerce' ),
                'previousPage' => __( 'Previous', 'shop-inspector-for-woocommerce' ),
                'nextPage' => __( 'Next', 'shop-inspector-for-woocommerce' ),
                'pageStatus' => __( 'Page {current} of {total}', 'shop-inspector-for-woocommerce' ),
                'resultCount' => __( '{count} products', 'shop-inspector-for-woocommerce' ),
                'editorTitle' => __( 'Edit product', 'shop-inspector-for-woocommerce' ),
                'editorClose' => __( 'Close', 'shop-inspector-for-woocommerce' ),
                'editorLoading' => __( 'Loading product editor...', 'shop-inspector-for-woocommerce' ),
                'expandRow' => __( 'Show fields to fix', 'shop-inspector-for-woocommerce' ),
                'collapseRow' => __( 'Hide edit fields', 'shop-inspector-for-woocommerce' ),
                'loadingEditFields' => __( 'Loading detected fields...', 'shop-inspector-for-woocommerce' ),
                'editFieldsError' => __( 'Could not load product fields.', 'shop-inspector-for-woocommerce' ),
                'noEditableFields' => __( 'No matching variation can be edited in this panel.', 'shop-inspector-for-woocommerce' ),
                'saveChanges' => __( 'Save changes', 'shop-inspector-for-woocommerce' ),
                'savingChanges' => __( 'Saving...', 'shop-inspector-for-woocommerce' ),
                'changesSaved' => __( 'Product changes saved.', 'shop-inspector-for-woocommerce' ),
                'chooseImage' => __( 'Choose image', 'shop-inspector-for-woocommerce' ),
                'mediaTitle' => __( 'Choose a product image', 'shop-inspector-for-woocommerce' ),
                'mediaButton' => __( 'Use this image', 'shop-inspector-for-woocommerce' ),
                'mediaUnavailable' => __( 'The media library is unavailable. Reload the page and try again.', 'shop-inspector-for-woocommerce' ),
                'inStock' => __( 'In stock', 'shop-inspector-for-woocommerce' ),
                'outOfStock' => __( 'Out of stock', 'shop-inspector-for-woocommerce' ),
                'onBackorder' => __( 'Available on backorder', 'shop-inspector-for-woocommerce' ),
                'weightSettings' => __( 'Open WooCommerce settings', 'shop-inspector-for-woocommerce' ),
                'retry' => __( 'Retry', 'shop-inspector-for-woocommerce' ),
            ),
        ) );
    }
    public function render() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Tab selection only changes read-only admin content.
        $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] )
            ? sanitize_key( wp_unslash( $_GET['tab'] ) )
            : 'dashboard';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $rows = get_option( SHOP_INSPECTOR_OPTION_RESULTS, array() );

if ( ! is_array( $rows ) ) {
    $rows = array();
}

$valid_rows = array();

foreach ( $rows as $row ) {
    if ( self::is_valid_report_row( $row ) ) {
        $valid_rows[] = $row;
    }
}

$rows = $valid_rows;
$total = count( $rows );
        $meta  = get_option( SHOP_INSPECTOR_OPTION_META, array() );
        $meta  = is_array( $meta ) ? $meta : array();

        $count_bad     = 0;
        $count_warning = 0;
        $count_good    = 0;
        $score_sum     = 0.0;
        foreach ( $rows as $row ) {
            if ( 'bad' === $row['status'] ) {
                $count_bad++;
            } elseif ( 'warning' === $row['status'] ) {
                $count_warning++;
            } else {
                $count_good++;
            }
            $score_sum += (float) $row['score'];
        }
        $average_score = $total ? (int) round( $score_sum / $total ) : null;
        $percent_of    = function ( $count ) use ( $total ) {
            return $total ? (int) round( $count * 100 / $total ) : 0;
        };
        $stat_cards    = array(
            array( 'bad', 'alertcircle', __( 'Critical issues', 'shop-inspector-for-woocommerce' ), $count_bad ),
            array( 'warning', 'alert', __( 'Warnings', 'shop-inspector-for-woocommerce' ), $count_warning ),
            array( 'good', 'check', __( 'Healthy products', 'shop-inspector-for-woocommerce' ), $count_good ),
        );
        $last_scan     = isset( $meta['last_scan'] ) && is_string( $meta['last_scan'] )
            ? shop_inspector_format_datetime( $meta['last_scan'] )
            : '—';
        $settings_url  = admin_url( 'admin.php?page=shop-inspector&tab=settings' );
        $csv_url       = wp_nonce_url( admin_url( 'admin-post.php?action=shop_inspector_export_csv' ), 'shop_inspector_export_csv' );

        $wc_version    = defined( 'WC_VERSION' ) ? (string) WC_VERSION : '';
        ?>
        <div class="wrap si-wrap" dir="<?php echo esc_attr( is_rtl() ? 'rtl' : 'ltr' ); ?>">
            <header class="si-topbar">
                <div class="si-brand">
                    <span class="si-brand-mark si-mascot-avatar" aria-hidden="true"></span>
                    <div class="si-brand-text">
                        <h1><?php echo esc_html__( 'Shop Inspector', 'shop-inspector-for-woocommerce' ); ?></h1>
                        <p><?php echo esc_html__( 'WooCommerce product quality inspector', 'shop-inspector-for-woocommerce' ); ?></p>
                    </div>
                </div>
                <div class="si-topbar-actions">
                    <nav class="si-tabs" aria-label="<?php echo esc_attr__( 'Shop Inspector sections', 'shop-inspector-for-woocommerce' ); ?>">
                    <a class="<?php echo 'dashboard' === $tab ? 'active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=shop-inspector' ) ); ?>"<?php echo 'dashboard' === $tab ? ' aria-current="page"' : ''; ?>><?php self::render_icon( 'dashboard' ); ?><?php echo esc_html__( 'Dashboard', 'shop-inspector-for-woocommerce' ); ?></a>
                    <a class="<?php echo 'settings' === $tab ? 'active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=shop-inspector&tab=settings' ) ); ?>"<?php echo 'settings' === $tab ? ' aria-current="page"' : ''; ?>><?php self::render_icon( 'settings' ); ?><?php echo esc_html__( 'Settings', 'shop-inspector-for-woocommerce' ); ?></a>
                    <?php if ( 'dashboard' === $tab ) : ?>
                    <button type="button" class="si-tour-launcher" id="si-tour-launcher" aria-haspopup="dialog"><?php self::render_icon( 'help' ); ?><?php echo esc_html__( 'Module guide', 'shop-inspector-for-woocommerce' ); ?></button>
                    <?php endif; ?>
                    </nav>
                    <a class="si-donate-button" href="<?php echo esc_url( admin_url( 'admin.php?page=shop-inspector&tab=donate' ) ); ?>">
                        <?php self::render_icon( 'donate' ); ?>
                        <?php echo esc_html__( 'Donate to the project', 'shop-inspector-for-woocommerce' ); ?>
                    </a>
                </div>
                <span class="si-header-mascot" aria-hidden="true"></span>
            </header>
            <?php if ( 'dashboard' === $tab ) : ?>
            <div class="si-tour-overlay" id="si-tour-overlay" hidden>
                <div class="si-tour-card" role="dialog" aria-modal="true" aria-labelledby="si-tour-title" aria-describedby="si-tour-description">
                    <button type="button" class="si-tour-close" id="si-tour-close" aria-label="<?php echo esc_attr__( 'Close', 'shop-inspector-for-woocommerce' ); ?>">&times;</button>
                    <span class="si-tour-count" id="si-tour-count"></span>
                    <h2 id="si-tour-title"></h2><p id="si-tour-description"></p>
                    <div class="si-tour-progress"><span id="si-tour-progress"></span></div>
                    <div class="si-tour-actions"><button type="button" class="button" id="si-tour-prev"></button><button type="button" class="button button-primary" id="si-tour-next"></button></div>
                    <button type="button" class="si-tour-skip" id="si-tour-skip"></button>
                </div>
            </div>
            <?php endif; ?>
            <?php if ( 'settings' === $tab ) : ?>
                <?php $this->render_settings(); ?>
            <?php elseif ( 'donate' === $tab ) : ?>
                <?php $this->render_donation_page(); ?>
            <?php else : ?>
            <section class="si-hero">
                <div class="si-hero-copy">
                    <h2><?php echo esc_html__( 'Check your store quality!', 'shop-inspector-for-woocommerce' ); ?></h2>
                    <p><?php echo esc_html__( 'Scan your products to find missing data, pricing and content problems, and fix them right from this page.', 'shop-inspector-for-woocommerce' ); ?></p>
                    <div class="si-hero-actions">
                        <button type="button" class="button si-button si-scan-cta" id="si-start-scan"><?php self::render_icon( 'play' ); ?><?php echo esc_html__( 'Start new scan', 'shop-inspector-for-woocommerce' ); ?></button>
                    </div>
                    <div class="si-progress-wrap" id="si-progress-wrap" hidden><div class="si-progress-track"><span id="si-progress-bar"></span></div><p id="si-progress-text"><?php echo esc_html__( 'Preparing...', 'shop-inspector-for-woocommerce' ); ?></p></div>
                </div>
                <span class="si-hero-mascot" aria-hidden="true"></span>
            </section>
            <section class="si-stats" aria-label="<?php echo esc_attr__( 'Report summary', 'shop-inspector-for-woocommerce' ); ?>">
                <div class="si-stat si-stat-ring">
                    <div class="si-stat-ring-text">
                        <span class="si-stat-label"><?php echo esc_html__( 'Average health score', 'shop-inspector-for-woocommerce' ); ?></span>
                        <strong class="si-stat-state"><?php echo esc_html( $total ? __( 'Scan completed', 'shop-inspector-for-woocommerce' ) : __( 'Not scanned yet', 'shop-inspector-for-woocommerce' ) ); ?></strong>
                        <small><?php echo esc_html( number_format_i18n( $total ) ); ?> <?php echo esc_html__( 'products scanned', 'shop-inspector-for-woocommerce' ); ?></small>
                    </div>
                    <div class="si-ring" style="--si-p: <?php echo absint( null === $average_score ? 0 : $average_score ); ?>"><span><?php echo null === $average_score ? '—' : esc_html( number_format_i18n( $average_score ) . '%' ); ?></span></div>
                </div>
                <?php foreach ( $stat_cards as $stat ) : ?>
                <div class="si-stat si-stat-<?php echo esc_attr( $stat[0] ); ?>">
                    <div class="si-stat-head">
                        <span class="si-stat-icon"><?php self::render_icon( $stat[1] ); ?></span>
                        <div><strong class="si-stat-number"><?php echo esc_html( number_format_i18n( $stat[3] ) ); ?></strong><span class="si-stat-label"><?php echo esc_html( $stat[2] ); ?></span></div>
                    </div>
                    <div class="si-stat-meter"><span class="si-stat-percent"><?php echo esc_html( number_format_i18n( $percent_of( $stat[3] ) ) ); ?>%</span><span class="si-stat-bar"><i style="width: <?php echo absint( $percent_of( $stat[3] ) ); ?>%"></i></span></div>
                </div>
                <?php endforeach; ?>
            </section>
            <div class="si-layout">
            <section class="si-panel">
                <div class="si-panel-top">
                    <div class="si-panel-title">
                        <h2><?php echo esc_html__( 'Issue details', 'shop-inspector-for-woocommerce' ); ?></h2>
                    </div>
                </div>
                <div class="si-filters">
                    <div class="si-search-box">
                        <?php self::render_icon( 'search' ); ?>
                        <input type="search" id="si-search" placeholder="<?php echo esc_attr__( 'Search product name...', 'shop-inspector-for-woocommerce' ); ?>" />
                    </div>
                    <select id="si-issue-filter" aria-label="<?php echo esc_attr__( 'Filter by detected issue', 'shop-inspector-for-woocommerce' ); ?>">
                        <option value="all"><?php echo esc_html__( 'All issue types', 'shop-inspector-for-woocommerce' ); ?></option>
                    </select>
                    <div class="si-page-size-box" title="<?php echo esc_attr__( 'Rows per page', 'shop-inspector-for-woocommerce' ); ?>">
                        <?php self::render_icon( 'rows' ); ?>
                        <label for="si-page-size" class="si-sr"><?php echo esc_html__( 'Rows per page', 'shop-inspector-for-woocommerce' ); ?></label>
                        <select id="si-page-size" aria-label="<?php echo esc_attr__( 'Rows per page', 'shop-inspector-for-woocommerce' ); ?>">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                <div class="si-table-wrap"><table class="widefat striped si-table"><thead><tr><th><?php echo esc_html__( 'Product', 'shop-inspector-for-woocommerce' ); ?></th><th>SKU</th><th><?php echo esc_html__( 'Health score', 'shop-inspector-for-woocommerce' ); ?></th><th><?php echo esc_html__( 'Issues found', 'shop-inspector-for-woocommerce' ); ?></th><th><?php echo esc_html__( 'Action', 'shop-inspector-for-woocommerce' ); ?></th></tr></thead>
                <tbody id="si-results-body">
                <?php if ( $rows ) : foreach ( array_slice( $rows, 0, 10 ) as $row ) : ?>
                    <tr data-status="<?php echo esc_attr( $row['status'] ); ?>">
                        <td><strong><?php echo esc_html( $row['name'] ); ?></strong><small>#<?php echo esc_html( $row['id'] ); ?></small></td>
                        <td><?php echo esc_html( $row['sku'] ? $row['sku'] : '—' ); ?></td>
                        <td><span class="si-score <?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( $row['score'] ); ?>/100</span></td>
                        <td><?php if ( $row['issues'] ) : foreach ( wp_list_pluck( $row['issues'], 'label' ) as $issue_label ) : ?><span class="si-pill"><?php echo esc_html( $issue_label ); ?></span><?php endforeach; else : ?><span class="si-pill si-pill-none"><?php echo esc_html__( 'No issues detected', 'shop-inspector-for-woocommerce' ); ?></span><?php endif; ?></td>
                        <td><a class="si-edit-product" href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php echo esc_html__( 'Edit product', 'shop-inspector-for-woocommerce' ); ?></a></td>
                    </tr>
                <?php endforeach; else : ?><tr><td colspan="5" class="si-empty"><?php echo esc_html__( 'No report has been generated yet. Click "Start new scan" to begin.', 'shop-inspector-for-woocommerce' ); ?></td></tr><?php endif; ?>
                </tbody></table></div>
                <nav class="si-pagination" aria-label="<?php echo esc_attr__( 'Product report pages', 'shop-inspector-for-woocommerce' ); ?>">
                    <button type="button" class="button" id="si-prev-page" disabled><?php self::render_icon( 'prev', 'si-ico-dir' ); ?><?php echo esc_html__( 'Previous', 'shop-inspector-for-woocommerce' ); ?></button>
                    <span id="si-page-status" aria-live="polite"></span>
                    <button type="button" class="button" id="si-next-page" disabled><?php echo esc_html__( 'Next', 'shop-inspector-for-woocommerce' ); ?><?php self::render_icon( 'next', 'si-ico-dir' ); ?></button>
                </nav>
            </section>
            <aside class="si-side">
                <section class="si-side-panel">
                    <h3 class="si-side-head"><?php self::render_icon( 'download' ); ?><?php echo esc_html__( 'Report actions', 'shop-inspector-for-woocommerce' ); ?></h3>
                    <div class="si-side-body">
                        <?php if ( $total ) : ?><a class="button si-button" href="<?php echo esc_url( $csv_url ); ?>"><?php self::render_icon( 'download' ); ?><?php echo esc_html__( 'Download CSV report', 'shop-inspector-for-woocommerce' ); ?></a><?php else : ?><span class="si-side-hint"><?php echo esc_html__( 'Run a scan to download the report.', 'shop-inspector-for-woocommerce' ); ?></span><?php endif; ?>
                        <a class="button" href="<?php echo esc_url( $settings_url ); ?>"><?php self::render_icon( 'settings' ); ?><?php echo esc_html__( 'Scan settings', 'shop-inspector-for-woocommerce' ); ?></a>
                    </div>
                </section>
                <section class="si-side-status">
                    <h3><?php self::render_icon( 'shield' ); ?><?php echo esc_html__( 'Scan status', 'shop-inspector-for-woocommerce' ); ?></h3>
                    <strong class="<?php echo $total ? 'is-ok' : 'is-idle'; ?>"><?php echo esc_html( $total ? __( 'Report is ready', 'shop-inspector-for-woocommerce' ) : __( 'No report yet', 'shop-inspector-for-woocommerce' ) ); ?></strong>
                    <p><?php echo esc_html__( 'Last scan', 'shop-inspector-for-woocommerce' ); ?>: <bdi dir="ltr"><?php echo esc_html( $last_scan ); ?></bdi></p>
                    <p><?php echo esc_html__( 'Products in report', 'shop-inspector-for-woocommerce' ); ?>: <bdi><?php echo esc_html( number_format_i18n( $total ) ); ?></bdi></p>
                </section>
            </aside>
            </div>
            <?php endif; ?>
            <footer class="si-statusbar">
                <div class="si-statusbar-group">
                    <span class="si-statusbar-brand"><span class="si-mascot-avatar si-mascot-avatar-sm" aria-hidden="true"></span><span><?php echo esc_html__( 'Shop Inspector', 'shop-inspector-for-woocommerce' ); ?></span></span>
                    <span class="si-chip si-chip-soft"><?php self::render_icon( 'tag' ); ?><span><?php echo esc_html__( 'Version', 'shop-inspector-for-woocommerce' ); ?></span><bdi dir="ltr"><?php echo esc_html( SHOP_INSPECTOR_VERSION ); ?></bdi></span>
                </div>
                <div class="si-statusbar-group">
                    <span class="si-status-item"><?php self::render_icon( 'store' ); ?><span>WooCommerce</span><bdi dir="ltr"><?php echo '' !== $wc_version ? esc_html( $wc_version ) : '—'; ?></bdi></span>
                </div>
                <div class="si-statusbar-group si-statusbar-links">
                    <span><?php echo esc_html__( 'Developed by', 'shop-inspector-for-woocommerce' ); ?></span>
                    <a href="mailto:msoftdevg@outlook.com" target="_blank" rel="noopener noreferrer">Mahdi<?php self::render_icon( 'external' ); ?></a>
                    <a href="mailto:msoftdevg@outlook.com"><?php self::render_icon( 'mail' ); ?><?php echo esc_html__( 'Support', 'shop-inspector-for-woocommerce' ); ?></a>
                </div>
            </footer>
        </div>
        <?php
    }
    private function render_donation_page() {
        $methods = Shop_Inspector_Donation::get_methods();
        $wallets = isset( $methods['wallets'] ) && is_array( $methods['wallets'] ) ? $methods['wallets'] : array();
        $payment_url = isset( $methods['payment_url'] ) ? trim( $methods['payment_url'] ) : '';
        ?>
        <main class="si-donation-page">
            <section class="si-donation-hero">
                <div class="si-donation-copy">
                    <span class="si-donation-eyebrow"><?php echo esc_html__( 'A little donation goes a long way', 'shop-inspector-for-woocommerce' ); ?></span>
                    <h2><?php echo esc_html__( 'Help Shop Inspector grow', 'shop-inspector-for-woocommerce' ); ?></h2>
                    <p><?php echo esc_html__( 'Shop Inspector is built with care to make WooCommerce stores healthier. If it has saved you time or helped you improve your store, you can donate to its continued development.', 'shop-inspector-for-woocommerce' ); ?></p>
                    <p class="si-donation-thanks"><?php echo esc_html__( 'Every contribution, no matter the size, means a lot. Thank you for being part of this journey.', 'shop-inspector-for-woocommerce' ); ?></p>
                </div>
                <div class="si-donation-mascot-wrap">
                    <img class="si-donation-mascot" src="<?php echo esc_url( SHOP_INSPECTOR_URL . 'assets/images/donation-mascot.png' ); ?>" alt="<?php echo esc_attr__( 'A friendly Shop Inspector mascot holding a heart and magnifying glass', 'shop-inspector-for-woocommerce' ); ?>" />
                </div>
            </section>

            <section class="si-donation-methods">
                <div class="si-donation-section-heading">
                    <span class="si-donation-step">01</span>
                    <div>
                        <h3><?php echo esc_html__( 'Choose how to donate', 'shop-inspector-for-woocommerce' ); ?></h3>
                        <p><?php echo esc_html__( 'Select a cryptocurrency to see its wallet and QR code.', 'shop-inspector-for-woocommerce' ); ?></p>
                    </div>
                </div>
                <?php if ( $payment_url ) : ?>
                    <a class="si-donation-payment-link" href="<?php echo esc_url( $payment_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Continue to secure payment', 'shop-inspector-for-woocommerce' ); ?><?php self::render_icon( 'external' ); ?></a>
                <?php endif; ?>
                <?php if ( empty( $wallets ) && ! $payment_url ) : ?>
                    <p class="si-donation-unavailable"><?php echo esc_html__( 'Donation methods are not configured yet.', 'shop-inspector-for-woocommerce' ); ?></p>
                <?php elseif ( ! empty( $wallets ) ) : ?>
                    <label class="si-donation-select-label" for="si-donation-currency"><?php echo esc_html__( 'Cryptocurrency', 'shop-inspector-for-woocommerce' ); ?></label>
                    <select id="si-donation-currency" class="si-donation-select">
                        <?php foreach ( $wallets as $index => $wallet ) : ?>
                            <option value="<?php echo esc_attr( (string) $index ); ?>"><?php echo esc_html( $wallet['asset'] ); ?> — <?php echo esc_html( $wallet['network'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="si-donation-wallets">
                        <?php foreach ( $wallets as $index => $wallet ) : ?>
                            <section class="si-donation-crypto" data-si-donation-wallet="<?php echo esc_attr( (string) $index ); ?>"<?php echo 0 === $index ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr( $wallet['asset'] ); ?>">
                                <div class="si-donation-wallet-info">
                                    <span class="si-donation-network-label"><?php echo esc_html__( 'Selected network', 'shop-inspector-for-woocommerce' ); ?></span>
                                    <h4><?php echo esc_html( $wallet['asset'] ); ?></h4>
                                    <p><?php echo esc_html( sprintf( /* translators: %s: blockchain network name. */ __( 'Network: %s', 'shop-inspector-for-woocommerce' ), $wallet['network'] ) ); ?></p>
                                    <div class="si-donation-qr" data-si-donation-qr data-qr-value="<?php echo esc_attr( $wallet['address'] ); ?>" data-error-message="<?php echo esc_attr__( 'QR could not be generated; copy the address instead.', 'shop-inspector-for-woocommerce' ); ?>" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: cryptocurrency name. */ __( 'QR code for %s', 'shop-inspector-for-woocommerce' ), $wallet['asset'] ) ); ?>"></div>
                                </div>
                                <div class="si-donation-address-panel">
                                    <label><?php echo esc_html__( 'Wallet address', 'shop-inspector-for-woocommerce' ); ?></label>
                                    <code class="si-donation-address" dir="ltr"><?php echo esc_html( $wallet['address'] ); ?></code>
                                    <button class="si-donation-copy" type="button" data-si-copy-wallet data-copy-success="<?php echo esc_attr__( 'Address copied.', 'shop-inspector-for-woocommerce' ); ?>" data-copy-error="<?php echo esc_attr__( 'Could not copy. Please copy manually.', 'shop-inspector-for-woocommerce' ); ?>"><?php echo esc_html__( 'Copy wallet address', 'shop-inspector-for-woocommerce' ); ?></button>
                                    <p class="si-donation-copy-status" data-si-copy-status aria-live="polite"></p>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                    <p class="si-donation-warning"><?php echo esc_html__( 'Important: send only the selected cryptocurrency using the exact network shown above. Transfers on the wrong network may be lost.', 'shop-inspector-for-woocommerce' ); ?></p>
                <?php endif; ?>
                <p class="si-donation-note"><?php echo esc_html__( 'Donation is entirely optional and does not unlock paid features or change plugin functionality.', 'shop-inspector-for-woocommerce' ); ?></p>
            </section>
            <a class="si-donation-back" href="<?php echo esc_url( admin_url( 'admin.php?page=shop-inspector' ) ); ?>"><?php echo esc_html__( '← Back to dashboard', 'shop-inspector-for-woocommerce' ); ?></a>
        </main>
        <?php
    }

    private function render_settings() {
        $mode = get_option( 'shop_inspector_variation_check_mode', 'all' );
        $calendar = shop_inspector_get_date_calendar();
        $shipping_check = get_option( 'shop_inspector_shipping_class_check', 'auto' );

        if ( ! in_array( $shipping_check, array( 'auto', 'off' ), true ) ) {
            $shipping_check = 'auto';
        }
        if ( ! in_array( $mode, array( 'all', 'purchasable' ), true ) ) {
            $mode = 'all';
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- This read-only flag only displays a post-redirect notice.
        $saved = isset( $_GET['settings_saved'] ) &&
            is_string( $_GET['settings_saved'] ) &&
            '1' === sanitize_text_field( wp_unslash( $_GET['settings_saved'] ) );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        ?>
        <section class="si-panel">
            <h2><?php self::render_icon( 'settings' ); ?><?php echo esc_html__( 'Product Scan Settings', 'shop-inspector-for-woocommerce' ); ?></h2>
            <p><?php echo esc_html__( 'Choose how products are checked.', 'shop-inspector-for-woocommerce' ); ?></p>

            <?php if ( $saved ) : ?>
                <div class="notice notice-success inline">
                    <p><?php echo esc_html__( 'Settings saved successfully.', 'shop-inspector-for-woocommerce' ); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="shop_inspector_save_settings">
                <?php wp_nonce_field( 'shop_inspector_save_settings' ); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="si-date-calendar"><?php echo esc_html__( 'Date calendar', 'shop-inspector-for-woocommerce' ); ?></label>
                        </th>
                        <td>
                            <select name="date_calendar" id="si-date-calendar">
                                <option value="gregorian" <?php selected( $calendar, 'gregorian' ); ?>><?php echo esc_html__( 'Gregorian', 'shop-inspector-for-woocommerce' ); ?></option>
                                <option value="jalali" <?php selected( $calendar, 'jalali' ); ?>><?php echo esc_html__( 'Solar Hijri (Jalali)', 'shop-inspector-for-woocommerce' ); ?></option>
                                <option value="islamic" <?php selected( $calendar, 'islamic' ); ?>><?php echo esc_html__( 'Islamic Hijri (Lunar)', 'shop-inspector-for-woocommerce' ); ?></option>
                            </select>
                            <p class="description">
                                <?php echo esc_html__( 'Choose the calendar used for the latest scan date and CSV filenames. Site-local time is preserved.', 'shop-inspector-for-woocommerce' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="si-variation-check-mode"><?php echo esc_html__( 'Variation price check', 'shop-inspector-for-woocommerce' ); ?></label>
                        </th>
                        <td>
                            <select name="variation_check_mode" id="si-variation-check-mode">
                                <option value="all" <?php selected( $mode, 'all' ); ?>>
                                    <?php echo esc_html__( 'Check all variations', 'shop-inspector-for-woocommerce' ); ?>
                                </option>
                                <option value="purchasable" <?php selected( $mode, 'purchasable' ); ?>>
                                    <?php echo esc_html__( 'Check purchasable variations only', 'shop-inspector-for-woocommerce' ); ?>
                                </option>
                            </select>
                            <p class="description">
                                <?php echo esc_html__( 'The first option checks every variation. The second option checks only published, purchasable variations.', 'shop-inspector-for-woocommerce' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="si-shipping-class-check"><?php echo esc_html__( 'Shipping class check', 'shop-inspector-for-woocommerce' ); ?></label>
                        </th>
                        <td>
                            <select name="shipping_class_check" id="si-shipping-class-check">
                                <option value="auto" <?php selected( $shipping_check, 'auto' ); ?>><?php echo esc_html__( 'Only when the store has shipping classes', 'shop-inspector-for-woocommerce' ); ?></option>
                                <option value="off" <?php selected( $shipping_check, 'off' ); ?>><?php echo esc_html__( 'Disabled', 'shop-inspector-for-woocommerce' ); ?></option>
                            </select>
                            <p class="description">
                                <?php echo esc_html__( 'Products that need shipping are reported when they have no shipping class. Stores that have not created any shipping class are never affected.', 'shop-inspector-for-woocommerce' ); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button( __( 'Save settings', 'shop-inspector-for-woocommerce' ) ); ?>
            </form>
        </section>
        <?php
    }

    public function save_settings() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission.', 'shop-inspector-for-woocommerce' ), '', array( 'response' => 403 ) );
        }

        check_admin_referer( 'shop_inspector_save_settings' );

        $mode = isset( $_POST['variation_check_mode'] ) &&
            is_string( $_POST['variation_check_mode'] )
            ? sanitize_key( wp_unslash( $_POST['variation_check_mode'] ) )
            : 'all';
        $calendar = isset( $_POST['date_calendar'] ) &&
            is_string( $_POST['date_calendar'] )
            ? sanitize_key( wp_unslash( $_POST['date_calendar'] ) )
            : shop_inspector_get_default_date_calendar();
        $shipping_check = isset( $_POST['shipping_class_check'] ) &&
            is_string( $_POST['shipping_class_check'] )
            ? sanitize_key( wp_unslash( $_POST['shipping_class_check'] ) )
            : 'auto';

        if ( ! in_array( $shipping_check, array( 'auto', 'off' ), true ) ) {
            $shipping_check = 'auto';
        }
        if ( ! in_array( $mode, array( 'all', 'purchasable' ), true ) ) {
            $mode = 'all';
        }
        if ( ! in_array( $calendar, array( 'gregorian', 'jalali', 'islamic' ), true ) ) {
            $calendar = shop_inspector_get_default_date_calendar();
        }
        update_option( 'shop_inspector_variation_check_mode', $mode, false );
        update_option( 'shop_inspector_date_calendar', $calendar, false );
        update_option( 'shop_inspector_date_calendar_customized', '1', false );
        update_option( 'shop_inspector_shipping_class_check', $shipping_check, false );

        wp_safe_redirect(
            admin_url( 'admin.php?page=shop-inspector&tab=settings&settings_saved=1' )
        );
        exit;
    }

    /**
     * Validate and normalize a stored scan report row.
     */
    public static function is_valid_report_row( $row ) {
        if ( ! is_array( $row ) ) {
            return false;
        }

        $required = array( 'id', 'name', 'sku', 'type', 'edit_url', 'score', 'issues', 'status' );

        foreach ( $required as $key ) {
            if ( ! array_key_exists( $key, $row ) ) {
                return false;
            }
        }

        // Keep this contract identical to normalizeRow() in admin/assets/js/admin.js.
        $id    = self::to_finite_number( $row['id'] );
        $score = self::to_finite_number( $row['score'] );

        if (
            null === $id ||
            floor( $id ) !== $id ||
            $id < 1 ||
            $id > 9007199254740991 ||
            ! is_string( $row['name'] ) ||
            ! self::is_valid_sku( $row['sku'] ) ||
            ! is_string( $row['type'] ) ||
            ( null !== $row['edit_url'] && ! is_string( $row['edit_url'] ) ) ||
            null === $score ||
            $score < 0 ||
            $score > 100 ||
            ! in_array( $row['status'], array( 'good', 'warning', 'bad' ), true ) ||
            ! self::is_valid_issue_list( $row['issues'] )
        ) {
            return false;
        }

        $expected_status = $score >= 85
            ? 'good'
            : ( $score >= 60 ? 'warning' : 'bad' );

        if ( $row['status'] !== $expected_status ) {
            return false;
        }

        return true;
    }

    /**
     * Convert an int, finite float or plain decimal string to float; otherwise null.
     */
    private static function to_finite_number( $value ) {
        if ( is_int( $value ) ) {
            return (float) $value;
        }

        if ( is_float( $value ) ) {
            return is_finite( $value ) ? $value : null;
        }

        if (
            is_string( $value ) &&
            1 === preg_match( '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?$/D', $value )
        ) {
            $number = (float) $value;

            return is_finite( $number ) ? $number : null;
        }

        return null;
    }

    /**
     * SKU may be a string, a finite number or null.
     */
    private static function is_valid_sku( $sku ) {
        return null === $sku ||
            is_string( $sku ) ||
            is_int( $sku ) ||
            ( is_float( $sku ) && is_finite( $sku ) );
    }

    /**
     * Issues must be a list of arrays with code, label and weight.
     */
    private static function is_valid_issue_list( $issues ) {
        if ( ! is_array( $issues ) ) {
            return false;
        }

        $expected_key = 0;

        foreach ( $issues as $key => $issue ) {
            // An associative array would become a JSON object, which JavaScript rejects.
            if ( $key !== $expected_key ) {
                return false;
            }

            $expected_key++;

            if (
                ! is_array( $issue ) ||
                ! array_key_exists( 'code', $issue ) ||
                ! array_key_exists( 'label', $issue ) ||
                ! array_key_exists( 'weight', $issue ) ||
                ! is_string( $issue['code'] ) ||
                ! is_string( $issue['label'] )
            ) {
                return false;
            }

            $weight = self::to_finite_number( $issue['weight'] );

            if ( null === $weight || $weight < 0 ) {
                return false;
            }
        }

        return true;
    }
}
