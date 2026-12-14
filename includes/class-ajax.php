<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Shop_Inspector_Ajax {

    private static $instance = null;

    public static function instance() {

        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * ثبت مسیرهای AJAX.
     */
    public function init() {

        add_action( 'wp_ajax_shop_inspector_scan_start', array( $this, 'scan_start' ) );
        add_action( 'wp_ajax_shop_inspector_scan_batch', array( $this, 'scan_batch' ) );
        add_action( 'wp_ajax_shop_inspector_scan_abort', array( $this, 'scan_abort' ) );
        add_action( 'wp_ajax_shop_inspector_get_product_edit_fields', array( $this, 'get_product_edit_fields' ) );
        add_action( 'wp_ajax_shop_inspector_save_product_fields', array( $this, 'save_product_fields' ) );
    }

    public function get_product_edit_fields() {
        check_ajax_referer( 'shop_inspector_admin_nonce', 'nonce' );

        $context = $this->get_product_edit_context();

        if ( is_wp_error( $context ) ) {
            wp_send_json_error(
                array( 'message' => $context->get_error_message() ),
                403
            );
        }

        $product = $context['product'];
        $inspection = $context['inspection'];
        $issue_codes = wp_list_pluck( $inspection['issues'], 'code' );
        $fields = array();

        if ( in_array( 'image', $issue_codes, true ) ) {
            $image_id = $product->get_image_id();
            $fields['image'] = array(
                'label' => __( 'Featured image', 'shop-inspector-for-woocommerce' ),
                'id'    => $image_id,
                'url'   => $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '',
            );
        }

        if ( in_array( 'price', $issue_codes, true ) ) {
            $fields['price'] = array(
                'label'         => __( 'Price', 'shop-inspector-for-woocommerce' ),
                'regular_label' => __( 'Regular price', 'shop-inspector-for-woocommerce' ),
                'sale_label'    => __( 'Sale price', 'shop-inspector-for-woocommerce' ),
                'regular_price' => $product->get_regular_price(),
                'sale_price'    => $product->get_sale_price(),
            );
        }

        if ( in_array( 'variation_price', $issue_codes, true ) ) {
            $fields['variation_prices'] = array(
                'label'         => __( 'Variation prices', 'shop-inspector-for-woocommerce' ),
                'regular_label' => __( 'Regular price', 'shop-inspector-for-woocommerce' ),
                'sale_label'    => __( 'Sale price', 'shop-inspector-for-woocommerce' ),
                'items'         => $this->get_invalid_variations( $product, 'price' ),
            );
        }

        if ( in_array( 'weight', $issue_codes, true ) ) {
            if ( $product->is_type( 'variable' ) ) {
                $fields['variation_weights'] = array(
                    'label' => __( 'Variation weights', 'shop-inspector-for-woocommerce' ),
                    'unit'  => get_option( 'woocommerce_weight_unit', 'kg' ),
                    'items' => $this->get_invalid_variations( $product, 'weight' ),
                );
            } else {
                $fields['weight'] = array(
                    'label' => __( 'Shipping weight', 'shop-inspector-for-woocommerce' ),
                    'unit'  => get_option( 'woocommerce_weight_unit', 'kg' ),
                    'value' => $product->get_weight(),
                );
            }
        }

        if ( in_array( 'weight_unit', $issue_codes, true ) ) {
            $fields['weight_unit'] = array(
                'label'      => __( 'Weight unit', 'shop-inspector-for-woocommerce' ),
                'unit'       => get_option( 'woocommerce_weight_unit', 'kg' ),
                'message'    => __( 'This is a store-wide WooCommerce setting, not a product field.', 'shop-inspector-for-woocommerce' ),
                'settings_url' => admin_url( 'admin.php?page=wc-settings&tab=products' ),
            );
        }

        foreach ( array( 'short_description', 'description', 'sku' ) as $field ) {
            if ( ! in_array( $field, $issue_codes, true ) ) {
                continue;
            }

            if ( 'short_description' === $field ) {
                $fields[ $field ] = array(
                    'label' => __( 'Short description', 'shop-inspector-for-woocommerce' ),
                    'value' => $product->get_short_description(),
                );
            } elseif ( 'description' === $field ) {
                $fields[ $field ] = array(
                    'label' => __( 'Description', 'shop-inspector-for-woocommerce' ),
                    'value' => $product->get_description(),
                );
            } else {
                $fields[ $field ] = array(
                    'label' => __( 'SKU', 'shop-inspector-for-woocommerce' ),
                    'value' => $product->get_sku(),
                );
            }
        }

        if ( in_array( 'category', $issue_codes, true ) ) {
            $terms = get_terms(
                array(
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => false,
                    'orderby'    => 'name',
                    'order'      => 'ASC',
                )
            );

            if ( is_wp_error( $terms ) ) {
                wp_send_json_error(
                    array( 'message' => __( 'Product categories could not be loaded.', 'shop-inspector-for-woocommerce' ) ),
                    500
                );
            }

            $fields['category'] = array(
                'label'        => __( 'Categories', 'shop-inspector-for-woocommerce' ),
                'selected_ids' => $product->get_category_ids(),
                'terms'        => array_map(
                    static function ( $term ) {
                        return array(
                            'id'   => (int) $term->term_id,
                            'name' => $term->name,
                        );
                    },
                    $terms
                ),
            );
        }

        if ( in_array( 'shipping_class', $issue_codes, true ) ) {
            $shipping_classes = get_terms(
                array(
                    'taxonomy'   => 'product_shipping_class',
                    'hide_empty' => false,
                    'orderby'    => 'name',
                    'order'      => 'ASC',
                )
            );

            if ( is_wp_error( $shipping_classes ) ) {
                wp_send_json_error(
                    array( 'message' => __( 'Shipping classes could not be loaded.', 'shop-inspector-for-woocommerce' ) ),
                    500
                );
            }

            $fields['shipping_class'] = array(
                'label'       => __( 'Shipping class', 'shop-inspector-for-woocommerce' ),
                'none_label'  => __( 'No shipping class', 'shop-inspector-for-woocommerce' ),
                'selected_id' => (int) $product->get_shipping_class_id(),
                'terms'       => array_map(
                    static function ( $term ) {
                        return array(
                            'id'   => (int) $term->term_id,
                            'name' => $term->name,
                        );
                    },
                    $shipping_classes
                ),
            );
        }

        if ( in_array( 'stock', $issue_codes, true ) ) {
            $fields['stock'] = array(
                'label'          => __( 'Stock', 'shop-inspector-for-woocommerce' ),
                'manages_stock'  => $product->managing_stock(),
                'quantity'       => $product->get_stock_quantity(),
                'status'         => $product->get_stock_status(),
                'is_variable'    => $product->is_type( 'variable' ),
                'quantity_label' => __( 'Stock quantity', 'shop-inspector-for-woocommerce' ),
                'status_label'   => __( 'Stock status', 'shop-inspector-for-woocommerce' ),
                'items'          => $product->is_type( 'variable' )
                    ? $this->get_invalid_variations( $product, 'stock' )
                    : array(),
            );
        }

        wp_send_json_success(
            array(
                'product_id'  => $product->get_id(),
                'issue_codes' => $issue_codes,
                'edit_url'    => get_edit_post_link( $product->get_id(), 'raw' ),
                'fields'      => $fields,
            )
        );
    }

    public function save_product_fields() {
        check_ajax_referer( 'shop_inspector_admin_nonce', 'nonce' );

        $context = $this->get_product_edit_context();

        if ( is_wp_error( $context ) ) {
            wp_send_json_error(
                array( 'message' => $context->get_error_message() ),
                403
            );
        }

        if (
            ! isset( $_POST['fields'] ) ||
            ! is_string( $_POST['fields'] )
        ) {
            wp_send_json_error(
                array( 'message' => __( 'The product changes are invalid.', 'shop-inspector-for-woocommerce' ) ),
                400
            );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded and validated against an allowlist; rich descriptions are sanitized field-by-field.
        $raw_fields = json_decode( wp_unslash( $_POST['fields'] ), true );

        if ( ! is_array( $raw_fields ) || empty( $raw_fields ) ) {
            wp_send_json_error(
                array( 'message' => __( 'No product changes were submitted.', 'shop-inspector-for-woocommerce' ) ),
                400
            );
        }

        $product = $context['product'];
        $inspection = $context['inspection'];
        $clean_fields = $this->validate_product_edit_fields( $product, $inspection, $raw_fields );

        if ( is_wp_error( $clean_fields ) ) {
            wp_send_json_error(
                array( 'message' => $clean_fields->get_error_message() ),
                400
            );
        }

        try {
            if ( isset( $clean_fields['image_id'] ) ) {
                $product->set_image_id( $clean_fields['image_id'] );
            }
            if ( isset( $clean_fields['regular_price'] ) ) {
                $product->set_regular_price( $clean_fields['regular_price'] );
            }
            if ( isset( $clean_fields['sale_price'] ) ) {
                $product->set_sale_price( $clean_fields['sale_price'] );
            }
            if ( isset( $clean_fields['weight'] ) ) {
                $product->set_weight( $clean_fields['weight'] );
            }
            if ( isset( $clean_fields['short_description'] ) ) {
                $product->set_short_description( $clean_fields['short_description'] );
            }
            if ( isset( $clean_fields['description'] ) ) {
                $product->set_description( $clean_fields['description'] );
            }
            if ( isset( $clean_fields['sku'] ) ) {
                $product->set_sku( $clean_fields['sku'] );
            }
            if ( isset( $clean_fields['category_ids'] ) ) {
                $product->set_category_ids( $clean_fields['category_ids'] );
            }
            if ( isset( $clean_fields['shipping_class_id'] ) ) {
                $product->set_shipping_class_id( $clean_fields['shipping_class_id'] );
            }
            if ( isset( $clean_fields['stock_quantity'] ) ) {
                $product->set_stock_quantity( $clean_fields['stock_quantity'] );
            } elseif ( isset( $clean_fields['stock_status'] ) ) {
                $product->set_stock_status( $clean_fields['stock_status'] );
            }

            if ( isset( $clean_fields['variation_prices'] ) ) {
                foreach ( $clean_fields['variation_prices'] as $variation_data ) {
                    if ( isset( $variation_data['regular_price'] ) ) {
                        $variation_data['product']->set_regular_price( $variation_data['regular_price'] );
                    }
                    if ( isset( $variation_data['sale_price'] ) ) {
                        $variation_data['product']->set_sale_price( $variation_data['sale_price'] );
                    }
                    $variation_data['product']->save();
                }
            }

            if ( isset( $clean_fields['variation_weights'] ) ) {
                foreach ( $clean_fields['variation_weights'] as $variation_data ) {
                    $variation_data['product']->set_weight( $variation_data['weight'] );
                    $variation_data['product']->save();
                }
            }

            if ( isset( $clean_fields['variation_stock'] ) ) {
                foreach ( $clean_fields['variation_stock'] as $variation_data ) {
                    if ( isset( $variation_data['stock_quantity'] ) ) {
                        $variation_data['product']->set_stock_quantity( $variation_data['stock_quantity'] );
                    } else {
                        $variation_data['product']->set_stock_status( $variation_data['stock_status'] );
                    }
                    $variation_data['product']->save();
                }
            }

            if ( array_diff( array_keys( $clean_fields ), array( 'variation_prices', 'variation_weights', 'variation_stock' ) ) ) {
                $product->save();
            }
        } catch ( WC_Data_Exception $error ) {
            wp_send_json_error(
                array( 'message' => $error->getMessage() ),
                400
            );
        }

        wc_delete_product_transients( $product->get_id() );
        $scanner = new Shop_Inspector_Scanner();
        $updated_row = $scanner->inspect_product_by_id( $product->get_id() );

        if ( is_wp_error( $updated_row ) ) {
            wp_send_json_error(
                array( 'message' => __( 'The product was saved, but its report could not be refreshed. Run the scan again.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        $report_result = $this->update_saved_report( $updated_row );

        if ( is_wp_error( $report_result ) ) {
            wp_send_json_error(
                array( 'message' => __( 'The product was saved, but its report could not be saved. Run the scan again.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        wp_send_json_success(
            array(
                'row' => $updated_row,
                'message' => __( 'Product changes saved.', 'shop-inspector-for-woocommerce' ),
            )
        );
    }

    private function get_product_edit_context() {

        check_ajax_referer( 'shop_inspector_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return new WP_Error( 'shop_inspector_edit_forbidden', __( 'You do not have permission to edit products.', 'shop-inspector-for-woocommerce' ) );
        }

        if (
            ! isset( $_POST['product_id'] ) ||
            ! is_string( $_POST['product_id'] )
        ) {
            return new WP_Error( 'shop_inspector_invalid_product_id', __( 'The product ID is invalid.', 'shop-inspector-for-woocommerce' ) );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The value is sanitized next and rejected if sanitization changes it; the following regex allows only a canonical positive integer.
        $unslashed_product_id = wp_unslash( $_POST['product_id'] );
        $product_id_input = sanitize_text_field( $unslashed_product_id );

        if (
            $product_id_input !== $unslashed_product_id ||
            ! preg_match( '/^[1-9][0-9]*$/D', $product_id_input )
        ) {
            return new WP_Error( 'shop_inspector_invalid_product_id', __( 'The product ID is invalid.', 'shop-inspector-for-woocommerce' ) );
        }

        $product_id = absint( $product_id_input );
        $product = wc_get_product( $product_id );

        if ( ! $product || ! current_user_can( 'edit_post', $product_id ) ) {
            return new WP_Error( 'shop_inspector_edit_forbidden', __( 'You cannot edit this product.', 'shop-inspector-for-woocommerce' ) );
        }

        $scanner = new Shop_Inspector_Scanner();
        $inspection = $scanner->inspect_product_by_id( $product_id );

        if ( is_wp_error( $inspection ) ) {
            return $inspection;
        }

        return array(
            'product'    => $product,
            'inspection' => $inspection,
        );
    }

    private function get_invalid_variations( $product, $issue_type ) {

        $items = array();

        if ( ! $product->is_type( 'variable' ) ) {
            return $items;
        }

        $mode = get_option( 'shop_inspector_variation_check_mode', 'all' );

        foreach ( $product->get_children() as $variation_id ) {
            $variation = wc_get_product( $variation_id );

            if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
                continue;
            }

            if ( 'price' === $issue_type ) {
                if (
                    'purchasable' === $mode &&
                    (
                        'publish' !== $variation->get_status() ||
                        ( ! $variation->is_in_stock() && ! $variation->backorders_allowed() )
                    )
                ) {
                    continue;
                }

                $price = $variation->get_price();
                if ( '' !== (string) $price && is_numeric( $price ) ) {
                    continue;
                }
            } elseif (
                'weight' === $issue_type &&
                ( ! $variation->needs_shipping() || $this->has_valid_weight( $variation ) )
            ) {
                continue;
            } elseif ( 'stock' === $issue_type && $variation->is_in_stock() ) {
                continue;
            }

            $items[] = array(
                'id'            => $variation->get_id(),
                'name'          => $variation->get_name(),
                'regular_price' => $variation->get_regular_price(),
                'sale_price'    => $variation->get_sale_price(),
                'weight'        => $variation->get_weight(),
                'manages_stock' => $variation->managing_stock(),
                'stock_quantity' => $variation->get_stock_quantity(),
                'stock_status'  => $variation->get_stock_status(),
            );
        }

        return $items;
    }

    private function has_valid_weight( $product ) {

        $weight = $product->get_weight();

        return is_numeric( $weight ) &&
            is_finite( (float) $weight ) &&
            (float) $weight > 0;
    }

    private function validate_product_edit_fields( $product, $inspection, $fields ) {

        $issue_codes = wp_list_pluck( $inspection['issues'], 'code' );
        $allowed = array();

        if ( in_array( 'image', $issue_codes, true ) ) {
            $allowed[] = 'image_id';
        }
        if ( in_array( 'price', $issue_codes, true ) ) {
            $allowed = array_merge( $allowed, array( 'regular_price', 'sale_price' ) );
        }
        if ( in_array( 'variation_price', $issue_codes, true ) ) {
            $allowed[] = 'variation_prices';
        }
        if ( in_array( 'weight', $issue_codes, true ) ) {
            $allowed[] = $product->is_type( 'variable' ) ? 'variation_weights' : 'weight';
        }
        if ( in_array( 'short_description', $issue_codes, true ) ) {
            $allowed[] = 'short_description';
        }
        if ( in_array( 'description', $issue_codes, true ) ) {
            $allowed[] = 'description';
        }
        if ( in_array( 'sku', $issue_codes, true ) ) {
            $allowed[] = 'sku';
        }
        if ( in_array( 'category', $issue_codes, true ) ) {
            $allowed[] = 'category_ids';
        }
        if ( in_array( 'shipping_class', $issue_codes, true ) ) {
            $allowed[] = 'shipping_class_id';
        }
        if ( in_array( 'stock', $issue_codes, true ) ) {
            $allowed[] = $product->is_type( 'variable' ) && $this->get_invalid_variations( $product, 'stock' )
                ? 'variation_stock'
                : ( $product->managing_stock() ? 'stock_quantity' : 'stock_status' );
        }

        if ( array_diff( array_keys( $fields ), $allowed ) ) {
            return new WP_Error( 'shop_inspector_invalid_edit_field', __( 'One or more submitted fields cannot be edited here.', 'shop-inspector-for-woocommerce' ) );
        }

        $clean = array();

        if ( isset( $fields['image_id'] ) ) {
            $image_id = is_string( $fields['image_id'] ) && preg_match( '/^[1-9][0-9]*$/D', $fields['image_id'] )
                ? absint( $fields['image_id'] )
                : 0;
            if ( ! $image_id || ! wp_attachment_is_image( $image_id ) || ! current_user_can( 'edit_post', $image_id ) ) {
                return new WP_Error( 'shop_inspector_invalid_product_image', __( 'Select a valid product image.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['image_id'] = $image_id;
        }

        if ( array_key_exists( 'regular_price', $fields ) ) {
            $regular_price = $this->normalize_decimal( $fields['regular_price'], true );
            if ( is_wp_error( $regular_price ) ) {
                return new WP_Error( 'shop_inspector_invalid_product_price', __( 'Enter a valid non-negative product price.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['regular_price'] = $regular_price;
        }

        if ( array_key_exists( 'sale_price', $fields ) ) {
            $sale_price = $this->normalize_decimal( $fields['sale_price'], true );
            $regular_price = array_key_exists( 'regular_price', $fields )
                ? $clean['regular_price']
                : $product->get_regular_price();
            if (
                is_wp_error( $sale_price ) ||
                ( '' !== $sale_price && '' === (string) $regular_price )
            ) {
                return new WP_Error( 'shop_inspector_invalid_product_price', __( 'Enter a valid non-negative product price.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['sale_price'] = $sale_price;
        }

        if ( isset( $fields['variation_prices'] ) ) {
            if ( ! is_array( $fields['variation_prices'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_variation_price', __( 'Variation prices are invalid.', 'shop-inspector-for-woocommerce' ) );
            }
            $invalid_variations = $this->get_invalid_variations( $product, 'price' );
            $invalid_ids = wp_list_pluck( $invalid_variations, 'id' );
            if ( empty( $fields['variation_prices'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_variation_price', __( 'No variation price changes were submitted.', 'shop-inspector-for-woocommerce' ) );
            }
            foreach ( $fields['variation_prices'] as $variation_id => $prices ) {
                $variation_id = absint( $variation_id );
                if (
                    ! in_array( $variation_id, $invalid_ids, true ) ||
                    ! is_array( $prices ) ||
                    empty( $prices ) ||
                    array_diff( array_keys( $prices ), array( 'regular_price', 'sale_price' ) )
                ) {
                    return new WP_Error( 'shop_inspector_invalid_variation_price', __( 'A variation price cannot be edited.', 'shop-inspector-for-woocommerce' ) );
                }
                $variation = wc_get_product( $variation_id );
                if ( ! $variation || ! current_user_can( 'edit_post', $variation_id ) ) {
                    return new WP_Error( 'shop_inspector_invalid_variation_price', __( 'A variation cannot be edited.', 'shop-inspector-for-woocommerce' ) );
                }
                $clean_prices = array( 'product' => $variation );
                if ( array_key_exists( 'regular_price', $prices ) ) {
                    $regular = $this->normalize_decimal( $prices['regular_price'], true );
                    if ( is_wp_error( $regular ) ) {
                        return new WP_Error( 'shop_inspector_invalid_variation_price', __( 'Enter a valid variation price.', 'shop-inspector-for-woocommerce' ) );
                    }
                    $clean_prices['regular_price'] = $regular;
                }
                if ( array_key_exists( 'sale_price', $prices ) ) {
                    $sale = $this->normalize_decimal( $prices['sale_price'], true );
                    $regular = array_key_exists( 'regular_price', $prices )
                        ? $clean_prices['regular_price']
                        : $variation->get_regular_price();
                    if (
                        is_wp_error( $sale ) ||
                        ( '' !== $sale && '' === (string) $regular )
                    ) {
                        return new WP_Error( 'shop_inspector_invalid_variation_price', __( 'Enter a valid variation price.', 'shop-inspector-for-woocommerce' ) );
                    }
                    $clean_prices['sale_price'] = $sale;
                }
                $clean['variation_prices'][ $variation_id ] = $clean_prices;
            }
        }

        if ( isset( $fields['weight'] ) ) {
            $weight = $this->normalize_decimal( $fields['weight'], false );
            if ( is_wp_error( $weight ) || (float) $weight <= 0 ) {
                return new WP_Error( 'shop_inspector_invalid_product_weight', __( 'Enter a valid weight greater than zero.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['weight'] = $weight;
        }

        if ( isset( $fields['variation_weights'] ) ) {
            if ( ! is_array( $fields['variation_weights'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_variation_weight', __( 'Variation weights are invalid.', 'shop-inspector-for-woocommerce' ) );
            }
            $invalid_variations = $this->get_invalid_variations( $product, 'weight' );
            $invalid_ids = wp_list_pluck( $invalid_variations, 'id' );
            if ( empty( $fields['variation_weights'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_variation_weight', __( 'No variation weight changes were submitted.', 'shop-inspector-for-woocommerce' ) );
            }
            foreach ( $fields['variation_weights'] as $variation_id => $raw_weight ) {
                $variation_id = absint( $variation_id );
                $weight = $this->normalize_decimal( $raw_weight, false );
                if (
                    ! in_array( $variation_id, $invalid_ids, true ) ||
                    is_wp_error( $weight ) ||
                    (float) $weight <= 0
                ) {
                    return new WP_Error( 'shop_inspector_invalid_variation_weight', __( 'Enter a valid weight for every listed variation.', 'shop-inspector-for-woocommerce' ) );
                }
                $variation = wc_get_product( $variation_id );
                if ( ! $variation || ! current_user_can( 'edit_post', $variation_id ) ) {
                    return new WP_Error( 'shop_inspector_invalid_variation_weight', __( 'A variation cannot be edited.', 'shop-inspector-for-woocommerce' ) );
                }
                $clean['variation_weights'][ $variation_id ] = array(
                    'product' => $variation,
                    'weight'  => $weight,
                );
            }
        }

        foreach ( array( 'short_description', 'description' ) as $field ) {
            if ( isset( $fields[ $field ] ) ) {
                if ( ! is_string( $fields[ $field ] ) ) {
                    return new WP_Error( 'shop_inspector_invalid_product_text', __( 'Product text is invalid.', 'shop-inspector-for-woocommerce' ) );
                }
                $value = wp_kses_post( $fields[ $field ] );
                $clean[ $field ] = $value;
            }
        }

        if ( isset( $fields['sku'] ) ) {
            if ( ! is_string( $fields['sku'] ) || '' === trim( $fields['sku'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_product_sku', __( 'Enter a product SKU.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['sku'] = wc_clean( $fields['sku'] );
            if ( '' === $clean['sku'] ) {
                return new WP_Error( 'shop_inspector_invalid_product_sku', __( 'Enter a product SKU.', 'shop-inspector-for-woocommerce' ) );
            }
        }

        if ( isset( $fields['category_ids'] ) ) {
            if ( ! is_array( $fields['category_ids'] ) || empty( $fields['category_ids'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_product_categories', __( 'Select at least one product category.', 'shop-inspector-for-woocommerce' ) );
            }
            $category_ids = array();
            foreach ( $fields['category_ids'] as $category_id ) {
                if ( ! is_string( $category_id ) && ! is_int( $category_id ) ) {
                    return new WP_Error( 'shop_inspector_invalid_product_categories', __( 'Product categories are invalid.', 'shop-inspector-for-woocommerce' ) );
                }
                if ( ! preg_match( '/^[1-9][0-9]*$/D', (string) $category_id ) ) {
                    return new WP_Error( 'shop_inspector_invalid_product_categories', __( 'Product categories are invalid.', 'shop-inspector-for-woocommerce' ) );
                }
                $category_id = absint( $category_id );
                if ( ! $category_id || ! term_exists( $category_id, 'product_cat' ) ) {
                    return new WP_Error( 'shop_inspector_invalid_product_categories', __( 'A selected product category does not exist.', 'shop-inspector-for-woocommerce' ) );
                }
                $category_ids[] = $category_id;
            }
            $clean['category_ids'] = array_values( array_unique( $category_ids ) );
        }

        if ( isset( $fields['shipping_class_id'] ) ) {
            if ( ! is_string( $fields['shipping_class_id'] ) || ! preg_match( '/^[1-9][0-9]*$/D', $fields['shipping_class_id'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_shipping_class', __( 'Choose a valid shipping class.', 'shop-inspector-for-woocommerce' ) );
            }
            $shipping_class_id = absint( $fields['shipping_class_id'] );
            if ( ! term_exists( $shipping_class_id, 'product_shipping_class' ) ) {
                return new WP_Error( 'shop_inspector_invalid_shipping_class', __( 'A selected shipping class does not exist.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['shipping_class_id'] = $shipping_class_id;
        }

        if ( isset( $fields['stock_quantity'] ) ) {
            $quantity = $fields['stock_quantity'];
            if ( ! is_string( $quantity ) || ! preg_match( '/^[0-9]+$/D', $quantity ) ) {
                return new WP_Error( 'shop_inspector_invalid_stock_quantity', __( 'Enter a valid non-negative stock quantity.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['stock_quantity'] = (int) $quantity;
        }

        if ( isset( $fields['stock_status'] ) ) {
            if ( ! is_string( $fields['stock_status'] ) || ! in_array( $fields['stock_status'], array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
                return new WP_Error( 'shop_inspector_invalid_stock_status', __( 'Choose a valid stock status.', 'shop-inspector-for-woocommerce' ) );
            }
            $clean['stock_status'] = $fields['stock_status'];
        }

        if ( isset( $fields['variation_stock'] ) ) {
            if ( ! is_array( $fields['variation_stock'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'Variation stock values are invalid.', 'shop-inspector-for-woocommerce' ) );
            }
            $invalid_variations = $this->get_invalid_variations( $product, 'stock' );
            $invalid_ids = wp_list_pluck( $invalid_variations, 'id' );
            if ( empty( $fields['variation_stock'] ) ) {
                return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'No variation stock changes were submitted.', 'shop-inspector-for-woocommerce' ) );
            }
            foreach ( $fields['variation_stock'] as $variation_id => $stock ) {
                $variation_id = absint( $variation_id );
                $variation = wc_get_product( $variation_id );
                if (
                    ! in_array( $variation_id, $invalid_ids, true ) ||
                    ! is_array( $stock ) ||
                    ! $variation ||
                    ! current_user_can( 'edit_post', $variation_id )
                ) {
                    return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'A variation stock value cannot be edited.', 'shop-inspector-for-woocommerce' ) );
                }
                if ( $variation->managing_stock() ) {
                    if ( array_diff( array_keys( $stock ), array( 'quantity' ) ) ) {
                        return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'A variation stock value cannot be edited.', 'shop-inspector-for-woocommerce' ) );
                    }
                    $quantity = isset( $stock['quantity'] ) ? $stock['quantity'] : '';
                    if ( ! is_string( $quantity ) || ! preg_match( '/^[0-9]+$/D', $quantity ) ) {
                        return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'Enter a valid non-negative stock quantity for every variation.', 'shop-inspector-for-woocommerce' ) );
                    }
                    $clean['variation_stock'][ $variation_id ] = array(
                        'product'        => $variation,
                        'stock_quantity' => (int) $quantity,
                    );
                } else {
                    if ( array_diff( array_keys( $stock ), array( 'status' ) ) ) {
                        return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'A variation stock value cannot be edited.', 'shop-inspector-for-woocommerce' ) );
                    }
                    $status = isset( $stock['status'] ) ? $stock['status'] : '';
                    if ( ! is_string( $status ) || ! in_array( $status, array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
                        return new WP_Error( 'shop_inspector_invalid_variation_stock', __( 'Choose a valid stock status for every variation.', 'shop-inspector-for-woocommerce' ) );
                    }
                    $clean['variation_stock'][ $variation_id ] = array(
                        'product'      => $variation,
                        'stock_status' => $status,
                    );
                }
            }
        }

        if ( empty( $clean ) ) {
            return new WP_Error( 'shop_inspector_no_editable_fields', __( 'No editable product fields were submitted.', 'shop-inspector-for-woocommerce' ) );
        }

        return $clean;
    }

    private function normalize_decimal( $value, $allow_empty ) {

        if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
            return new WP_Error( 'shop_inspector_invalid_decimal' );
        }

        $raw_value = trim( (string) $value );

        if ( $allow_empty && '' === $raw_value ) {
            return '';
        }

        $value = wc_format_decimal( $raw_value );

        if ( '' === $value || ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 ) {
            return new WP_Error( 'shop_inspector_invalid_decimal' );
        }

        return $value;
    }

    private function update_saved_report( $updated_row ) {

        $rows = get_option( SHOP_INSPECTOR_OPTION_RESULTS, array() );

        if ( ! is_array( $rows ) ) {
            return new WP_Error( 'shop_inspector_report_unavailable' );
        }

        $found = false;
        foreach ( $rows as $index => $row ) {
            if ( is_array( $row ) && isset( $row['id'] ) && (int) $row['id'] === (int) $updated_row['id'] ) {
                $rows[ $index ] = $updated_row;
                $found = true;
                break;
            }
        }

        if ( ! $found ) {
            return new WP_Error( 'shop_inspector_report_row_missing' );
        }

        $saved = update_option( SHOP_INSPECTOR_OPTION_RESULTS, $rows, false );
        if ( ! $saved && get_option( SHOP_INSPECTOR_OPTION_RESULTS, null ) !== $rows ) {
            return new WP_Error( 'shop_inspector_report_save_failed' );
        }

        $meta = get_option( SHOP_INSPECTOR_OPTION_META, array() );
        if ( is_array( $meta ) ) {
            $meta['scanned'] = count( $rows );
            $meta['issues'] = count(
                array_filter(
                    $rows,
                    static function ( $row ) {
                        return is_array( $row ) && ! empty( $row['issues'] );
                    }
                )
            );
            $meta_saved = update_option( SHOP_INSPECTOR_OPTION_META, $meta, false );
            if ( ! $meta_saved && get_option( SHOP_INSPECTOR_OPTION_META, null ) !== $meta ) {
                return new WP_Error( 'shop_inspector_report_meta_save_failed' );
            }
        }

        return true;
    }

    /**
     * شروع اسکن محصولات.
     */
    public function scan_start() {

        check_ajax_referer( 'shop_inspector_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'You do not have permission.', 'shop-inspector-for-woocommerce' ) ),
                403
            );
        }

        if ( ! class_exists( 'Shop_Inspector_Scanner' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'The scan engine is unavailable.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        try {

            $scanner = new Shop_Inspector_Scanner();
            $result  = $scanner->start_scan();

        } catch ( Throwable $error ) {

            wp_send_json_error(
                array( 'message' => __( 'An internal error occurred while starting the scan.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        if ( is_wp_error( $result ) ) {

            $error_code = $result->get_error_code();

            if ( 'shop_inspector_scan_already_running' === $error_code ) {
                $status = 409;
            } elseif ( 'shop_inspector_scan_state_init_failed' === $error_code ) {
                $status = 500;
            } else {
                $status = 400;
            }

            wp_send_json_error(
                array(
                    'code'    => $error_code,
                    'message' => $result->get_error_message(),
                ),
                $status
            );
        }

        wp_send_json_success( $result );
    }

    /**
     * لغو اسکن جاری.
     */
    public function scan_abort() {

        check_ajax_referer( 'shop_inspector_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'You do not have permission.', 'shop-inspector-for-woocommerce' ) ),
                403
            );
        }

        if ( ! class_exists( 'Shop_Inspector_Scanner' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'The scan engine is unavailable.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        $run_id = '';

        if (
            isset( $_POST['run_id'] ) &&
            is_string( $_POST['run_id'] )
        ) {
            $run_id = sanitize_text_field(
                wp_unslash( $_POST['run_id'] )
            );
        }

        try {

            $scanner = new Shop_Inspector_Scanner();
            $aborted = $scanner->abort_scan( $run_id );

        } catch ( Throwable $error ) {

            wp_send_json_error(
                array( 'message' => __( 'An internal error occurred while canceling the scan.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        if ( ! $aborted ) {
            wp_send_json_error(
                array(
                    'message' => __( 'No active scan was found or it cannot be canceled.', 'shop-inspector-for-woocommerce' ),
                ),
                409
            );
        }

        wp_send_json_success(
            array( 'message' => __( 'The scan was canceled.', 'shop-inspector-for-woocommerce' ) )
        );
    }

    /**
     * پردازش یک دسته از محصولات.
     */
    public function scan_batch() {

        check_ajax_referer( 'shop_inspector_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'You do not have permission.', 'shop-inspector-for-woocommerce' ) ),
                403
            );
        }

        if ( ! class_exists( 'Shop_Inspector_Scanner' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'The scan engine is unavailable.', 'shop-inspector-for-woocommerce' ) ),
                500
            );
        }

        // اعتبارسنجی شماره صفحه.
        if (
            ! isset( $_POST['page'] ) ||
            ! is_string( $_POST['page'] )
        ) {
            wp_send_json_error(
                array( 'message' => __( 'The scan page number is invalid.', 'shop-inspector-for-woocommerce' ) ),
                400
            );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The value is sanitized next and rejected if sanitization changes it; the following regex allows only digits.
        $unslashed_page = wp_unslash( $_POST['page'] );
        $raw_page = sanitize_text_field( $unslashed_page );

        if (
            $raw_page !== $unslashed_page ||
            ! preg_match( '/^[0-9]+$/D', $raw_page )
        ) {
            wp_send_json_error(
                array( 'message' => __( 'The scan page number is invalid.', 'shop-inspector-for-woocommerce' ) ),
                400
            );
        }

        $page = absint( $raw_page );

        if ( $page < 1 || $page > 100000 ) {
            wp_send_json_error(
                array( 'message' => __( 'The scan page number is invalid.', 'shop-inspector-for-woocommerce' ) ),
                400
            );
        }

        // دریافت و اعتبارسنجی شناسه اجرای اسکن.
        $run_id = '';

        if (
            isset( $_POST['run_id'] ) &&
            is_string( $_POST['run_id'] )
        ) {
            $run_id = sanitize_text_field(
                wp_unslash( $_POST['run_id'] )
            );
        }

        $scanner = null;

        try {

            $scanner = new Shop_Inspector_Scanner();

            $result = $scanner->scan_batch( $page, $run_id );

        } catch ( Throwable $error ) {

            // تلاش برای پاک‌سازی فقط اجرای متعلق به همین شناسه.
            if ( $scanner && '' !== $run_id ) {
                $scanner->abort_scan( $run_id );
            }

            wp_send_json_error(
                array(
                    'message' => __( 'An internal error occurred while scanning products.', 'shop-inspector-for-woocommerce' ),
                ),
                500
            );
        }

        if ( is_wp_error( $result ) ) {

            $error_code = $result->get_error_code();

            // خطاهای موقت نباید باعث لغو کل اسکن شوند.
            $retryable_errors = array(
                'shop_inspector_batch_already_running',
                'shop_inspector_batch_lock_lost',
                'shop_inspector_final_report_save_failed',
                'shop_inspector_scan_state_conflict',
                'shop_inspector_invalid_scan_page_order',
            );

            $is_retryable = in_array(
                $error_code,
                $retryable_errors,
                true
            );

            if ( ! $is_retryable && $scanner && '' !== $run_id ) {
                $scanner->abort_scan( $run_id );
            }

            wp_send_json_error(
                array(
                    'code'    => $error_code,
                    'message' => $result->get_error_message(),
                ),
                $is_retryable ? 409 : 400
            );
        }
        wp_send_json_success( $result );
    }
}
