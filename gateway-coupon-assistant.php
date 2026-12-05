<?php
/**
 * Plugin Name:       Gateway Coupon Assistant
 * Plugin URI:        https://wordpress.org/plugins/gateway-coupon-assistant/
 * Description:       Create and manage WooCommerce coupons that are only valid for specific payment gateways. Display promotional banners to boost sales.
 * Version:           1.3.1
 * Requires Plugins:  woocommerce
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 8.0
 * WC tested up to:   11.1.0
 * Author:            amin hosseini
 * Author URI:        https://profiles.wordpress.org/aminh19/
 * License:           GPL v2 or later
 * Text Domain:       gateway-coupon-assistant
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GWCPA_VERSION', '1.3.1' );
define( 'GWCPA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GWCPA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GWCPA_META_KEY', '_gwcpa_payment_gateways' );
define( 'GWCPA_OPTION_NAME', 'gateway_coupon_assistant_settings' );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

function gwcpa_run_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'gwcpa_woocommerce_not_active_notice' );
		return;
	}

	require_once GWCPA_PLUGIN_DIR . 'includes/class-gwcpa-admin.php';
	require_once GWCPA_PLUGIN_DIR . 'includes/class-gwcpa-frontend.php';

	new GWCPA_Admin();
	new GWCPA_Frontend();
}
add_action( 'plugins_loaded', 'gwcpa_run_plugin', 10 );

function gwcpa_register_translation_path() {
	global $wp_textdomain_registry;

	if ( isset( $wp_textdomain_registry ) && method_exists( $wp_textdomain_registry, 'set_custom_path' ) ) {
		$wp_textdomain_registry->set_custom_path( 'gateway-coupon-assistant', GWCPA_PLUGIN_DIR . 'languages' );
		return;
	}

	$locale = determine_locale();
	$language_pack = WP_LANG_DIR . '/plugins/gateway-coupon-assistant-' . $locale . '.mo';
	$bundled_file  = GWCPA_PLUGIN_DIR . 'languages/gateway-coupon-assistant-' . $locale . '.mo';
	if ( ! is_readable( $language_pack ) && is_readable( $bundled_file ) ) {
		load_textdomain( 'gateway-coupon-assistant', $bundled_file );
	}
}
add_action( 'init', 'gwcpa_register_translation_path', 0 );

function gwcpa_woocommerce_not_active_notice() {
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Gateway Coupon Assistant plugin requires WooCommerce to be installed and active.', 'gateway-coupon-assistant' )
	);
}
