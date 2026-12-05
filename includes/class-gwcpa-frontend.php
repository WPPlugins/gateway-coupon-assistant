<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GWCPA_Frontend {

	private $discount_totals = array();

	private $calculating_totals = false;

	public function __construct() {
		add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate_coupon_on_apply' ), 20, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'revalidate_and_remove_on_update' ), 100 );
		add_action( 'woocommerce_after_calculate_totals', array( $this, 'finish_discount_calculation' ), 100 );
		add_filter( 'woocommerce_coupon_get_discount_amount', array( $this, 'apply_discount_cap' ), 10, 5 );
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'display_banner_location_1' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_banner_location_2' ), 5 );
		add_action( 'woocommerce_before_cart_totals', array( $this, 'display_banner_location_3' ) );
		add_filter( 'render_block', array( $this, 'render_banner_in_blocks' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_gwcpa_apply_coupon', array( $this, 'ajax_apply_coupon' ) );
		add_action( 'wp_ajax_nopriv_gwcpa_apply_coupon', array( $this, 'ajax_apply_coupon' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout_gateway' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_store_api_gateway' ), 10, 2 );
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api_update' ) );
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->register_store_api_update();
		}
	}

	public function ajax_apply_coupon() {
		check_ajax_referer( 'gwcpa-nonce', 'security' );

		if ( ! WC()->cart || ! WC()->session || ! isset( $_POST['coupon_code'] ) || ! is_string( $_POST['coupon_code'] ) ) {
			wp_send_json_error();
		}

		$coupon_code = wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) );

		if ( WC()->cart->has_discount( $coupon_code ) ) {
			wp_send_json_success();
		}

		if ( WC()->cart->apply_coupon( $coupon_code ) ) {
			wp_send_json_success();
		} else {
			wp_send_json_error();
		}

	}

	public function register_store_api_update() {
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => 'gateway-coupon-assistant',
					'callback'  => array( $this, 'update_store_api_gateway' ),
				)
			);
		}
	}

	public function update_store_api_gateway( $data ) {
		if ( ! WC()->session || ! is_array( $data ) || ! isset( $data['payment_method'] ) || ! is_string( $data['payment_method'] ) ) {
			return;
		}

		$gateway  = sanitize_text_field( $data['payment_method'] );
		$gateways = WC()->payment_gateways->get_available_payment_gateways();

		if ( isset( $gateways[ $gateway ] ) ) {
			WC()->session->set( 'chosen_payment_method', $gateway );
		}
	}

	public function validate_coupon_on_apply( $is_valid, $coupon ) {
		if ( ! $is_valid ) {
			return $is_valid;
		}

		$user_error = $this->get_user_restriction_error( $coupon );
		if ( $user_error ) {
			throw new Exception( esc_html( $user_error ) );
		}

		$required_gateways = $coupon->get_meta( GWCPA_META_KEY );

		if ( empty( $required_gateways ) ) {
			return true;
		}

		$chosen_gateway = WC()->session ? WC()->session->get( 'chosen_payment_method' ) : '';

		if ( ! empty( $chosen_gateway ) && ! in_array( $chosen_gateway, (array) $required_gateways, true ) ) {
			throw new Exception( esc_html( $this->get_validation_error_message( $coupon, false ) ) );
		}

		return true;
	}

	private function get_user_restriction_error( $coupon ) {
		$allowed = $coupon->get_meta( '_gwcpa_allowed_user_ids' );
		if ( empty( $allowed ) ) {
			return '';
		}

		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return __( 'Please log in to the account assigned to this coupon.', 'gateway-coupon-assistant' );
		}

		if ( ! in_array( $user_id, array_map( 'absint', (array) $allowed ), true ) ) {
			return __( 'This coupon is not assigned to your account.', 'gateway-coupon-assistant' );
		}

		return '';
	}

	public function revalidate_and_remove_on_update( $cart ) {
		$this->discount_totals = array();
		$this->calculating_totals = true;

		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( ! WC()->session ) {
			return;
		}

		$applied_coupons = $cart->get_applied_coupons();

		if ( empty( $applied_coupons ) ) {
			return;
		}

		$chosen_gateway = WC()->session->get( 'chosen_payment_method' );

		foreach ( $applied_coupons as $coupon_code ) {
			$coupon            = new WC_Coupon( $coupon_code );
			$required_gateways = $coupon->get_meta( GWCPA_META_KEY );
			$user_error        = $this->get_user_restriction_error( $coupon );

			if ( $user_error ) {
				$cart->remove_coupon( $coupon_code );
				if ( ! wc_has_notice( $user_error, 'error' ) ) {
					wc_add_notice( esc_html( $user_error ), 'error' );
				}
				continue;
			}

			if ( ! empty( $chosen_gateway ) && ! empty( $required_gateways ) && ! in_array( $chosen_gateway, (array) $required_gateways, true ) ) {
				$cart->remove_coupon( $coupon_code );
				$this->add_validation_notice( $coupon );
			}
		}
	}

	public function add_validation_notice( $coupon ) {
		$error_message = $this->get_validation_error_message( $coupon );

		if ( ! wc_has_notice( $error_message, 'error' ) ) {
			wc_add_notice( $error_message, 'error' );
		}
	}

	public function get_validation_error_message( $coupon, $with_html = true ) {
		$settings       = get_option( GWCPA_OPTION_NAME, array() );
		$default_error  = __( 'Sorry, the coupon code {coupon_code} is only valid for payment with {gateway_names}.', 'gateway-coupon-assistant' );
		$error_template = ! empty( $settings['validation_error_message'] ) ? sanitize_textarea_field( $settings['validation_error_message'] ) : $default_error;

		$required_gateways = $coupon->get_meta( GWCPA_META_KEY );
		$gateways_db       = WC()->payment_gateways->payment_gateways();
		$gateway_names     = array();

		foreach ( (array) $required_gateways as $gateway_id ) {
			if ( isset( $gateways_db[ $gateway_id ] ) ) {
				$gateway_names[] = $gateways_db[ $gateway_id ]->get_title();
			} else {
				$gateway_names[] = (string) $gateway_id;
			}
		}

		$separator         = ' ' . _x( 'or', 'gateway separator', 'gateway-coupon-assistant' ) . ' ';
		$gateway_names_str = implode( $separator, $gateway_names );

		if ( $with_html ) {
			$replacements = array(
				'{coupon_code}'   => '<code>' . esc_html( $coupon->get_code() ) . '</code>',
				'{gateway_names}' => '<strong>' . esc_html( $gateway_names_str ) . '</strong>',
			);
		} else {
			$replacements = array(
				'{coupon_code}'   => $coupon->get_code(),
				'{gateway_names}' => wp_strip_all_tags( $gateway_names_str ),
			);
		}

		return str_replace( array_keys( $replacements ), array_values( $replacements ), $error_template );
	}

	public function apply_discount_cap( $discount, $discounting_amount, $cart_item, $single, $coupon ) {
		if ( ! $coupon->is_type( 'percent' ) ) {
			return $discount;
		}

		$discount_cap = $coupon->get_meta( '_gwcpa_discount_cap' );

		if ( ! is_numeric( $discount_cap ) || $discount_cap <= 0 ) {
			return $discount;
		}

		$code      = $coupon->get_code();
		$used      = $this->calculating_totals && isset( $this->discount_totals[ $code ] ) ? $this->discount_totals[ $code ] : 0;
		$precision = pow( 10, wc_get_price_decimals() );
		$remaining = max( 0, (int) round( (float) $discount_cap * $precision ) - $used );
		$quantity  = $single && isset( $cart_item['quantity'] ) ? max( 1, (int) $cart_item['quantity'] ) : 1;
		$units     = min( max( 0, (int) round( $discount * $precision ) ), (int) floor( $remaining / $quantity ) );

		if ( $this->calculating_totals ) {
			$this->discount_totals[ $code ] = $used + $units * $quantity;
		}

		$capped_discount = $units / $precision;

		if ( $this->calculating_totals && $units > 0 && $units * $quantity === $remaining ) {
			$rounding_adjustment = pow( 10, -wc_get_rounding_precision() );
			return max( 0, $capped_discount - $rounding_adjustment );
		}

		return $capped_discount;
	}

	public function finish_discount_calculation() {
		$this->calculating_totals = false;
	}

	public function validate_checkout_gateway( $data, $errors ) {
		if ( ! WC()->cart ) {
			return;
		}

		$gateway = isset( $data['payment_method'] ) ? $data['payment_method'] : '';

		foreach ( WC()->cart->get_coupons() as $coupon ) {
			$user_error = $this->get_user_restriction_error( $coupon );
			if ( $user_error ) {
				$errors->add( 'gwcpa_invalid_user', esc_html( $user_error ) );
			}
			$required = $coupon->get_meta( GWCPA_META_KEY );

			if ( ! empty( $required ) && ! in_array( $gateway, (array) $required, true ) ) {
				$errors->add( 'gwcpa_invalid_gateway', esc_html( $this->get_validation_error_message( $coupon, false ) ) );
			}
		}
	}

	public function validate_store_api_gateway( $order, $request ) {
		if ( 'POST' !== $request->get_method() ) {
			return;
		}

		foreach ( $order->get_coupon_codes() as $code ) {
			$coupon   = new WC_Coupon( $code );
			$user_error = $this->get_user_restriction_error( $coupon );
			if ( $user_error ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'gwcpa_invalid_user', esc_html( $user_error ), 400 );
			}
			$required = $coupon->get_meta( GWCPA_META_KEY );

			if ( ! empty( $required ) && ! in_array( $order->get_payment_method(), (array) $required, true ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'gwcpa_invalid_gateway',
					esc_html( $this->get_validation_error_message( $coupon, false ) ),
					400
				);
			}
		}
	}

	public function display_banner_location_1() {
		$this->display_banner_location( 1 );
	}

	public function display_banner_location_2() {
		if ( is_checkout() ) {
			$this->display_banner_location( 2 );
		}
	}

	public function display_banner_location_3() {
		if ( is_cart() ) {
			$this->display_banner_location( 3 );
		}
	}

	private function display_banner_location( $location ) {
		$settings = get_option( GWCPA_OPTION_NAME, array() );
		$key      = 'location_' . $location;

		if ( empty( $settings[ $key . '_enabled' ] ) ) {
			return;
		}

		$settings['visibility'] = isset( $settings[ $key . '_visibility' ] ) ? $settings[ $key . '_visibility' ] : 'all';
		$this->render_banner_html( $settings );
	}

	public function render_banner_in_blocks( $block_content, $block ) {
		if ( is_admin() || empty( $block['blockName'] ) || ! in_array( $block['blockName'], array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
			return $block_content;
		}

		ob_start();

		if ( 'woocommerce/cart' === $block['blockName'] ) {
			$this->display_banner_location( 3 );
		} elseif ( 'woocommerce/checkout' === $block['blockName'] ) {
			$settings = get_option( GWCPA_OPTION_NAME, array() );
			$this->display_banner_location( ! empty( $settings['location_2_enabled'] ) ? 2 : 1 );
		}

		return ob_get_clean() . $block_content;
	}

	public function render_banner_html( $settings ) {
		if ( empty( $settings['featured_coupon_code'] ) ) {
			return;
		}

		$coupon_code = sanitize_text_field( $settings['featured_coupon_code'] );
		$coupon      = new WC_Coupon( $coupon_code );

		if ( ! $coupon->get_id() || 'publish' !== $coupon->get_status() || ! wc_coupons_enabled() || $this->get_user_restriction_error( $coupon ) ) {
			return;
		}

		$expires = $coupon->get_date_expires();

		if ( ( $expires && time() > $expires->getTimestamp() ) || ( $coupon->get_usage_limit() && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) ) {
			return;
		}

		if ( WC()->cart ) {
			$discounts = new WC_Discounts( WC()->cart );
			$removed = remove_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate_coupon_on_apply' ), 20 );
			try {
				$valid = $discounts->is_coupon_valid( $coupon );
			} finally {
				if ( $removed ) {
					add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate_coupon_on_apply' ), 20, 2 );
				}
			}
			if ( is_wp_error( $valid ) ) {
				return;
			}
		}

		$template      = isset( $settings['banner_template'] ) ? sanitize_key( $settings['banner_template'] ) : 'style1';
		$primary_color = isset( $settings['primary_color'] ) ? sanitize_hex_color( $settings['primary_color'] ) : '#26a69a';
		$text_color    = isset( $settings['text_color'] ) ? sanitize_hex_color( $settings['text_color'] ) : '#ffffff';
		$accent_color  = isset( $settings['accent_color'] ) ? sanitize_hex_color( $settings['accent_color'] ) : '#f2bf1a';
		$template      = in_array( $template, array( 'style1', 'style2', 'style3' ), true ) ? $template : 'style1';
		$primary_color = $primary_color ? $primary_color : '#26a69a';
		$text_color    = $text_color ? $text_color : '#ffffff';
		$accent_color  = $accent_color ? $accent_color : '#f2bf1a';

		if ( 'style3' === $template ) {
			$coupon_code_html = sprintf(
				"<a href='#' class='gwcpa-apply-coupon-trigger' data-coupon-code='%s' style='background-color: %s; color: %s; padding: 2px 8px; margin: 0 5px; border-radius: 4px; cursor: pointer; display: inline-block; text-decoration: none; font-weight: bold; vertical-align: middle;'>%s</a>",
				esc_attr( $coupon_code ),
				esc_attr( $text_color ),
				esc_attr( $primary_color ),
				esc_html( $coupon_code )
			);
		} elseif ( 'style2' === $template ) {
			$coupon_code_html = sprintf(
				"<a href='#' class='gwcpa-apply-coupon-trigger' data-coupon-code='%s' style='color: %s; border: 1px dashed %s; padding: 2px 8px; border-radius: 4px; text-decoration: none; font-weight: bold; display: inline-block; vertical-align: middle;'>%s</a>",
				esc_attr( $coupon_code ),
				esc_attr( $primary_color ),
				esc_attr( $primary_color ),
				esc_html( $coupon_code )
			);
		} else {
			$coupon_code_html = sprintf(
				"<a href='#' class='gwcpa-apply-coupon-trigger' data-coupon-code='%s' style='color: %s; border: 1px dashed %s; padding: 2px 8px; border-radius: 4px; text-decoration: none; font-weight: bold; display: inline-block; vertical-align: middle;'>%s</a>",
				esc_attr( $coupon_code ),
				esc_attr( $text_color ),
				esc_attr( $text_color ),
				esc_html( $coupon_code )
			);
		}

		$coupon_amount     = ( 'percent' === $coupon->get_discount_type() ) ? $coupon->get_amount() . '%' : wc_price( $coupon->get_amount() );
		$required_gateways = $coupon->get_meta( GWCPA_META_KEY );

		$replacements = array(
			'{coupon_amount}' => '<strong>' . wp_kses_post( $coupon_amount ) . '</strong>',
			'{coupon_code}'   => $coupon_code_html,
		);

		if ( ! empty( $required_gateways ) && is_array( $required_gateways ) ) {
			$gateways_db   = WC()->payment_gateways->payment_gateways();
			$names         = array();

			foreach ( $required_gateways as $id ) {
				if ( isset( $gateways_db[ $id ] ) ) {
					$names[] = $gateways_db[ $id ]->get_title();
				} else {
					$names[] = (string) $id;
				}
			}

			$gateway_names = '';
			if ( ! empty( $names ) ) {
				$separator     = ' ' . _x( 'or', 'gateway separator', 'gateway-coupon-assistant' ) . ' ';
				$gateway_names = implode( $separator, $names );
			}

			$banner_message_template = ! empty( $settings['banner_message'] ) ? $settings['banner_message'] : __( 'Get {coupon_amount} OFF with code {coupon_code} when you pay with {gateway_names}.', 'gateway-coupon-assistant' );
			$gateway_names_styled    = ( 'style3' === $template )
				? sprintf( "<strong style='color: %s;'>%s</strong>", esc_attr( $accent_color ), esc_html( $gateway_names ) )
				: '<strong>' . esc_html( $gateway_names ) . '</strong>';

			$replacements['{gateway_names}'] = $gateway_names_styled;
		} else {
			$banner_message_template = ! empty( $settings['banner_message_no_gateway'] ) ? $settings['banner_message_no_gateway'] : __( 'Get {coupon_amount} OFF with code {coupon_code}.', 'gateway-coupon-assistant' );
		}

		$message = str_replace( array_keys( $replacements ), array_values( $replacements ), $banner_message_template );

		$visibility = isset( $settings['visibility'] ) && in_array( $settings['visibility'], array( 'desktop', 'mobile' ), true ) ? $settings['visibility'] : 'all';
		echo '<div class="gwcpa-banner-wrapper gwcpa-visibility-' . esc_attr( $visibility ) . '" style="margin: 20px 0; clear:both;">';

		if ( 'style1' === $template ) {
			printf(
				'<div style="background-color: %s; color: %s; padding: 12px 20px; border-radius: 8px; font-size: 15px;">%s</div>',
				esc_attr( $primary_color ),
				esc_attr( $text_color ),
				wp_kses_post( $message )
			);
		}

		if ( 'style2' === $template ) {
			printf(
				'<div style="border: 2px solid %s; border-radius: 8px; padding: 20px; text-align: center; background-color: #f7f7f7;"><p style="font-size: 16px; margin: 0; color: #333;">%s</p></div>',
				esc_attr( $primary_color ),
				wp_kses_post( $message )
			);
		}

		if ( 'style3' === $template ) {
			printf(
				'<div style="background-color: %s; color: %s; padding: 10px 15px; border-radius: 6px; font-size: 14px; line-height: 1.8; text-align: center;">%s</div>',
				esc_attr( $primary_color ),
				esc_attr( $text_color ),
				wp_kses_post( $message )
			);
		}

		echo '</div>';
	}

	public function enqueue_assets() {
		$dependencies = array( 'jquery' );
		$uses_blocks  = has_block( 'woocommerce/cart' ) || has_block( 'woocommerce/checkout' );
		if ( $uses_blocks ) {
			foreach ( array( 'wp-data', 'wc-blocks-data-store' ) as $handle ) {
				if ( wp_script_is( $handle, 'registered' ) ) {
					$dependencies[] = $handle;
				}
			}
		}

		if ( is_cart() || is_checkout() ) {
			wp_enqueue_style( 'gwcpa-frontend', GWCPA_PLUGIN_URL . 'assets/css/frontend.css', array(), GWCPA_VERSION );
			$script_handle = 'gwcpa-auto-apply-js';

			wp_enqueue_script(
				$script_handle,
				GWCPA_PLUGIN_URL . 'assets/js/gwcpa-auto-apply.js',
				$dependencies,
				GWCPA_VERSION,
				true
			);

			wp_localize_script(
				$script_handle,
				'gwcpa_ajax_vars',
				array(
					'ajax_url'      => admin_url( 'admin-ajax.php' ),
					'nonce'         => wp_create_nonce( 'gwcpa-nonce' ),
					'applying_text' => __( 'Applying...', 'gateway-coupon-assistant' ),
					'applied_text'  => __( 'Applied!', 'gateway-coupon-assistant' ),
					'error_text'    => __( 'Unable to apply this coupon. Check its conditions and try again.', 'gateway-coupon-assistant' ),
				)
			);
		}

		if ( is_checkout() ) {
			if ( $uses_blocks && wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
				$dependencies[] = 'wc-blocks-checkout';
			}
			wp_enqueue_script(
				'gwcpa-checkout-validation-js',
				GWCPA_PLUGIN_URL . 'assets/js/checkout-validation.js',
				$dependencies,
				GWCPA_VERSION,
				true
			);
		}
	}
}
