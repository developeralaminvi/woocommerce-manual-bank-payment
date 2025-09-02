<?php
/**
 * Plugin Name:       WooCommerce Manual Bank Payment (Optional Screenshot)
 * Plugin URI:        https://www.upwork.com/freelancers/developeralamin
 * Description:       Manual bank payment gateway for WooCommerce with Transaction ID, Card last 4 digits (required) and optional screenshot upload.
 * Version:           1.3.0
 * Author:            MD Alamin
 * Author URI:        https://www.upwork.com/freelancers/developeralamin
 * License:           GPL-2.0+
 * Text Domain:       wc-manual-bank-payment
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Load textdomain
 */
add_action('plugins_loaded', function () {
    load_plugin_textdomain('wc-manual-bank-payment', false, dirname(plugin_basename(__FILE__)) . '/languages/');
});

/**
 * Register gateway when WooCommerce is loaded
 */
add_action('plugins_loaded', function () {
    if (!class_exists('WC_Payment_Gateway')) {
        return;
    }

    class WC_Gateway_Manual_Bank_Payment extends WC_Payment_Gateway
    {
        public function __construct()
        {
            $this->id = 'manual_bank_payment';
            $this->icon = '';
            $this->has_fields = true;
            $this->method_title = __('Bank Payment', 'wc-manual-bank-payment');
            $this->method_description = __('Allow customers to pay via manual bank transfer (Transaction ID + Card last 4 digits). Screenshot is optional.', 'wc-manual-bank-payment');
            $this->supports = array('products');

            $this->init_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title', __('Bank Payment', 'wc-manual-bank-payment'));
            $this->description = $this->get_option('description', __('Pay via bank transfer and add transaction details.', 'wc-manual-bank-payment'));
            $this->enabled = $this->get_option('enabled', 'yes');

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            add_action('wp_enqueue_scripts', array($this, 'enqueue_checkout_scripts'));

            // দ্রষ্টব্য: ডেটা দেখানোর জন্য action hook গুলো এখান থেকে সরিয়ে ফেলা হয়েছে।
        }

        public function init_form_fields()
        {
            // আপনার init_form_fields() কোড এখানে অপরিবর্তিত থাকবে
            $this->form_fields = array(
                'enabled' => array(
                    'title' => __('Enable/Disable', 'wc-manual-bank-payment'),
                    'type' => 'checkbox',
                    'label' => __('Enable Bank Payment', 'wc-manual-bank-payment'),
                    'default' => 'yes',
                ),
                'title' => array(
                    'title' => __('Title', 'wc-manual-bank-payment'),
                    'type' => 'text',
                    'description' => __('Title shown during checkout.', 'wc-manual-bank-payment'),
                    'default' => __('Bank Payment', 'wc-manual-bank-payment'),
                    'desc_tip' => true,
                ),
                'description' => array(
                    'title' => __('Description', 'wc-manual-bank-payment'),
                    'type' => 'textarea',
                    'description' => __('Description shown on checkout when this payment method is selected.', 'wc-manual-bank-payment'),
                    'default' => __('Pay via manual bank transfer and provide transaction details. Screenshot is optional.', 'wc-manual-bank-payment'),
                ),
                'bank_details' => array(
                    'title' => __('Bank Details', 'wc-manual-bank-payment'),
                    'type' => 'title',
                ),
                'account_number' => array(
                    'title' => __('Bank Account Number', 'wc-manual-bank-payment'),
                    'type' => 'text',
                    'default' => '0026-1050004939',
                ),
                'account_holder' => array(
                    'title' => __('Account Holder Name', 'wc-manual-bank-payment'),
                    'type' => 'text',
                    'default' => 'MARBEL DOT STORE',
                ),
                'bank_name' => array(
                    'title' => __('Bank Name', 'wc-manual-bank-payment'),
                    'type' => 'text',
                    'default' => 'Midland Bank PLC.',
                ),
                'branch' => array(
                    'title' => __('Branch', 'wc-manual-bank-payment'),
                    'type' => 'text',
                    'default' => 'Mirpur Branch',
                ),
                'routing_no' => array(
                    'title' => __('Routing No', 'wc-manual-bank-payment'),
                    'type' => 'text',
                    'default' => '285262984',
                ),
            );
        }

        public function enqueue_checkout_scripts()
        {
            if (is_checkout() && $this->is_available()) {
                wp_enqueue_script('mbp-uploader', plugin_dir_url(__FILE__) . 'mbp-uploader.js', array('jquery'), '1.3.0', true);
                wp_localize_script('mbp-uploader', 'mbp_ajax', array(
                    'ajax_url' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('mbp-upload-nonce'),
                    'uploading_text' => __('Uploading...', 'wc-manual-bank-payment'),
                    'error_text' => __('Upload failed. Please try again.', 'wc-manual-bank-payment'),
                ));
            }
        }

        public function payment_fields()
        {
            if ($this->description) {
                echo wpautop(wp_kses_post($this->description));
            }
            echo '<h4>' . esc_html__('Bank Details', 'wc-manual-bank-payment') . '</h4>';
            echo '<ul>';
            echo '<li>' . esc_html__('Bank Account Number', 'wc-manual-bank-payment') . ': ' . esc_html($this->get_option('account_number')) . '</li>';
            echo '<li>' . esc_html__('Account Holder Name', 'wc-manual-bank-payment') . ': ' . esc_html($this->get_option('account_holder')) . '</li>';
            echo '<li>' . esc_html__('Bank Name', 'wc-manual-bank-payment') . ': ' . esc_html($this->get_option('bank_name')) . '</li>';
            echo '<li>' . esc_html__('Branch', 'wc-manual-bank-payment') . ': ' . esc_html($this->get_option('branch')) . '</li>';
            echo '<li>' . esc_html__('Routing No', 'wc-manual-bank-payment') . ': ' . esc_html($this->get_option('routing_no')) . '</li>';
            echo '</ul>';
            echo '<fieldset id="wc-' . esc_attr($this->id) . '-form" class="wc-payment-form" style="background:transparent;">';
            echo '<p class="form-row form-row-wide"><label for="' . esc_attr($this->id) . '-transaction-id">' . esc_html__('Transaction ID', 'wc-manual-bank-payment') . ' <span class="required">*</span></label><input id="' . esc_attr($this->id) . '-transaction-id" name="manual_bank_payment_transaction_id" type="text" autocomplete="off"></p>';
            echo '<p class="form-row form-row-wide"><label for="' . esc_attr($this->id) . '-card-last-4">' . esc_html__('Card last 4 digits', 'wc-manual-bank-payment') . ' <span class="required">*</span></label><input id="' . esc_attr($this->id) . '-card-last-4" name="manual_bank_payment_card_last_4" type="text" autocomplete="off" maxlength="4" inputmode="numeric" pattern="[0-9]{4}"></p>';
            echo '<p class="form-row form-row-wide"><label for="manual_bank_payment_screenshot_file">' . esc_html__('Payment Screenshot (optional)', 'wc-manual-bank-payment') . '</label><input id="manual_bank_payment_screenshot_file" name="manual_bank_payment_screenshot_file" type="file" accept="image/*"><input type="hidden" id="manual_bank_payment_screenshot_id" name="manual_bank_payment_screenshot_id"><span id="mbp-upload-status" style="display:none; color: green; margin-top: 5px;"></span></p>';
            echo '</fieldset>';
        }

        public function validate_fields()
        {
            if (empty($_POST['manual_bank_payment_transaction_id'])) {
                wc_add_notice(__('Transaction ID is a required field.', 'wc-manual-bank-payment'), 'error');
                return false;
            }
            if (empty($_POST['manual_bank_payment_card_last_4'])) {
                wc_add_notice(__('Card last 4 digits is a required field.', 'wc-manual-bank-payment'), 'error');
                return false;
            }
            $last4 = sanitize_text_field(wp_unslash($_POST['manual_bank_payment_card_last_4']));
            if (!preg_match('/^\d{4}$/', $last4)) {
                wc_add_notice(__('Card last 4 digits must be exactly 4 digits.', 'wc-manual-bank-payment'), 'error');
                return false;
            }
            return true;
        }

        public function process_payment($order_id)
        {
            $order = wc_get_order($order_id);
            $transaction_id = sanitize_text_field(wp_unslash($_POST['manual_bank_payment_transaction_id']));
            $card_last_4 = sanitize_text_field(wp_unslash($_POST['manual_bank_payment_card_last_4']));
            $order->update_meta_data('_manual_bank_payment_transaction_id', $transaction_id);
            $order->update_meta_data('_manual_bank_payment_card_last_4', $card_last_4);
            if (!empty($_POST['manual_bank_payment_screenshot_id'])) {
                $attachment_id = absint($_POST['manual_bank_payment_screenshot_id']);
                $screenshot_url = wp_get_attachment_url($attachment_id);
                if ($screenshot_url) {
                    $order->update_meta_data('_manual_bank_payment_screenshot_id', $attachment_id);
                    $order->update_meta_data('_manual_bank_payment_screenshot', $screenshot_url);
                }
            }
            $order->update_status('on-hold', __('Awaiting bank payment verification.', 'wc-manual-bank-payment'));
            wc_reduce_stock_levels($order_id);
            WC()->cart->empty_cart();
            $order->save();
            return array('result' => 'success', 'redirect' => $this->get_return_url($order));
        }
    }

    add_filter('woocommerce_payment_gateways', function ($gateways) {
        $gateways[] = 'WC_Gateway_Manual_Bank_Payment';
        return $gateways;
    });
});

/**
 * Handle AJAX file upload
 */
add_action('wp_ajax_mbp_upload_screenshot', 'handle_mbp_screenshot_upload');
add_action('wp_ajax_nopriv_mbp_upload_screenshot', 'handle_mbp_screenshot_upload');

function handle_mbp_screenshot_upload()
{
    check_ajax_referer('mbp-upload-nonce', 'nonce');
    if (!empty($_FILES['file'])) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        $attachment_id = media_handle_upload('file', 0);
        if (is_wp_error($attachment_id)) {
            wp_send_json_error(array('message' => $attachment_id->get_error_message()));
        } else {
            wp_send_json_success(array('attachment_id' => $attachment_id));
        }
    } else {
        wp_send_json_error(array('message' => __('No file was uploaded.', 'wc-manual-bank-payment')));
    }
    wp_die();
}

// =========================================================================
//      নতুন কোড: ডেটা দেখানোর জন্য ফাংশন এবং হুক (ক্লাসের বাইরে)
// =========================================================================

/**
 * Frontend: Show payment details on "Thank You" and "View Order" pages.
 */
function mbp_display_order_meta_frontend($order)
{
    if (!$order instanceof WC_Order || 'manual_bank_payment' !== $order->get_payment_method()) {
        return;
    }

    $transaction_id = $order->get_meta('_manual_bank_payment_transaction_id');
    $card_last_4 = $order->get_meta('_manual_bank_payment_card_last_4');
    $screenshot_url = $order->get_meta('_manual_bank_payment_screenshot');

    // শুধুমাত্র যদি কোনো ডেটা থাকে, তবেই সেকশনটি দেখাবে
    if ($transaction_id || $card_last_4 || $screenshot_url) {
        echo '<section class="woocommerce-order-bank-details"><h2>' . esc_html__('Bank Payment Details', 'wc-manual-bank-payment') . '</h2><table class="woocommerce-table shop_table bank_details">';
        if ($transaction_id) {
            echo '<tr><th>' . esc_html__('Transaction ID', 'wc-manual-bank-payment') . '</th><td>' . esc_html($transaction_id) . '</td></tr>';
        }
        if ($card_last_4) {
            echo '<tr><th>' . esc_html__('Card Last 4 Digits', 'wc-manual-bank-payment') . '</th><td>' . esc_html($card_last_4) . '</td></tr>';
        }
        if ($screenshot_url) {
            echo '<tr><th>' . esc_html__('Payment Screenshot', 'wc-manual-bank-payment') . '</th><td><a href="' . esc_url($screenshot_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View Screenshot', 'wc-manual-bank-payment') . '</a></td></tr>';
        }
        echo '</table></section>';
    }
}
add_action('woocommerce_order_details_after_order_table', 'mbp_display_order_meta_frontend', 20, 1);

/**
 * Admin: Show payment details in the admin order edit page.
 */
function mbp_display_order_meta_admin($order)
{
    if (!$order instanceof WC_Order || 'manual_bank_payment' !== $order->get_payment_method()) {
        return;
    }

    $transaction_id = $order->get_meta('_manual_bank_payment_transaction_id');
    $card_last_4 = $order->get_meta('_manual_bank_payment_card_last_4');
    $screenshot_url = $order->get_meta('_manual_bank_payment_screenshot');

    // শুধুমাত্র যদি কোনো ডেটা থাকে, তবেই ব্লকটি দেখাবে
    if ($transaction_id || $card_last_4 || $screenshot_url) {
        echo '<div class="order_data_column">';
        echo '<h3>' . esc_html__('Bank Payment Details', 'wc-manual-bank-payment') . '</h3>';
        if ($transaction_id) {
            echo '<p><strong>' . esc_html__('Transaction ID:', 'wc-manual-bank-payment') . '</strong> ' . esc_html($transaction_id) . '</p>';
        }
        if ($card_last_4) {
            echo '<p><strong>' . esc_html__('Card Last 4 Digits:', 'wc-manual-bank-payment') . '</strong> ' . esc_html($card_last_4) . '</p>';
        }
        if ($screenshot_url) {
            echo '<p><strong>' . esc_html__('Payment Screenshot:', 'wc-manual-bank-payment') . '</strong> <a href="' . esc_url($screenshot_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View Screenshot', 'wc-manual-bank-payment') . '</a></p>';
        }
        echo '</div>';
    }
}
add_action('woocommerce_admin_order_data_after_billing_address', 'mbp_display_order_meta_admin', 10, 1);

/**
 * Emails: Add payment details to WooCommerce order emails.
 */
function mbp_display_order_meta_email($order, $sent_to_admin, $plain_text)
{
    if (!$order instanceof WC_Order || 'manual_bank_payment' !== $order->get_payment_method()) {
        return;
    }

    $transaction_id = $order->get_meta('_manual_bank_payment_transaction_id');
    $card_last_4 = $order->get_meta('_manual_bank_payment_card_last_4');
    $screenshot_url = $order->get_meta('_manual_bank_payment_screenshot');

    // শুধুমাত্র যদি কোনো ডেটা থাকে, তবেই দেখাবে
    if ($transaction_id || $card_last_4 || $screenshot_url) {
        if ($plain_text) {
            echo "\n" . '=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=' . "\n\n";
            echo esc_html(strtoupper(__('Bank Payment Details', 'wc-manual-bank-payment'))) . "\n";
            if ($transaction_id)
                echo esc_html__('Transaction ID:', 'wc-manual-bank-payment') . ' ' . esc_html($transaction_id) . "\n";
            if ($card_last_4)
                echo esc_html__('Card Last 4 Digits:', 'wc-manual-bank-payment') . ' ' . esc_html($card_last_4) . "\n";
            if ($screenshot_url)
                echo esc_html__('Payment Screenshot:', 'wc-manual-bank-payment') . ' ' . esc_url($screenshot_url) . "\n";
            echo "\n" . '=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=' . "\n\n";
        } else {
            echo '<h2>' . esc_html__('Bank Payment Details', 'wc-manual-bank-payment') . '</h2><ul style="list-style-type: none; padding-left: 0;">';
            if ($transaction_id)
                echo '<li><strong>' . esc_html__('Transaction ID:', 'wc-manual-bank-payment') . '</strong> ' . esc_html($transaction_id) . '</li>';
            if ($card_last_4)
                echo '<li><strong>' . esc_html__('Card Last 4 Digits:', 'wc-manual-bank-payment') . '</strong> ' . esc_html($card_last_4) . '</li>';
            if ($screenshot_url)
                echo '<li><strong>' . esc_html__('Payment Screenshot:', 'wc-manual-bank-payment') . '</strong> <a href="' . esc_url($screenshot_url) . '">' . esc_html__('View Screenshot', 'wc-manual-bank-payment') . '</a></li>';
            echo '</ul>';
        }
    }
}
add_action('woocommerce_email_order_meta', 'mbp_display_order_meta_email', 15, 3);