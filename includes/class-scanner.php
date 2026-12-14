<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Shop_Inspector_Scanner {

    /**
     * Whether the store has at least one shipping class (lazy, per instance).
     *
     * @var bool|null
     */
    private $has_shipping_classes = null;

    const BATCH_SIZE = 30;
    const SCAN_LOCK_TTL = 900;
    const SCAN_PAGE_OPTION = 'shop_inspector_scan_page_state';

    /**
     * بررسی عمومی یک محصول برای استفاده در ویجت‌ها و قالب‌های سازگار.
     */
    public function inspect_product_for_display( $product ) {
        if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
            return false;
        }

        return $this->inspect_product( $product );
    }

    /**
     * ایجاد قفل اتمیک برای اجرای جدید اسکن.
     */
    private function acquire_scan_lock( $run_id ) {

        $lock = array(
            'run_id'     => $run_id,
            'created_at' => time(),
            'expires_at' => time() + self::SCAN_LOCK_TTL,
        );

        if ( add_option( SHOP_INSPECTOR_OPTION_LOCK, $lock, '', false ) ) {
            return true;
        }

        $current = get_option( SHOP_INSPECTOR_OPTION_LOCK, false );

        if (
            ! is_array( $current ) ||
            empty( $current['expires_at'] ) ||
            (int) $current['expires_at'] > time()
        ) {
            return false;
        }

        // قفل منقضی‌شده فقط با مقایسه مقدار فعلی قابل بازیابی است.
        global $wpdb;

        $old_value = maybe_serialize( $current );
        $new_value = maybe_serialize( $lock );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-swap is required to reclaim an expired scan lock safely.
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options}
                SET option_value = %s
                WHERE option_name = %s AND option_value = %s",
                $new_value,
                SHOP_INSPECTOR_OPTION_LOCK,
                $old_value
            )
        );

        wp_cache_delete( SHOP_INSPECTOR_OPTION_LOCK, 'options' );

        return 1 === $updated;
    }

    /**
     * بررسی مالکیت و اعتبار قفل.
     */
    private function owns_scan_lock( $run_id ) {

        $lock = get_option( SHOP_INSPECTOR_OPTION_LOCK, false );

        return (
            is_array( $lock ) &&
            isset( $lock['run_id'], $lock['expires_at'] ) &&
            hash_equals( (string) $lock['run_id'], (string) $run_id ) &&
            (int) $lock['expires_at'] > time()
        );
    }

    /**
     * آزادسازی قفل فقط توسط مالک آن.
     */
    private function release_scan_lock( $run_id ) {

        $lock = get_option( SHOP_INSPECTOR_OPTION_LOCK, false );

        if (
            ! is_array( $lock ) ||
            ! isset( $lock['run_id'], $lock['expires_at'] ) ||
            ! hash_equals( (string) $lock['run_id'], (string) $run_id ) ||
            (int) $lock['expires_at'] <= time()
        ) {
            return false;
        }

        global $wpdb;

        $old_value = maybe_serialize( $lock );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-delete is required to release only the lock value verified above.
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options}
                WHERE option_name = %s AND option_value = %s",
                SHOP_INSPECTOR_OPTION_LOCK,
                $old_value
            )
        );

        wp_cache_delete( SHOP_INSPECTOR_OPTION_LOCK, 'options' );

        return 1 === $deleted;
    }

    /**
     * لغو اجرای جاری و پاک‌سازی اطلاعات موقت.
     */
    public function abort_scan( $run_id ) {

        $run_id = is_string( $run_id )
            ? sanitize_text_field( $run_id )
            : '';

        if ( ! preg_match( '/^[a-f0-9-]{36}$/i', $run_id ) ) {
            return false;
        }

        // جلوگیری از لغو هم‌زمان با پردازش یک Batch.
        $batch_token = $this->acquire_batch_lock( $run_id );

        if ( false === $batch_token ) {
            return false;
        }

        try {

            // بررسی مجدد مالکیت اجرای اسکن پس از دریافت قفل Batch.
            if ( ! $this->owns_scan_lock( $run_id ) ) {
                return false;
            }

            // پاک‌سازی نتایج و وضعیت صفحه اجرای جاری.
            delete_option( SHOP_INSPECTOR_OPTION_STAGING );
            delete_option( self::SCAN_PAGE_OPTION );

            // آزادسازی قفل متعلق به همین اجرا.
            return $this->release_scan_lock( $run_id );

        } finally {
            $this->release_batch_lock( $batch_token );
        }
    }

    /**
     * شروع یک اجرای جدید اسکن.
     */
    public function start_scan() {

        $run_id = wp_generate_uuid4();

        // بدون دریافت قفل، اسکن جدید شروع نمی‌شود.
        if ( ! $this->acquire_scan_lock( $run_id ) ) {
            return new WP_Error(
                'shop_inspector_scan_already_running',
                'Another scan is already running. Please try again shortly.'
            );
        }

        // پاک‌سازی اطلاعات موقت اجرای قبلی.
        update_option( SHOP_INSPECTOR_OPTION_STAGING, array(), false );

        // هر اجرای جدید اسکن از صفحه اول آغاز می‌شود.
        $initial_state = array(
            'run_id'        => $run_id,
            'next_page'     => 1,
            'results'       => array(),
            'last_page'     => 0,
            'last_response' => null,
            'done'          => false,
            'updated_at'    => time(),
            'completed_at'  => null,
        );

        update_option(
            self::SCAN_PAGE_OPTION,
            $initial_state,
            false
        );

        $stored_state = get_option( self::SCAN_PAGE_OPTION, false );

        if (
            ! is_array( $stored_state ) ||
            ! isset( $stored_state['run_id'] ) ||
            ! hash_equals( (string) $stored_state['run_id'], $run_id )
        ) {
            $this->release_scan_lock( $run_id );

            return new WP_Error(
                'shop_inspector_scan_state_init_failed',
                'The initial scan state could not be saved. Please try again.'
            );
        }

        return array(
            'run_id' => $run_id,
        );
    }

    /**
     * پردازش یک دسته از محصولات.
     */
    public function scan_batch( $page, $run_id ) {

        $page = absint( $page );
        $run_id = is_string( $run_id )
            ? sanitize_text_field( $run_id )
            : '';

        if (
            $page < 1 ||
            $page > 100000 ||
            ! preg_match( '/^[a-f0-9-]{36}$/i', $run_id )
        ) {
            return new WP_Error(
                'shop_inspector_invalid_scan_request',
                'The run ID or page number is invalid.'
            );
        }

        // دریافت قفل پیش از بررسی پاسخ ذخیره‌شده یا پردازش Batch.
        $batch_token = $this->acquire_batch_lock( $run_id );

        if ( false === $batch_token ) {
            return new WP_Error(
                'shop_inspector_batch_already_running',
                'Another request is currently processing this scan.'
            );
        }

        try {

            // پاسخ Batch ثبت‌شده را زیر قفل بازیابی می‌کنیم.
            $page_state = get_option( self::SCAN_PAGE_OPTION, false );

            if (
                is_array( $page_state ) &&
                isset(
                    $page_state['run_id'],
                    $page_state['last_page'],
                    $page_state['last_response']
                ) &&
                hash_equals( (string) $page_state['run_id'], $run_id ) &&
                (int) $page_state['last_page'] === $page &&
                is_array( $page_state['last_response'] )
            ) {

                // وضعیت نهایی بدون نتایج معتبر قابل بازیابی نیست.
                if (
                    ! empty( $page_state['done'] ) &&
                    (
                        ! isset( $page_state['results'] ) ||
                        ! is_array( $page_state['results'] ) ||
                        ! isset( $page_state['completed_at'] ) ||
                        ! is_string( $page_state['completed_at'] ) ||
                        '' === $page_state['completed_at']
                    )
                ) {
                    return new WP_Error(
                        'shop_inspector_invalid_scan_state',
                        'The final scan results are invalid.'
                    );
                }

                // تکمیل ثبت گزارش نهایی در صورت قطع‌شدن اجرای قبلی.
                if ( ! empty( $page_state['done'] ) ) {

                    // تأیید مالکیت قفل پیش از بازسازی گزارش نهایی.
                    if ( ! $this->renew_batch_lock( $batch_token ) ) {
                        return new WP_Error(
                            'shop_inspector_batch_lock_lost',
                            'Lock ownership was lost while recovering the final report.'
                        );
                    }

                    $all = $page_state['results'];

                    $results_saved = update_option(
                        SHOP_INSPECTOR_OPTION_RESULTS,
                        $all,
                        false
                    );

                    $meta_saved = update_option(
                        SHOP_INSPECTOR_OPTION_META,
                        array(
                            'last_scan' => $page_state['completed_at'],
                            'scanned'   => count( $all ),
                            'issues'    => $this->count_issue_products( $all ),
                            'done'      => true,
                        ),
                        false
                    );

                    if ( ! $results_saved && get_option( SHOP_INSPECTOR_OPTION_RESULTS, null ) !== $all ) {
                        return new WP_Error(
                            'shop_inspector_final_report_save_failed',
                            'The final scan results could not be saved. Please retry.'
                        );
                    }

                    $expected_meta = array(
                        'last_scan' => $page_state['completed_at'],
                        'scanned'   => count( $all ),
                        'issues'    => $this->count_issue_products( $all ),
                        'done'      => true,
                    );

                    if ( ! $meta_saved && get_option( SHOP_INSPECTOR_OPTION_META, null ) !== $expected_meta ) {
                        return new WP_Error(
                            'shop_inspector_final_report_save_failed',
                            'The final scan metadata could not be saved. Please retry.'
                        );
                    }

                    delete_option( SHOP_INSPECTOR_OPTION_STAGING );

                    $this->release_scan_lock( $run_id );
                }

                return $page_state['last_response'];
            }

            if ( ! $this->owns_scan_lock( $run_id ) ) {
                return new WP_Error(
                    'shop_inspector_invalid_scan_run',
                    'The scan run is invalid or has expired.'
                );
            }

            return $this->scan_batch_unlocked( $page, $run_id, $batch_token );

        } finally {
            $this->release_batch_lock( $batch_token );
        }
    }
    /**
     * پردازش داخلی Batch پس از دریافت قفل.
     */
    private function scan_batch_unlocked( $page, $run_id, $batch_token ) {

        $page   = absint( $page );
        $run_id = is_string( $run_id ) ? sanitize_text_field( $run_id ) : '';

        if ( $page < 1 || $page > 100000 ) {
            return new WP_Error(
                'shop_inspector_invalid_scan_page',
                'The scan page number is invalid.'
            );
        }

        if (
            ! preg_match( '/^[a-f0-9-]{36}$/i', $run_id ) ||
            ! $this->owns_scan_lock( $run_id )
        ) {
            return new WP_Error(
                'shop_inspector_invalid_scan_run',
                'The scan run is invalid or has expired.'
            );
        }

        // کنترل ترتیب صفحات برای جلوگیری از پردازش خارج از نوبت.
        $page_state = get_option( self::SCAN_PAGE_OPTION, false );

        if (
            ! is_array( $page_state ) ||
            ! isset( $page_state['run_id'], $page_state['next_page'] ) ||
            ! hash_equals( (string) $page_state['run_id'], $run_id ) ||
            (int) $page_state['next_page'] !== $page
        ) {
            return new WP_Error(
                'shop_inspector_invalid_scan_page_order',
                'This page has already been processed or is not ready yet.'
            );
        }
        $ids = wc_get_products(
            array(
                'status'  => array( 'publish' ),
                'limit'   => self::BATCH_SIZE,
                'page'    => $page,
                'return'  => 'ids',
                'orderby' => 'ID',
                'order'   => 'ASC',
            )
        );

        $rows = array();

        foreach ( $ids as $product_id ) {

            $product = wc_get_product( $product_id );

            if ( $product ) {
                $rows[] = $this->inspect_product( $product );
            }

            // تمدید قفل پس از بررسی هر محصول.
            if ( ! $this->renew_batch_lock( $batch_token ) ) {
                return new WP_Error(
                    'shop_inspector_batch_lock_lost',
                    'Ownership of the batch processing lock was lost.'
                );
            }
        }

        // کنترل و تمدید نهایی قفل پیش از ثبت نتایج.
        if ( ! $this->renew_batch_lock( $batch_token ) ) {
            return new WP_Error(
                'shop_inspector_batch_lock_lost',
                'Ownership of the batch processing lock was lost.'
            );
        }

        // اطمینان از حفظ مالکیت قفل پس از پردازش محصولات.
        if ( ! $this->owns_scan_lock( $run_id ) ) {
            return new WP_Error(
                'shop_inspector_scan_lock_lost',
                'The scan lock has expired.'
            );
        }

        // تمدید قفل پس از هر Batch، پیش از ذخیره نتایج موقت.
        if ( ! $this->renew_scan_lock( $run_id ) ) {
            return new WP_Error(
                'shop_inspector_scan_lock_lost',
                'The scan lock has expired or could not be renewed.'
            );
        }

        // نتایج قبلی از وضعیت مرجع همین اجرای اسکن خوانده می‌شوند.
        if (
            ! is_array( $page_state ) ||
            ! isset( $page_state['results'] ) ||
            ! is_array( $page_state['results'] )
        ) {
            return new WP_Error(
                'shop_inspector_invalid_scan_state',
                'The saved scan state is invalid.'
            );
        }

        $all = array_merge( $page_state['results'], $rows );
        $done = count( $ids ) < self::BATCH_SIZE;

        $issue_count = $this->count_issue_products( $all );

        $response = array(
            'items'       => $rows,
            'done'        => $done,
            'scanned'     => count( $all ),
            'issue_count' => $issue_count,
            'next_page'   => $page + 1,
        );

        // ثبت اتمیک نتایج و شماره صفحه با مقایسه وضعیت قبلی.
        $new_state = $page_state;
        $new_state['results']       = $all;
        $new_state['last_page']     = $page;
        $new_state['last_response'] = $response;
        $new_state['next_page']     = $page + 1;
        $new_state['done']          = $done;
        $new_state['updated_at']    = time();
        $new_state['completed_at']  = $done
            ? current_time( 'mysql' )
            : null;

        global $wpdb;

        // تأیید مجدد مالکیت قفل Batch درست پیش از ثبت اتمیک.
        if ( ! $this->renew_batch_lock( $batch_token ) ) {
            return new WP_Error(
                'shop_inspector_batch_lock_lost',
                'Ownership of the batch lock was lost before results were saved.'
            );
        }

        $option_name = self::SCAN_PAGE_OPTION;
        $old_value   = maybe_serialize( $page_state );
        $new_value   = maybe_serialize( $new_state );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-swap prevents concurrent scan batches from overwriting state.
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options}
                SET option_value = %s
                WHERE option_name = %s AND option_value = %s",
                $new_value,
                $option_name,
                $old_value
            )
        );

        wp_cache_delete( $option_name, 'options' );

        if ( 1 !== $updated ) {
            return new WP_Error(
                'shop_inspector_scan_state_conflict',
                'The scan state changed concurrently; this batch was not saved.'
            );
        }

        // پس از ثبت اتمیک، پیش از انتشار گزارش نهایی مالکیت قفل تأیید شود.
        if ( ! $this->renew_batch_lock( $batch_token ) ) {
            return new WP_Error(
                'shop_inspector_batch_lock_lost',
                'The batch was saved, but lock ownership was lost before completion.'
            );
        }

        if ( $done ) {

            // ثبت گزارش نهایی پس از ثبت موفق وضعیت اتمیک.
            $results_saved = update_option(
                SHOP_INSPECTOR_OPTION_RESULTS,
                $all,
                false
            );

            $expected_meta = array(
                'last_scan' => $new_state['completed_at'],
                'scanned'   => count( $all ),
                'issues'    => $issue_count,
                'done'      => true,
            );

            $meta_saved = update_option(
                SHOP_INSPECTOR_OPTION_META,
                $expected_meta,
                false
            );

            if (
                ( ! $results_saved && get_option( SHOP_INSPECTOR_OPTION_RESULTS, null ) !== $all ) ||
                ( ! $meta_saved && get_option( SHOP_INSPECTOR_OPTION_META, null ) !== $expected_meta )
            ) {
                return new WP_Error(
                    'shop_inspector_final_report_save_failed',
                    'The complete scan report could not be saved. Please retry.'
                );
            }

            delete_option( SHOP_INSPECTOR_OPTION_STAGING );

            $this->release_scan_lock( $run_id );
        }

        return $response;
    }

    /**
     * دریافت قفل مستقل برای پردازش Batch.
     */
    private function acquire_batch_lock( $run_id ) {

        $token = wp_generate_uuid4();

        $lock = array(
            'run_id'     => $run_id,
            'token'      => $token,
            'created_at' => time(),
            'expires_at' => time() + self::SCAN_LOCK_TTL,
        );

        $option_name = 'shop_inspector_scan_batch_lock';

        if ( add_option( $option_name, $lock, '', false ) ) {
            return $token;
        }

        $current = get_option( $option_name, false );

        if (
            ! is_array( $current ) ||
            empty( $current['expires_at'] ) ||
            (int) $current['expires_at'] > time()
        ) {
            return false;
        }

        global $wpdb;

        $old_value = maybe_serialize( $current );
        $new_value = maybe_serialize( $lock );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-swap is required to reclaim an expired batch lock safely.
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options}
                SET option_value = %s
                WHERE option_name = %s AND option_value = %s",
                $new_value,
                $option_name,
                $old_value
            )
        );

        wp_cache_delete( $option_name, 'options' );

        return 1 === $updated ? $token : false;
    }

    /**
     * تمدید اتمیک قفل Batch فقط توسط مالک آن.
     */
    private function renew_batch_lock( $token ) {

        if ( ! is_string( $token ) || '' === $token ) {
            return false;
        }

        $option_name = 'shop_inspector_scan_batch_lock';
        $current = get_option( $option_name, false );

        if (
            ! is_array( $current ) ||
            ! isset( $current['token'], $current['expires_at'] ) ||
            ! hash_equals( (string) $current['token'], $token ) ||
            (int) $current['expires_at'] <= time()
        ) {
            return false;
        }

        $updated_lock = $current;
        $updated_lock['expires_at'] = time() + self::SCAN_LOCK_TTL;

        global $wpdb;

        $old_value = maybe_serialize( $current );
        $new_value = maybe_serialize( $updated_lock );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-swap renews only the exact batch lock value verified above.
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options}
                SET option_value = %s
                WHERE option_name = %s AND option_value = %s",
                $new_value,
                $option_name,
                $old_value
            )
        );

        wp_cache_delete( $option_name, 'options' );

        if ( 1 === $updated ) {
            return true;
        }

        // A renewal within the same second rewrites an identical lock and MySQL
        // reports 0 changed rows; that exact value is still a valid renewal.
        return 0 === $updated && get_option( $option_name, false ) === $updated_lock;
    }

    /**
     * آزادسازی قفل Batch فقط توسط مالک آن.
     */
    private function release_batch_lock( $token ) {

        if ( ! is_string( $token ) || '' === $token ) {
            return false;
        }

        $option_name = 'shop_inspector_scan_batch_lock';
        $current     = get_option( $option_name, false );

        if (
            ! is_array( $current ) ||
            ! isset( $current['token'] ) ||
            ! hash_equals( (string) $current['token'], $token )
        ) {
            return false;
        }

        global $wpdb;

        $old_value = maybe_serialize( $current );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-delete is required to release only the lock value verified above.
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options}
                WHERE option_name = %s AND option_value = %s",
                $option_name,
                $old_value
            )
        );

        wp_cache_delete( $option_name, 'options' );

        return 1 === $deleted;
    }

    /**
     * Whether products should be checked for a missing shipping class.
     *
     * The check only runs when the store defines at least one shipping class,
     * so stores that do not use shipping classes are never affected.
     */
    private function should_check_shipping_class() {
        if ( 'off' === get_option( 'shop_inspector_shipping_class_check', 'auto' ) ) {
            return false;
        }

        if ( null === $this->has_shipping_classes ) {
            $class_ids = get_terms(
                array(
                    'taxonomy'   => 'product_shipping_class',
                    'hide_empty' => false,
                    'fields'     => 'ids',
                    'number'     => 1,
                )
            );

            $this->has_shipping_classes = ! is_wp_error( $class_ids ) && ! empty( $class_ids );
        }

        return $this->has_shipping_classes;
    }

    /**
     * بررسی سلامت یک محصول.
     */
    private function inspect_product( $product ) {

        $issues = array();
        $score  = 100;
        $type   = $product->get_type();

        if ( ! $product->get_image_id() ) {
            $issues[] = array(
                'code'   => 'image',
                'label'  => __( 'Missing featured image', 'shop-inspector-for-woocommerce' ),
                'weight' => 15,
            );

            $score -= 15;
        }

        // قیمت محصول متغیر از روی تنوع‌ها ارزیابی می‌شود.
        if ( 'variable' === $type ) {

            $variation_checks = $this->inspect_variations( $product );

            if ( $variation_checks['price'] ) {
                $issues[] = array(
                    'code'   => 'variation_price',
                    'label'  => __( 'One or more variations have no valid price', 'shop-inspector-for-woocommerce' ),
                    'weight' => 10,
                );

                $score -= 10;
            }

            $weight_issue = $variation_checks['weight'];
            $weight_unit_issue = $variation_checks['needs_shipping'] &&
                ! $this->has_valid_weight_unit();

        } elseif (
            '' === (string) $product->get_price() ||
            ! is_numeric( $product->get_price() )
        ) {

            $issues[] = array(
                'code'   => 'price',
                'label'  => __( 'No valid price', 'shop-inspector-for-woocommerce' ),
                'weight' => 20,
            );

            $score -= 20;
        }

        if ( 'variable' !== $type ) {
            $needs_shipping = $product->needs_shipping();
            $weight_issue = $needs_shipping && ! $this->has_valid_weight( $product );
            $weight_unit_issue = $needs_shipping && ! $this->has_valid_weight_unit();
        }

        if ( $weight_issue ) {
            $issues[] = array(
                'code'   => 'weight',
                'label'  => __( 'Missing or invalid shipping weight', 'shop-inspector-for-woocommerce' ),
                'weight' => 10,
            );

            $score -= 10;
        }

        if ( $weight_unit_issue ) {
            $issues[] = array(
                'code'   => 'weight_unit',
                'label'  => __( 'Invalid WooCommerce weight unit', 'shop-inspector-for-woocommerce' ),
                'weight' => 10,
            );

            $score -= 10;
        }

        if (
            '' === trim(
                wp_strip_all_tags(
                    (string) $product->get_short_description()
                )
            )
        ) {
            $issues[] = array(
                'code'   => 'short_description',
                'label'  => __( 'Missing short description', 'shop-inspector-for-woocommerce' ),
                'weight' => 10,
            );

            $score -= 10;
        }

        if (
            '' === trim(
                wp_strip_all_tags(
                    (string) $product->get_description()
                )
            )
        ) {
            $issues[] = array(
                'code'   => 'description',
                'label'  => __( 'Missing full description', 'shop-inspector-for-woocommerce' ),
                'weight' => 15,
            );

            $score -= 15;
        }

        if ( '' === trim( (string) $product->get_sku() ) ) {
            $issues[] = array(
                'code'   => 'sku',
                'label'  => __( 'Missing SKU', 'shop-inspector-for-woocommerce' ),
                'weight' => 10,
            );

            $score -= 10;
        }

        if ( ! $product->get_category_ids() ) {
            $issues[] = array(
                'code'   => 'category',
                'label'  => __( 'Uncategorized', 'shop-inspector-for-woocommerce' ),
                'weight' => 10,
            );

            $score -= 10;
        }

        if (
            $this->should_check_shipping_class() &&
            $product->needs_shipping() &&
            ! $product->get_shipping_class_id()
        ) {
            $issues[] = array(
                'code'   => 'shipping_class',
                'label'  => __( 'Missing shipping class', 'shop-inspector-for-woocommerce' ),
                'weight' => 5,
            );

            $score -= 5;
        }

        if ( ! $product->is_in_stock() ) {
            $issues[] = array(
                'code'   => 'stock',
                'label'  => __( 'Out of stock', 'shop-inspector-for-woocommerce' ),
                'weight' => 10,
            );

            $score -= 10;
        }

        $score = max( 0, min( 100, $score ) );

        return array(
            'id'       => $product->get_id(),
            'name'     => $product->get_name(),
            'sku'      => $product->get_sku(),
            'type'     => $type,
            'edit_url' => get_edit_post_link( $product->get_id(), 'raw' ),
            'score'    => $score,
            'issues'   => $issues,
            'status'   => $score >= 85 ? 'good' : ( $score >= 60 ? 'warning' : 'bad' ),
        );
    }

    public function inspect_product_by_id( $product_id ) {
        $product = wc_get_product( absint( $product_id ) );

        if ( ! $product ) {
            return new WP_Error(
                'shop_inspector_product_not_found',
                'The requested product could not be found.'
            );
        }

        return $this->inspect_product( $product );
    }

    private function has_valid_weight( $product ) {
        $weight = $product->get_weight();

        if ( ! is_numeric( $weight ) ) {
            return false;
        }

        $weight = (float) $weight;

        return is_finite( $weight ) && $weight > 0;
    }

    private function has_valid_weight_unit() {
        $unit = get_option( 'woocommerce_weight_unit', 'kg' );

        return is_string( $unit ) &&
            in_array( $unit, array( 'kg', 'g', 'lbs', 'oz' ), true );
    }

    /**
     * بررسی قیمت تنوع‌های محصول متغیر.
     */
    private function inspect_variations( $product ) {

        $ids = $product->get_children();

        // محصول متغیر بدون هیچ تنوعی، نیازمند بررسی است.
        if ( empty( $ids ) ) {
            return array(
                'price'         => true,
                'weight'        => false,
                'needs_shipping' => false,
            );
        }

        $mode = get_option( 'shop_inspector_variation_check_mode', 'all' );

        if ( ! in_array( $mode, array( 'all', 'purchasable' ), true ) ) {
            $mode = 'all';
        }

        $price_issue = false;
        $weight_issue = false;
        $needs_shipping = false;

        foreach ( $ids as $variation_id ) {

            $variation = wc_get_product( $variation_id );

            // تنوع نامعتبر یا حذف‌شده.
            if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
                $price_issue = true;
                continue;
            }

            if ( $variation->needs_shipping() ) {
                $needs_shipping = true;

                if ( ! $this->has_valid_weight( $variation ) ) {
                    $weight_issue = true;
                }
            }

            // در حالت محدود، فقط تنوع‌های منتشرشده و قابل‌فروش بررسی می‌شوند.
            if ( 'purchasable' === $mode ) {

                if ( 'publish' !== $variation->get_status() ) {
                    continue;
                }

                if (
                    ! $variation->is_in_stock() &&
                    ! $variation->backorders_allowed()
                ) {
                    continue;
                }
            }

            $price = $variation->get_price();

            // تنوع واجد شرایط بدون قیمت معتبر.
            if ( '' === (string) $price || ! is_numeric( $price ) ) {
                $price_issue = true;
            }
        }

        return array(
            'price'          => $price_issue,
            'weight'         => $weight_issue,
            'needs_shipping' => $needs_shipping,
        );
    }

    /**
     * تمدید اتمیک قفل اسکن فقط توسط مالک اجرای جاری.
     */
    private function renew_scan_lock( $run_id ) {

        $run_id = is_string( $run_id )
            ? sanitize_text_field( $run_id )
            : '';

        if ( ! preg_match( '/^[a-f0-9-]{36}$/i', $run_id ) ) {
            return false;
        }

        $current = get_option( SHOP_INSPECTOR_OPTION_LOCK, false );

        if (
            ! is_array( $current ) ||
            ! isset( $current['run_id'], $current['expires_at'] ) ||
            ! hash_equals( (string) $current['run_id'], $run_id ) ||
            (int) $current['expires_at'] <= time()
        ) {
            return false;
        }

        $updated_lock = $current;
        $updated_lock['expires_at'] = time() + self::SCAN_LOCK_TTL;

        global $wpdb;

        $old_value = maybe_serialize( $current );
        $new_value = maybe_serialize( $updated_lock );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-swap renews only the exact scan lock value verified above.
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options}
                SET option_value = %s
                WHERE option_name = %s AND option_value = %s",
                $new_value,
                SHOP_INSPECTOR_OPTION_LOCK,
                $old_value
            )
        );

        wp_cache_delete( SHOP_INSPECTOR_OPTION_LOCK, 'options' );

        if ( 1 === $updated ) {
            return true;
        }

        // Same-second renewal writes an identical lock (0 changed rows in MySQL).
        return 0 === $updated && get_option( SHOP_INSPECTOR_OPTION_LOCK, false ) === $updated_lock;
    }

    /**
     * شمارش محصولاتی که حداقل یک مشکل دارند.
     */
    private function count_issue_products( $rows ) {

        $count = 0;

        foreach ( $rows as $row ) {
            if ( ! empty( $row['issues'] ) ) {
                $count++;
            }
        }

        return $count;
    }
}
