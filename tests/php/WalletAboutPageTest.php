<?php
namespace WCAuthnet\Tests;

use Brain\Monkey\Functions;
use WC_Authnet;

/**
 * The plugin's About page (WooCommerce → Authorize.net) points to the Apple Pay and Google Pay extension while it
 * isn't active.
 */
class WalletAboutPageTest extends TestCase {

	public function test_wallet_section_links_to_the_extension_and_its_docs(): void {
		$html = WC_Authnet::wallet_section( 'WCAPGP_Not_Installed' );

		$this->assertStringContainsString( '<h3>Apple Pay and Google Pay</h3>', $html );
		$this->assertStringContainsString( 'through your Authorize.net account', $html );
		$this->assertStringContainsString( 'subscriptions and pre-orders', $html );
		$this->assertStringContainsString( 'With an active Authorize.net Enterprise license, you get 20% off', $html );
		$this->assertStringContainsString( 'enter your Authorize.net license key as a coupon', $html );
		$this->assertStringContainsString( 'href="https://docs.pledgedplugins.com/apple-pay-google-pay/enterprise-discount/"', $html );
		$this->assertStringContainsString( 'href="' . WC_Authnet::WALLET_URL . '"', $html );
		$this->assertStringContainsString( 'href="' . WC_Authnet::DOCS_URL . 'apple-pay-google-pay/"', $html );
	}

	public function test_wallet_section_is_empty_when_the_extension_is_active(): void {
		// Any loaded class stands in for the extension's WCAPGP class.
		$this->assertSame( '', WC_Authnet::wallet_section( 'stdClass' ) );
	}

	public function test_wallet_section_checks_the_extension_main_class_by_default(): void {
		// The tests don't load the extension's WCAPGP main class.
		$this->assertSame( WC_Authnet::wallet_section( 'WCAPGP_Not_Installed' ), WC_Authnet::wallet_section() );
	}

	public function test_about_page_shows_the_wallet_section_after_the_settings_and_support_buttons(): void {
		Functions\when( 'admin_url' )->alias( function ( $path ) {
			return 'https://shop.test/wp-admin/' . $path;
		} );

		ob_start();
		$this->gateway( WC_Authnet::class )->submenu_page();
		$html = ob_get_clean();

		$section = WC_Authnet::wallet_section();
		$this->assertNotSame( '', $section );
		$this->assertStringContainsString( $section, $html );
		$this->assertGreaterThan( strpos( $html, '>Support' ) ?: strpos( $html, 'Support' ), strpos( $html, $section ) );
	}
}
