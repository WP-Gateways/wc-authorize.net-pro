<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __FILE__ ) . '/trait-wc-authnet-gateway-helpers.php';

/**
 * WC_Gateway_Authnet class.
 *
 * @extends WC_Payment_Gateway_CC
 */
class WC_Gateway_Authnet extends WC_Payment_Gateway_CC {

	use WC_Authnet_Gateway_Helpers;

	public $capture;
	public $capture_on_status_change;
	public $statement_descriptor;
	public $login_id;
	public $transaction_key;
	public $client_key;
	public $testmode;
	public $logging;
	public $debugging;
	public $line_items;
	public $allowed_card_types;
	public $customer_receipt;
	public $free_api_method;

	/**
	 * The Apple Pay / Google Pay payment being charged by process_wallet_payment(), if any.
	 *
	 * @var WCAPGP_Wallet_Payment|null
	 */
	protected $wallet_payment = null;

	const  ACCEPT_JS_URL_LIVE = 'https://js.authorize.net/v1/Accept.js';
	const  ACCEPT_JS_URL_TEST = 'https://jstest.authorize.net/v1/Accept.js';

	/**
	 * Token fields posted by the WooCommerce Apple Pay and Google Pay extension, and their opaque data descriptors.
	 */
	const WALLET_DESCRIPTORS = array(
		'wcapgp_google_pay_payment_data' => 'COMMON.GOOGLE.INAPP.PAYMENT',
		'wcapgp_apple_pay_payment_data'  => 'COMMON.APPLE.INAPP.PAYMENT',
	);

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->id                 = 'authnet';
		$this->method_title       = __( 'Authorize.net', 'wc-authnet' );
		$this->method_description = $this->get_gateway_description();
		$this->has_fields         = true;

		$this->supports           = array(
			'products',
			'refunds',
			'wcapgp_apple_pay',
			'wcapgp_google_pay',
		);

		// Load the form fields
		$this->init_form_fields();

		// Load the settings.
		$this->init_settings();

		// Get setting values.
		$this->title                	= $this->get_option( 'title' );
		$this->description          	= $this->get_option( 'description' );
		$this->enabled              	= $this->get_option( 'enabled' );
		$this->testmode             	= $this->get_option( 'testmode' ) === 'yes';
		$this->capture              	= $this->get_option( 'capture', 'yes' ) === 'yes';
		$this->capture_on_status_change	= $this->get_option( 'capture_on_status_change', 'yes' ) === 'yes';
		$this->statement_descriptor 	= WC_Authnet_API::descriptor_or_site_name( $this->get_option( 'statement_descriptor' ) );
		$this->login_id             	= $this->get_option( 'login_id' );
		$this->transaction_key      	= $this->get_option( 'transaction_key' );
		$this->client_key           	= $this->get_option( 'client_key' );
		$this->logging              	= $this->get_option( 'logging' ) === 'yes';
		$this->debugging            	= $this->get_option( 'debugging' ) === 'yes';
		$this->line_items   			= $this->get_option( 'line_items' ) === 'yes';
		$this->allowed_card_types   	= $this->get_option( 'allowed_card_types', array() );
		$this->customer_receipt     	= $this->get_option( 'customer_receipt' ) === 'yes';
		$this->free_api_method      	= $this->get_option( 'free_api_method' );

		if ( $this->testmode ) {
			$this->description .= "\n\n<strong>" . __( 'TEST MODE ENABLED', 'wc-authnet' ) . "</strong>\n";
			$this->description .= sprintf( __( 'In test mode, you can use the card number 4111111111111111 with any CVC and a valid expiration date or check the %sAuthorize.net Testing Guide%s for more card numbers and generate various test scenarios before going live.', 'wc-authnet' ), '<a href="https://developer.authorize.net/hello_world/testing_guide/" target="_blank">', '</a>' );
		}

		if ( $this->client_key ) {
			$this->supports[] = 'tokenization';
		}

		WC_Authnet_API::set_login_id( $this->login_id );
		WC_Authnet_API::set_transaction_key( $this->transaction_key );
		WC_Authnet_API::set_testmode( $this->testmode );
		WC_Authnet_API::set_logging( $this->logging );
		WC_Authnet_API::set_debugging( $this->debugging );
		WC_Authnet_API::set_statement_descriptor( $this->statement_descriptor );

		// Hooks
		add_action( 'wp_enqueue_scripts', array( $this, 'payment_scripts' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

	}

	/**
	 * The settings page: the docs line above the description, and the sandbox note and upgrade pitch below it.
	 */
	public function admin_options() {
		// The docs line, the wallet line and the notes are added only here: the Payments list shows the description as plain text,
		// where they would run into it.
		$description              = $this->method_description;
		$this->method_description = WC_Authnet::docs_link() . WC_Authnet::wallet_line() . $description . $this->get_settings_note();
		parent::admin_options();
		$this->method_description = $description;
	}

	/**
	 * Plain-text summary of the gateway: its description in WooCommerce's Payments list and on the settings page.
	 *
	 * @return string
	 */
	public function get_gateway_description() {
		return __( 'Customers pay by credit or debit card through Authorize.net.', 'wc-authnet' );
	}

	/**
	 * HTML shown below the description on the settings page only: how to test in the sandbox and the upgrade pitch.
	 *
	 * @return string
	 */
	protected function get_settings_note() {
		return WC_Authnet::sandbox_note() . '<h3>' . __( 'Upgrade to Enterprise', 'wc-authnet' ) . '</h3><p>' . sprintf( __( 'Enterprise version is a full blown plugin that provides support for <strong>processing subscriptions, pre-orders, one click upsells and payment via saved cards or bank accounts</strong>. Some of these functionalities require <strong>other premium plugins</strong> that are mentioned on the page linked below. No card details or other sensitive data is stored on your site.<br/><br/><a href="%s" target="_blank">Click here</a> to upgrade to Enterprise version or to know more about it.', 'wc-authnet' ), wc_authnet_fs()->get_upgrade_url() ) . '</p>';
	}

	/**
	 * get_icon function.
	 *
	 * @access public
	 * @return string
	 */
	public function get_icon() {
		$icon = '';
		if ( in_array( 'visa', $this->allowed_card_types ) ) {
			$icon .= '<img style="margin-left: 0.3em" src="' . WC_HTTPS::force_https_url( WC()->plugin_url() . '/assets/images/icons/credit-cards/visa.svg' ) . '" alt="Visa" width="32" />';
		}
		if ( in_array( 'mastercard', $this->allowed_card_types ) ) {
			$icon .= '<img style="margin-left: 0.3em" src="' . WC_HTTPS::force_https_url( WC()->plugin_url() . '/assets/images/icons/credit-cards/mastercard.svg' ) . '" alt="Mastercard" width="32" />';
		}
		if ( in_array( 'amex', $this->allowed_card_types ) ) {
			$icon .= '<img style="margin-left: 0.3em" src="' . WC_HTTPS::force_https_url( WC()->plugin_url() . '/assets/images/icons/credit-cards/amex.svg' ) . '" alt="Amex" width="32" />';
		}
		if ( in_array( 'discover', $this->allowed_card_types ) ) {
			$icon .= '<img style="margin-left: 0.3em" src="' . WC_HTTPS::force_https_url( WC()->plugin_url() . '/assets/images/icons/credit-cards/discover.svg' ) . '" alt="Discover" width="32" />';
		}
		if ( in_array( 'jcb', $this->allowed_card_types ) ) {
			$icon .= '<img style="margin-left: 0.3em" src="' . WC_HTTPS::force_https_url( WC()->plugin_url() . '/assets/images/icons/credit-cards/jcb.svg' ) . '" alt="JCB" width="32" />';
		}
		if ( in_array( 'diners-club', $this->allowed_card_types ) ) {
			$icon .= '<img style="margin-left: 0.3em" src="' . WC_HTTPS::force_https_url( WC()->plugin_url() . '/assets/images/icons/credit-cards/diners.svg' ) . '" alt="Diners Club" width="32" />';
		}

		return apply_filters( 'woocommerce_gateway_icon', $icon, $this->id );
	}

	/**
	 * Check if SSL is enabled and notify the user
	 */
	public function admin_notices() {
		if ( $this->enabled == 'no' ) {
			return;
		}

		// Check required fields
		if ( ! $this->login_id ) {
			echo '<div class="error"><p>' . sprintf( __( 'Gateway error: Please enter your API Login ID <a href="%s">here</a>', 'wc-authnet' ), admin_url( 'admin.php?page=wc-settings&tab=checkout&section=authnet' ) ) . '</p></div>';

			return;

		} elseif ( ! $this->transaction_key ) {
			echo '<div class="error"><p>' . sprintf( __( 'Gateway error: Please enter your Transaction Key <a href="%s">here</a>', 'wc-authnet' ), admin_url( 'admin.php?page=wc-settings&tab=checkout&section=authnet' ) ) . '</p></div>';

			return;
		}

		// Without a Public Client Key, Accept.js doesn't tokenize at checkout and the details reach this server.
		if ( ! $this->client_key ) {
			echo '<div class="notice notice-warning"><p>' . sprintf(
				/* translators: %s: URL of the Authorize.net card settings. */
				__( 'Authorize.net has no Public Client Key, so card numbers and CVV codes are sent to your server instead of being tokenized by Authorize.net in the browser. This widens your PCI compliance scope. <a href="%s">Set your Public Client Key</a>.', 'wc-authnet' ),
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=authnet' ) )
			) . '</p></div>';
		}

		// Show message if enabled and FORCE SSL is disabled and WordpressHTTPS plugin is not detected
		if ( ! wc_checkout_is_https() ) {
			echo '<div class="notice notice-warning"><p>' . sprintf( __( 'Authorize.net is enabled, but an SSL certificate is not detected. Your checkout may not be secure! Please ensure your server has a valid <a href="%1$s" target="_blank">SSL certificate</a>', 'wc-authnet' ), 'https://en.wikipedia.org/wiki/Transport_Layer_Security' ) . '</p></div>';
		}
	}

	/**
	 * Check if this gateway is enabled
	 */
	public function is_available() {

		if ( $this->enabled == "yes" ) {
			// Required fields check
			if ( ! $this->login_id || ! $this->transaction_key ) {
				return false;
			}

			return true;
		}

		return parent::is_available();
	}

	/**
	 * Initialise Gateway Settings Form Fields
	 */
	public function init_form_fields() {

		$this->form_fields = apply_filters( 'wc_authnet_settings', array(
			'enabled'              		=> array(
				'title'       => __( 'Enable/Disable', 'wc-authnet' ),
				'label'       => __( 'Enable Authorize.net', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => '',
				'default'     => 'no',
			),
			'title'                		=> array(
				'title'       => __( 'Title', 'wc-authnet' ),
				'type'        => 'text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'wc-authnet' ),
				'default'     => __( 'Credit card (Authorize.net)', 'wc-authnet' ),
			),
			'description'          		=> array(
				'title'       => __( 'Description', 'wc-authnet' ),
				'type'        => 'textarea',
				'description' => __( 'This controls the description which the user sees during checkout.', 'wc-authnet' ),
				'default'     => sprintf( __( 'Pay with your credit card via %s.', 'wc-authnet' ), $this->method_title ),
			),
			'testmode'             		=> array(
				'title'       => __( 'Sandbox mode', 'wc-authnet' ),
				'label'       => __( 'Enable Sandbox Mode', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => sprintf( esc_html__( 'Check the Authorize.net testing guide %shere%s. This will display "sandbox mode" warning on checkout.', 'wc-authnet' ), '<a href="https://developer.authorize.net/hello_world/testing_guide/" target="_blank">', '</a>' ),
				'default'     => 'yes',
			),
			'login_id'             		=> array(
				'title'       => __( 'API Login ID', 'wc-authnet' ),
				'type'        => 'text',
				'description' => esc_html__( 'Get it from Account → Security Settings → API Credentials & Keys page in your Authorize.net account.', 'wc-authnet' ),
				'default'     => '',
			),
			'transaction_key'      		=> array(
				'title'       => __( 'Transaction Key', 'wc-authnet' ),
				'type'        => 'password',
				'description' => esc_html__( 'Get it from Account → Security Settings → API Credentials & Keys page in your Authorize.net account. For security reasons, you cannot view your Transaction Key, but you will be able to generate a new one.', 'wc-authnet' ),
				'default'     => '',
			),
			'client_key'           		=> array(
				'title'       => __( 'Public Client Key', 'wc-authnet' ),
				'type'        => 'text',
				'description' => esc_html__( 'Get it from Account → Security Settings → Manage Public Client Key page in your Authorize.net account.', 'wc-authnet' ),
				'default'     => '',
			),
			'statement_descriptor' 		=> array(
				'title'       => __( 'Statement Descriptor', 'wc-authnet' ),
				'type'        => 'text',
				'description' => __( 'Extra information about a charge. This will appear in your order description. Defaults to site name.', 'wc-authnet' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'capture'              		=> array(
				'title'       => __( 'Capture', 'wc-authnet' ),
				'label'       => __( 'Capture charge immediately', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => __( 'Whether or not to immediately capture the charge. When unchecked, the charge issues an authorization and will need to be captured later.', 'wc-authnet' ),
				'default'     => 'yes',
			),
			'capture_on_status_change' 	=> array(
				'title'       => '',
				'label'       => __( 'Capture authorized transaction on status change', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => __( 'Whether or not to capture the authorized transaction when you change the order status from "On Hold" to "Processing" or "Completed". Disable if you prefer to capture transactions in the gateway dashboard.', 'wc-authnet' ),
				'default'     => 'yes'
			),
			'logging'              		=> array(
				'title'       => __( 'Logging', 'wc-authnet' ),
				'label'       => __( 'Log debug messages', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => sprintf( __( 'Save debug messages to the WooCommerce System Status log file <code>%s</code>.', 'wc-authnet' ), WC_Log_Handler_File::get_log_file_path( 'woocommerce-gateway-authnet' ) ),
				'default'     => 'no',
			),
			'debugging'            		=> array(
				'title'       => __( 'Gateway Debug', 'wc-authnet' ),
				'label'       => __( 'Log gateway requests and response to the WooCommerce System Status log.', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => __( '<strong>CAUTION! Enabling this option writes gateway requests and responses, including customer names, emails and addresses, to the logs.</strong> API keys, CVV codes and payment tokens are removed, and card and account numbers are masked. Do not turn this on unless you have a problem processing credit cards. You must only ever enable it temporarily for troubleshooting or to send requested information to the plugin author. It must be disabled straight away after the issues are resolved and the plugin logs should be deleted.', 'wc-authnet' ) . ' ' . sprintf( __( '<a target="_blank" href="%s">Click here</a> to check and delete the full log file.', 'wc-authnet' ), esc_url( self::get_log_url() ) ),
				'default'     => 'no',
			),
			'line_items' 		   		=> array(
				'title'       => __( 'Line Items', 'wc-authnet' ),
				'label'       => __( 'Enable Line Items', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => __( 'Add line item data sent to the gateway.', 'wc-authnet' ),
				'default'     => 'yes'
			),
			'allowed_card_types'   		=> array(
				'title'       => __( 'Allowed Card types', 'wc-authnet' ),
				'class'       => 'wc-enhanced-select',
				'type'        => 'multiselect',
				'description' => __( 'Select the card types you want to allow payments from.', 'wc-authnet' ),
				'default'     => array( 'visa', 'mastercard', 'discover', 'amex' ),
				'options'     => array(
					'visa'        => __( 'Visa', 'wc-authnet' ),
					'mastercard'  => __( 'MasterCard', 'wc-authnet' ),
					'discover'    => __( 'Discover', 'wc-authnet' ),
					'amex'        => __( 'American Express', 'wc-authnet' ),
					'jcb'         => __( 'JCB', 'wc-authnet' ),
					'diners-club' => __( 'Diners Club', 'wc-authnet' ),
				),
			),
			'customer_receipt'     		=> array(
				'title'       => __( 'Receipt', 'wc-authnet' ),
				'label'       => __( 'Send Gateway Receipt', 'wc-authnet' ),
				'type'        => 'checkbox',
				'description' => __( 'If enabled, the customer will be sent an email receipt from Authorize.net.', 'wc-authnet' ),
				'default'     => 'no',
			),
			'free_api_method'      		=> array(
				'title'       => __( 'Processing API', 'wc-authnet' ),
				'type'        => 'select',
				'description' => __( 'Always use "Authorize.net API" unless you are using the AIM emulator.', 'wc-authnet' ),
				'options'     => array(
					'api' => __( 'Authorize.net API', 'wc-authnet' ),
					'aim' => __( 'Legacy AIM', 'wc-authnet' ),
				),
				'default'     => 'api',
				'css'         => 'min-width:100px;',
				'desc_tip'    => true,
			),
		) );
	}

	/**
	 * Payment form on checkout page
	 */
	public function payment_fields() {
		if ( $this->description ) {
			echo apply_filters( 'wc_authnet_description', wpautop( wp_kses_post( $this->description ) ) );
		}
		$this->form();

	}

	/**
	 * Payment_scripts function.
	 *
	 * Outputs scripts used for authnet payment
	 *
	 * @since 3.1.0
	 * @version 4.0.0
	 */
	public function payment_scripts() {
		if ( ! $this->client_key || ! is_cart() && ! is_checkout() && ! self::is_valid_pay_for_order_endpoint() && ! is_add_payment_method_page() ) {
			return;
		}

		$js_url = ( $this->testmode ? self::ACCEPT_JS_URL_TEST : self::ACCEPT_JS_URL_LIVE );

		wp_enqueue_script( 'authnet-accept', $js_url, '', null, true );
		wp_enqueue_script( 'woocommerce_authnet', plugins_url( 'assets/js/authnet.js', WC_AUTHNET_MAIN_FILE ), array( 'authnet-accept' ), WC_AUTHNET_VERSION, true );

		wp_localize_script( 'woocommerce_authnet', 'wc_authnet_params', apply_filters( 'wc_authnet_params', $this->javascript_params() ) );
	}

	public function javascript_params() {
		$authnet_params = array(
			'login_id'              => $this->login_id,
			'client_key'            => $this->client_key,
			'allowed_card_types'    => $this->allowed_card_types,
			'i18n_terms'            => __( 'Please accept the terms and conditions first', 'wc-authnet' ),
			'i18n_required_fields'  => __( 'Please fill in required checkout fields first', 'wc-authnet' ),
			'no_card_number_error'  => __( 'Enter a card number.', 'wc-authnet' ),
			'no_card_expiry_error'  => __( 'Enter an expiry date.', 'wc-authnet' ),
			'no_cvv_error'          => __( 'CVC code is required.', 'wc-authnet' ),
			'card_number_error' 	=> __( 'Invalid card number.', 'wc-authnet' ),
			'card_expiry_error' 	=> __( 'Invalid card expiry date.', 'wc-authnet' ),
			'card_cvc_error' 		=> __( 'Invalid card CVC.', 'wc-authnet' ),
			'placeholder_cvc'	 	=> __( 'CVC', 'woocommerce' ),
			'placeholder_expiry' 	=> __( 'MM / YY', 'woocommerce' ),
			'card_disallowed_error' => __( 'Card Type Not Accepted.', 'wc-authnet' ),
			'accept_js_url'         => ( $this->testmode ? self::ACCEPT_JS_URL_TEST : self::ACCEPT_JS_URL_LIVE )
		);

		// If we're on the pay page we need to pass authnet.js the address of the order.
		if( self::is_valid_pay_for_order_endpoint() ) {
			$order_id                             = absint( get_query_var( 'order-pay' ) );
			$order                                = wc_get_order( $order_id );
			$authnet_params['billing_first_name'] = $order->get_billing_first_name();
			$authnet_params['billing_last_name']  = $order->get_billing_last_name();
		}
		return $authnet_params;
	}

	/**
	 * Generate the request for the payment.
	 *
	 * @param WC_Order $order
	 * @param object $source
	 *
	 * @return array()
	 */
	protected function generate_payment_request_args( $order, $source, $recurring_description = '' ) {

		$source_args = array();

		if ( $source->source['source_type'] == 'card' ) {
			// Create the payment data for a credit card
			$expiry      = explode( '/', wc_clean( $source->source['expiry'] ) );
			$expiry[1]   = '20' . substr( trim( $expiry[1] ), -2 );
			$source_args = array(
				'creditCard' => array(
					'cardNumber'     => wc_clean( $source->source['card_number'] ),
					'expirationDate' => $expiry[1] . '-' . trim( $expiry[0] ),
					'cardCode'       => wc_clean( $source->source['cvc'] ),
				),
			);
		} elseif ( $source->source['source_type'] == 'nonce' ) {
			// Create the payment data for a payment nonce
			$source_args = array(
				'opaqueData' => array(
					'dataDescriptor' => wc_clean( $source->source['descriptor'] ),
					'dataValue'      => wc_clean( $source->source['nonce'] ),
				),
			);
		}

		// Set the customer's Bill To address
		$billing_address = WC_Authnet_Address::bill_to_from_order( $order );

		// Set the customer's Ship To address
		$shipping_address = WC_Authnet_Address::ship_to_from_order( $order );

		// Add values for transaction settings
		$transaction_settings = array(
			array(
				'settingName'  => 'duplicateWindow',
				'settingValue' => '60',
			),
			array(
				'settingName'  => 'emailCustomer',
				'settingValue' => $this->customer_receipt,
			)
		);

		// Add basic custom fields
		$custom_fields = array(
			array(
				'name'  => 'Customer Name',
				'value' => sanitize_text_field( $order->get_billing_first_name() ) . ' ' . sanitize_text_field( $order->get_billing_last_name() ),
			),
			array(
				'name'  => 'Customer Email',
				'value' => sanitize_email( $order->get_billing_email() ),
			)
		);

		// Add values for line items
		$line_items_values = array();

		if ( $this->line_items ) {
			foreach ( $order->get_items() as $id => $item ) {
				$product = $item->get_product();
				if ( ! is_object( $product ) ) {
					continue;
				}
				$line_item['itemId']      = ( $product->get_sku() ? substr( $product->get_sku(), 0, 31 ) : substr( $product->get_id(), 0, 31 ) );
				$line_item['name']        = substr( $this->format_line_item( $item->get_name() ), 0, 31 );
				$line_item['quantity']    = $item->get_quantity();
				$line_item['unitPrice']   = ( isset( $item['recurring_line_total'] ) ? $item['recurring_line_total'] : $order->get_item_total( $item ) );
				$line_item['taxable']     = $product->is_taxable();
				$line_items_values['lineItem'][] = $line_item;
				if ( count( $line_items_values['lineItem'] ) >= 30 ) {
					break;
				}
			}
		}

		$customer_id = ( is_user_logged_in() ? get_current_user_id() : 'guest_' . time() );
		$description = trim( sprintf( __( '%1$s - Order %2$s %3$s', 'wc-authnet' ), $this->statement_descriptor, $order->get_order_number(), $recurring_description ) );

		// Create complete request args (strictly follow ordering of request arguments)

		$request_args = array(
			'refId'              => $order->get_id(),
			'transactionRequest' => array(
				'transactionType'     => ( $this->capture ? 'authCaptureTransaction' : 'authOnlyTransaction' ),
				'amount'              => wc_clean( $order->get_total() ),
				'currencyCode'        => $this->get_payment_currency( $order->get_id() ),
				'payment'             => $source_args,
				'order'               => array(
					'invoiceNumber' => $order->get_order_number(),
					'description'   => substr( $description, 0, 255 ),
				),
				'lineItems'           => $line_items_values,
				'tax'                 => array(
					'amount' => $order->get_total_tax(),
				),
				'shipping'            => array(
					'amount' => $order->get_shipping_total(),
				),
				'customer'            => array(
					'id'    => $customer_id,
					'email' => substr( $order->get_billing_email(), 0, 255 ),
				),
				'billTo'              => $billing_address,
				'shipTo'              => $shipping_address,
				'customerIP'          => WC_Geolocation::get_ip_address(),
				'transactionSettings' => array(
					'setting' => $transaction_settings,
				),
				'userFields'          => array(
					'userField' => $custom_fields,
				),
			),
		);

		$request_args = apply_filters( 'wc_authnet_generate_payment_request_args', $request_args, $order, $source );
		$this->capture = ( $request_args['transactionRequest']['transactionType'] == 'authCaptureTransaction' );
		return $request_args;
	}

	/**
	 * Get payment source. This can be a new token or existing card.
	 *
	 * @param string $user_id
	 * @param bool $force_customer Should we force customer creation.
	 *
	 * @return object
	 * @throws Exception When card was not added or for and invalid card.
	 */
	protected function get_source( $user_id, $force_customer = false ) {

		$authnet_source   = false;
		$token_id         = false;
		$authnet_customer = false;

		WC_Authnet_API::log( "Info: Getting payment source with new card details." );

		// Not saving token, so don't define customer either.
		$authnet_source = $this->get_posted_source_args();

		return (object) array(
			'token_id' => $token_id,
			'customer' => ( $authnet_customer ? $authnet_customer->get_id() : false ),
			'source'   => $authnet_source,
		);
	}

	/**
	 * Get the new payment details posted: an Accept.js nonce, card fields, or an Apple Pay / Google Pay token.
	 *
	 * @param bool $allow_wallets Whether Apple Pay / Google Pay tokens are accepted.
	 *
	 * @throws Exception For a card type that is not allowed or a missing CVC code.
	 * @return array|false The details with their 'source_type', or false if none were posted.
	 */
	protected function get_posted_source_args( $allow_wallets = true ) {

		// A wallet payment from the WooCommerce Apple Pay and Google Pay extension, whatever the card form holds
		if ( $allow_wallets && $this->wallet_payment ) {
			return array(
				'nonce'       => $this->wallet_payment->get_token(),
				'descriptor'  => self::WALLET_DESCRIPTORS[ $this->wallet_payment->get_wallet_id() . '_payment_data' ],
				'source_type' => 'nonce',
			);
		}

		// The same, from extension versions that post the checkout form (card form included) with the wallet as the payment method
		$wallet_field = isset( $_POST['payment_method'] ) ? wc_clean( $_POST['payment_method'] ) . '_payment_data' : '';
		if ( $allow_wallets && isset( self::WALLET_DESCRIPTORS[ $wallet_field ], $_POST[ $wallet_field ] ) ) {
			return array(
				'nonce'       => wc_clean( $_POST[ $wallet_field ] ),
				'descriptor'  => self::WALLET_DESCRIPTORS[ $wallet_field ],
				'source_type' => 'nonce',
			);
		}

		// New CC info was entered and we have a new token to process
		if ( isset( $_POST['authnet_nonce'] ) && isset( $_POST['authnet_data_descriptor'] ) ) {
			return array(
				'nonce'       => wc_clean( $_POST['authnet_nonce'] ),
				'descriptor'  => wc_clean( $_POST['authnet_data_descriptor'] ),
				'source_type' => 'nonce',
			);
		}

		if ( ! empty( $_POST['authnet-card-number'] ) && isset( $_POST['authnet-card-expiry'] ) && isset( $_POST['authnet-card-cvc'] ) ) {
			$authnet_source_args = array(
				'card_number' => str_replace( ' ', '', wc_clean( $_POST['authnet-card-number'] ) ),
				'expiry'      => wc_clean( $_POST['authnet-card-expiry'] ),
				'cvc'         => wc_clean( $_POST['authnet-card-cvc'] ),
				'source_type' => 'card',
			);
			$card_type = $this->get_card_type( $authnet_source_args['card_number'], 'pattern', 'name' );

			// Check for card type supported or not
			if ( ! in_array( $card_type, $this->allowed_card_types ) ) {
				WC_Authnet_API::log( sprintf( __( 'Card type being used is not one of supported types in plugin settings: %s', 'wc-authnet' ), $card_type ) );
				WC_Authnet_API::log( "Error: Card Type Not Accepted." );
				throw new Exception( __( 'Card Type Not Accepted.', 'wc-authnet' ) );
			}
			if ( empty( $authnet_source_args['cvc'] ) ) {
				WC_Authnet_API::log( "Error: CVC code is empty." );
				throw new Exception( __( 'CVC code is required.', 'wc-authnet' ) );
			}

			return $authnet_source_args;
		}

		// Token from the WooCommerce Apple Pay and Google Pay extension
		if ( $allow_wallets ) {
			foreach ( self::WALLET_DESCRIPTORS as $field => $descriptor ) {
				if ( isset( $_POST[ $field ] ) ) {
					return array(
						'nonce'       => wc_clean( $_POST[ $field ] ),
						'descriptor'  => $descriptor,
						'source_type' => 'nonce',
					);
				}
			}
		}

		return false;
	}

	/**
	 * Process the payment
	 *
	 * @param int $order_id Reference.
	 * @param bool $retry Should we retry on fail.
	 * @param bool $force_customer Force user creation.
	 *
	 * @return array|void
	 * @throws Exception If payment will not be accepted.
	 *
	 */
	public function process_payment( $order_id, $retry = true, $force_customer = false ) {

		$order    = wc_get_order( $order_id );
		$response = false;

		try {

			WC_Authnet_API::log( "Info: Begin processing payment for order {$order_id} for the amount of {$order->get_total()}" );

			$source = $this->get_source( get_current_user_id(), $force_customer );

			if ( empty( $source->source ) && empty( $source->customer ) ) {
				WC_Authnet_API::log( "Error: Payment source could not be found." );
				$error_msg = __( 'Please enter your card details to make a payment.', 'wc-authnet' );
				//$error_msg .= ' ' . __( 'Developers: Please make sure that you are including jQuery and there are no JavaScript errors on the page.', 'wc-authnet' );
				throw new Exception( $error_msg );
			}

			// Handle payment.
			if ( $order->get_total() > 0 ) {

				// Make the request.
				$payment_args = $this->generate_payment_request_args( $order, $source );

				$response = WC_Authnet_API::execute( 'createTransactionRequest', $payment_args );

				if ( is_wp_error( $response ) ) {
					throw new Exception( $response->get_error_message() );
				}
				// Process valid response.
				$this->process_response( $response['transactionResponse'], $order, $payment_args['transactionRequest'] );

			} else {
				$order->payment_complete();
			}

			// Remove cart.
			WC()->cart->empty_cart();
			do_action( 'wc_gateway_authnet_process_payment', $response, $order );

			// Return thank you page redirect.
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);

		} catch ( Exception $e ) {
			wc_add_notice( $e->getMessage(), 'error' );
			WC_Authnet_API::log( sprintf( __( 'Error: %s', 'wc-authnet' ), $e->getMessage() ) );

			if ( is_wp_error( $response ) ) {
				$message = sprintf( __( 'Authorize.net failure reason: %s', 'wc-authnet' ), $response->get_error_code() . ' - ' . $response->get_error_message() );
				if ( $trx_response = $response->get_error_data() ) {
					$message = sprintf( __( "Authorize.net failure reason: %s \n\nAVS Response: %s \n\nCVV2 Response: %s", 'wc-authnet' ), $response->get_error_code() . ' - ' . $response->get_error_message(), self::get_avs_message( $trx_response['avsResultCode'] ), self::get_cvv_message( $trx_response['cvvResultCode'] ) );
				}
				$order->add_order_note( $message );
			}

			do_action( 'wc_gateway_authnet_process_payment_error', $e, $order );

			if ( ! isset( $_GET['change_payment_method'] ) ) {
				$order->update_status( 'failed' );
			} else {
				$order->set_payment_method( $order->get_meta( '_old_payment_method' ) );
				$order->set_payment_method_title( $order->get_meta( '_old_payment_method_title' ) );
				$order->add_order_note( sprintf( __( 'Payment method changed back to "%1$s" since the new card was not accepted.', 'wc-authnet' ), $order->get_meta( '_old_payment_method_title' ) ) );
				$order->save();
			}

			return array(
				'result'   => 'fail',
				'redirect' => '',
			);
		}
	}

	/**
	 * Store extra meta data for an order from an Authorize.net Response.
	 */
	public function process_response( $response, $order, $request_args ) {
		$order_id = $order->get_id();

		// Store charge data
		$order->update_meta_data( '_authnet_charge_id', $response['transId'] );
		$order->update_meta_data( '_authnet_cc_last4', substr( $response['accountNumber'], -4 ) );
		$order->update_meta_data( '_authnet_cc_type', $response['accountType'] );
		$order->update_meta_data( '_authnet_authorization_code', $response['authCode'] );

		$order->set_transaction_id( $response['transId'] );

		if ( $this->capture && $response['responseCode'] != 4 ) {
			$order->update_meta_data( '_authnet_charge_captured', 'yes' );
			$order->update_meta_data( 'Authorize.net Payment ID', $response['transId'] );
			$order->payment_complete( $response['transId'] );

			$complete_message = trim( sprintf( __( "Authorize.net charge completed for %s (Charge ID: %s). \n\nAVS Response: %s \n\nCVV2 Response: %s", 'wc-authnet' ), wc_price( $request_args['amount'], array( 'currency' => $request_args['currencyCode'] ) ), $response['transId'], self::get_avs_message( $response['avsResultCode'] ), self::get_cvv_message( $response['cvvResultCode'] ) ) );
			$order->add_order_note( $complete_message );
			WC_Authnet_API::log( 'Success: ' . wp_strip_all_tags( $complete_message ) );

		} else {
			$order->update_meta_data( '_authnet_charge_captured', 'no' );

			if ( $response['responseCode'] == 4 ) {
				$order->update_meta_data( '_authnet_fds_hold', 'yes' );
			}

			if ( $order->has_status( array( 'pending', 'failed' ) ) ) {
				wc_reduce_stock_levels( $order_id );
			}

			$authorized_message = trim( sprintf( __( "Authorize.net charge authorized for %s (Charge ID: %s). Process order to take payment, or cancel to remove the pre-authorization.\n\nAVS Response: %s \n\nCVV2 Response: %s \n\n", 'wc-authnet' ), wc_price( $request_args['amount'], array( 'currency' => $request_args['currencyCode'] ) ), $response['transId'], self::get_avs_message( $response['avsResultCode'] ), self::get_cvv_message( $response['cvvResultCode'] ) ) );
			$order->update_status( 'on-hold', $authorized_message . "\n" );
			WC_Authnet_API::log( 'Success: ' . wp_strip_all_tags( $authorized_message ) );
		}

		$order->save();

		do_action( 'wc_gateway_authnet_process_response', $response, $order );

		return $response;
	}

	/**
	 * Refund a charge
	 *
	 * @param int $order_id
	 * @param float $amount
	 *
	 * @return bool
	 * @throws Exception
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {

		$order = wc_get_order( $order_id );

		if ( ! $order || ! $order->get_transaction_id() || $amount <= 0 ) {
			return false;
		}

		$charge_captured = $order->get_meta( '_authnet_charge_captured' );

		if ( $amount == $order->get_total() ) {
			$order->update_meta_data( '_authnet_charge_captured', 'no' );
			$order->save();

			WC_Authnet::get_instance()->cancel_payment( $order_id );

			$order       = wc_get_order( $order_id );
			$void_status = $order->get_meta( '_authnet_void' );
		} else {
			$void_status = 'failed';
		}

		if ( $order->get_meta( '_authnet_charge_captured' ) != $charge_captured ) {
			$order->update_meta_data( '_authnet_charge_captured', $charge_captured );
			$order->save();
		}

		if ( $void_status == 'failed' ) {

			WC_Authnet_API::log( "Info: Beginning refund for order {$order_id} for the amount of {$amount}" );

			// Create complete request args
			$args = array(
				'refId'              => $order->get_id(),
				'transactionRequest' => array(
					'transactionType' => 'refundTransaction',
					'amount'          => $amount,
					'currencyCode'    => $this->get_payment_currency( $order_id ),
					'payment'         => array(
						'creditCard' => array(
							'cardNumber'     => $order->get_meta( '_authnet_cc_last4' ),
							'expirationDate' => 'XXXX',
						),
					),
					'refTransId'      => $order->get_transaction_id(),
					'customer'        => array(
						'email' 	  => substr( $order->get_billing_email(), 0, 255 ),
					),
					'billTo'          => WC_Authnet_Address::bill_to_from_order( $order ),
				),
			);
			$args = apply_filters( 'wc_authnet_refund_request_args', $args, $order );

			$response = WC_Authnet_API::execute( 'createTransactionRequest', $args );

			if ( is_wp_error( $response ) ) {
				$order->add_order_note( __( 'Gateway Error: ', 'wc-authnet' ) . $response->get_error_message() );

				return false;
			} else {
				$trx_response = $response['transactionResponse'];

				$refund_message = sprintf( __( 'Refunded %s - Refund ID: %s - Reason: %s', 'wc-authnet' ), wc_price( $args['transactionRequest']['amount'], array( 'currency' => $args['transactionRequest']['currencyCode'] ) ), $trx_response['transId'], $reason );
				$order->add_order_note( $refund_message );
				$order->save();

				WC_Authnet_API::log( 'Success: ' . wp_strip_all_tags( $refund_message ) );
			}

		}

		return true;
	}


	function get_card_type( $value, $field = 'pattern', $return = 'label' ) {
		$card_types = array(
			array(
				'label'        => 'American Express',
				'name'         => 'amex',
				'pattern'      => '/^3[47]/',
				'valid_length' => '[15]',
			),
			array(
				'label'        => 'JCB',
				'name'         => 'jcb',
				'pattern'      => '/^35(2[89]|[3-8][0-9])/',
				'valid_length' => '[16]',
			),
			array(
				'label'        => 'Discover',
				'name'         => 'discover',
				'pattern'      => '/^(6011|622(12[6-9]|1[3-9][0-9]|[2-8][0-9]{2}|9[0-1][0-9]|92[0-5]|64[4-9])|65)/',
				'valid_length' => '[16]',
			),
			array(
				'label'        => 'MasterCard',
				'name'         => 'mastercard',
				'pattern'      => '/^5[1-5]/',
				'valid_length' => '[16]',
			),
			array(
				'label'        => 'Visa',
				'name'         => 'visa',
				'pattern'      => '/^4/',
				'valid_length' => '[16]',
			),
			array(
				'label'        => 'Maestro',
				'name'         => 'maestro',
				'pattern'      => '/^(5018|5020|5038|6304|6759|676[1-3])/',
				'valid_length' => '[12, 13, 14, 15, 16, 17, 18, 19]',
			),
			array(
				'label'        => 'Diners Club',
				'name'         => 'diners-club',
				'pattern'      => '/^3[0689]/',
				'valid_length' => '[14]',
			)
		);

		foreach ( $card_types as $type ) {
			$compare = $type[ $field ];
			if ( $field == 'pattern' && preg_match( $compare, $value, $match ) || $compare == $value ) {
				return $type[ $return ];
			}
		}

	}







	/**
	 * Charges an Apple Pay / Google Pay payment from the WooCommerce Apple Pay and Google Pay extension.
	 *
	 * Called by WC_Authnet_Wallet_Integration. The payment is used in place of the posted card details
	 * for the length of this call.
	 *
	 * @param WCAPGP_Wallet_Payment $payment  Wallet payment.
	 * @param int                   $order_id Order ID.
	 * @param bool                  $retry    Passed on to process_payment().
	 * @return array
	 */
	public function process_wallet_payment( $payment, $order_id, $retry = true ) {
		$this->wallet_payment = $payment;

		try {
			return $this->process_payment( $order_id, $retry );
		} finally {
			$this->wallet_payment = null;
		}
	}

	/**
	 * Whether Apple Pay / Google Pay payments can go through Authorize.net: the API credentials are set.
	 * The card gateway itself may be switched off.
	 *
	 * @param string $wallet_id Wallet gateway ID.
	 * @return bool
	 */
	public function is_wallet_ready( $wallet_id ) {
		return $this->login_id && $this->transaction_key;
	}

	/**
	 * Google Pay tokenization parameters. Google Pay's gatewayMerchantId for Authorize.net is the account's
	 * Payment Gateway ID, so it doesn't have to be typed into the Google Pay settings.
	 *
	 * @return array
	 */
	public function get_params_google_pay() {
		$params     = array( 'gateway' => 'authorizenet' );
		$gateway_id = $this->get_gateway_id();

		if ( $gateway_id ) {
			$params['gateway_merchant_id'] = $gateway_id;
		}

		return apply_filters( 'wc_authnet_params_google_pay', $params );
	}

	/**
	 * The Authorize.net account's Payment Gateway ID, from getMerchantDetailsRequest.
	 *
	 * Cached for a day, or for an hour when Authorize.net doesn't give one, so checkout pages don't ask every time.
	 *
	 * @return string Empty when unknown.
	 */
	public function get_gateway_id() {
		if ( ! $this->login_id || ! $this->transaction_key ) {
			return '';
		}

		$transient  = 'authnet_gateway_id_' . md5( $this->login_id . ( $this->testmode ? '_test' : '_live' ) );
		$gateway_id = get_transient( $transient );

		if ( false === $gateway_id ) {
			$response   = WC_Authnet_API::execute( 'getMerchantDetailsRequest', array() );
			$gateway_id = ! is_wp_error( $response ) && ! empty( $response['gatewayId'] ) ? (string) $response['gatewayId'] : '';

			set_transient( $transient, $gateway_id, $gateway_id ? HOUR_IN_SECONDS * 24 : HOUR_IN_SECONDS );
		}

		return $gateway_id;
	}

}
