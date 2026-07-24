<?php
/**
 * Plugin Name: U.CASH Pay for GiveWP
 * Plugin URI: https://pay.u.cash
 * Description: Accept crypto + cards via U.CASH Pay as a GiveWP donation gateway. Non-custodial.
 * Version: 0.1.0
 * Author: UdotCASH
 * Author URI: https://u.cash
 * License: GPL2
 * Text Domain: ucashpay-givewp
 *
 * Status: integration scaffold. GiveWP's $purchase_data shape and some helper names
 * can vary between GiveWP versions — confirm against your installed version and adjust
 * the gateway hook / payment-creation calls if needed.
 */

if (!defined('ABSPATH')) {
	exit;
}

define('UCASHPAY_GIVEWP_VERSION', '0.1.0');
require_once __DIR__ . '/includes/ucashpay-integration.php';

/* ---------------- Settings (WP options) ---------------- */

add_action('admin_menu', function () {
	add_options_page('U.CASH Pay for GiveWP', 'U.CASH Pay (GiveWP)', 'manage_options', 'ucashpay-givewp', 'ucashpay_givewp_settings');
});
add_action('admin_init', function () {
	register_setting('ucashpay_givewp', 'ucashpay_cloud_token', ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field']);
	register_setting('ucashpay_givewp', 'ucashpay_webhook_secret', ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field']);
	register_setting('ucashpay_givewp', 'ucashpay_base_url', ['type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => 'https://pay.u.cash']);
});
function ucashpay_givewp_settings() {
	?>
	<div class="wrap"><h1>U.CASH Pay for GiveWP</h1>
	<form method="post" action="options.php">
		<?php settings_fields('ucashpay_givewp'); ?>
		<table class="form-table">
			<tr><th>Store Cloud Token</th><td><input type="text" name="ucashpay_cloud_token" value="<?php echo esc_attr(get_option('ucashpay_cloud_token')); ?>" class="regular-text" /></td></tr>
			<tr><th>Store Webhook Secret</th><td><input type="text" name="ucashpay_webhook_secret" value="<?php echo esc_attr(get_option('ucashpay_webhook_secret')); ?>" class="regular-text" /></td></tr>
			<tr><th>Base URL</th><td><input type="url" name="ucashpay_base_url" value="<?php echo esc_attr(get_option('ucashpay_base_url', 'https://pay.u.cash')); ?>" class="regular-text" /></td></tr>
		</table>
		<?php submit_button(); ?>
	</form>
	<p>Webhook URL (pay.u.cash → Account → Stores → Webhook URL): <code><?php echo esc_html(rest_url('ucashpay-givewp/v1/webhook')); ?></code></p>
	</div>
	<?php
}

/* ---------------- Register the gateway ---------------- */

add_filter('give_payment_gateways', function ($gateways) {
	$gateways['ucashpay'] = [
		'admin_label'    => __('U.CASH Pay', 'ucashpay-givewp'),
		'checkout_label' => __('Crypto / Card (U.CASH Pay)', 'ucashpay-givewp'),
		'supports'       => [],
	];
	return $gateways;
});

/* ---------------- Process a donation ---------------- */

add_action('give_gateway_ucashpay', function ($purchase_data) {
	$form_id = $purchase_data['post_data']['give-form-id'] ?? 0;
	$payment_id = function_exists('give_insert_payment') ? give_insert_payment($purchase_data) : 0;

	if (!$payment_id) {
		if (function_exists('give_send_back_to_checkout')) {
			give_send_back_to_checkout('?payment-mode=ucashpay');
		}
		return;
	}
	if (function_exists('give_update_payment_status')) {
		give_update_payment_status($payment_id, 'pending');
	}

	$cloud  = get_option('ucashpay_cloud_token');
	$base   = get_option('ucashpay_base_url', 'https://pay.u.cash');
	$sdk    = new UcashPayIntegration($cloud, $base);
	$title  = $purchase_data['post_data']['give-form-title'] ?? 'Donation';
	$amount = isset($purchase_data['price']) ? $purchase_data['price'] : '';
	$curr   = function_exists('give_get_currency') ? give_get_currency($form_id) : 'USD';
	$redir  = function_exists('give_get_success_page_uri') ? give_get_success_page_uri() : '';

	$r = $sdk->createCheckout($amount, $curr, $payment_id, $title, $redir);

	if (!empty($r['ok']) && !empty($r['payment_url'])) {
		wp_redirect($r['payment_url']);
		exit;
	}

	if (function_exists('give_record_gateway_error')) {
		give_record_gateway_error('U.CASH Pay', 'Failed to create checkout');
	}
	if (function_exists('give_send_back_to_checkout')) {
		give_send_back_to_checkout('?payment-mode=ucashpay');
	}
});

/* ---------------- Webhook → mark donation complete ---------------- */

add_action('rest_api_init', function () {
	register_rest_route('ucashpay-givewp/v1', '/webhook', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function (WP_REST_Request $request) {
			$sdk = new UcashPayIntegration(get_option('ucashpay_cloud_token'), get_option('ucashpay_base_url', 'https://pay.u.cash'));
			$sig = $request->get_header('x-webhook-signature') ?: $request->get_header('x_webhook_signature');
			$r = $sdk->verifyWebhook($request->get_body(), $sig, get_option('ucashpay_webhook_secret'));
			if (empty($r['verified'])) {
				return new WP_REST_Response(['error' => $r['error'] ?? 'failed'], 401);
			}
			$payload = $r['transaction'] ?? [];
			$tx      = $payload['transaction'] ?? $payload;
			$pid     = $tx['external_reference'] ?? 0;
			if ($pid && function_exists('give_update_payment_status')) {
				give_update_payment_status((int) $pid, 'publish');
			}
			return ['ok' => true];
		},
	]);
});
