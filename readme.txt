=== Secure Gateway for Authorize.net and WooCommerce by Pledged Plugins ===
Contributors: mohsinoffline, freemius
Donate link: https://wpgateways.com/support/send-payment/
Tags: authorize.net, payment gateway, credit card, woocommerce, payments
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.2
Stable tag: 6.2.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Accept credit cards in WooCommerce with your Authorize.net account. Accept.js sends card data straight to Authorize.net. Classic and block checkout.

== Description ==

Accept credit and debit card payments in your WooCommerce store through your [Authorize.net](https://www.authorize.net/) merchant account. With a Public Client Key set, card details are sent straight to Authorize.net by its Accept.js library, so card numbers never reach your server. The plugin works on both the classic checkout and the WooCommerce Cart and Checkout blocks.

#### Free Version Features
* **Classic and Block Checkout**: Works with the classic checkout page and the WooCommerce Checkout block.
* **Secure Credit Card Processing**: Uses [Accept.js](https://developer.authorize.net/api/reference/features/acceptjs.html) to send card data directly to Authorize.net, which keeps your PCI compliance scope small.
* **Refund via Dashboard**: Process full or partial refunds directly from your WordPress dashboard. No need to look up the order in your Authorize.net account.
* **Authorize Now, Capture Later**: Optionally only authorize transactions, and capture them later, from the order screen or when the order status changes.
* **Restrict Card Types**: Choose which card types you accept. The plugin hides the other icons and shows a clear error at checkout.
* **Gateway Receipts**: Optionally send receipts from your Authorize.net merchant account.
* **Apple Pay and Google Pay**: Available with our [Apple Pay and Google Pay for WooCommerce](https://pledgedplugins.com/products/apple-pay-google-pay-woocommerce/) extension, sold separately, charged through your Authorize.net account.
* **Easy Setup**: Enter your Authorize.net API credentials and you are ready to accept credit cards.
* **Logging**: Enable logging to debug any issues that arise.

> #### Enterprise Version Features
> * **Process Subscriptions:**  Use with  [WooCommerce Subscriptions](https://woocommerce.com/products/woocommerce-subscriptions/)  extension to **create and manage products with recurring payments**  — payments that will give you residual revenue you can track and count on.
> * **Setup Pre-Orders:**  Use with  [WooCommerce Pre-Orders](https://woocommerce.com/products/woocommerce-pre-orders/)  extension so customers can order products before they’re available by submitting their card details. The card is then automatically charged when the pre-order is available.
> * **Pay via Saved Cards:** Enable option to use saved card details on the gateway servers for quicker checkout. No sensitive card data is stored on the website!
> * **ACH Payments:** Fully supports eCheck payments via ACH network.
> * **One Click Upsells:** Compatible with [FunnelKit (formerly WooFunnels) One Click Upsells](https://funnelkit.com/woocommerce-one-click-upsells-upstroke/).
>
> [See the Enterprise edition and its pricing](https://pledgedplugins.com/products/authorize-net-payment-gateway-woocommerce/).

#### Documentation
Setup steps, every setting and troubleshooting: [docs.pledgedplugins.com/authorize-net](https://docs.pledgedplugins.com/authorize-net/).

#### Requirements
* Active  [Authorize.net](https://www.authorize.net/)  account – Sign up for a sandbox account  [here](https://developer.authorize.net/hello_world/sandbox.html)  if you need to test.
* [**WooCommerce**](https://woocommerce.com/)  version 7.6 or later, on WordPress 6.6 or later and PHP 7.2 or later.
* A valid SSL certificate is required to ensure your customer credit card details are safe and make your site PCI DSS compliant. This plugin does not store the customer credit card numbers or sensitive information on your website.

#### Extend, Contribute, Integrate
Visit the [plugin page](https://pledgedplugins.com/products/authorize-net-payment-gateway-woocommerce/) for more details. Contributors are welcome to send pull requests via [GitHub repository](https://github.com/WP-Gateways/wc-authorize.net-pro).

For custom payment gateway integration with your WordPress website, please [contact us here](https://wpgateways.com/support/custom-payment-gateway-integration/).

#### Disclaimer
This plugin is not affiliated with or supported by Authorize.net, WooCommerce.com or Automattic. All logos and trademarks are the property of their respective owners.

== Installation ==

1. In WordPress, go to Plugins > Add New Plugin and search for "Secure Gateway for Authorize.net and WooCommerce". Click Install Now, then Activate. (Or upload the `woo-authorize-net-gateway-aim` folder to the `/wp-content/plugins/` directory and activate it under Plugins.)
2. Go to the WooCommerce settings page (WordPress -> WooCommerce -> Settings) and select the Payments tab.
3. Under the Payments tab, you will find all the available payment methods. Find the 'Authorize.net' link in the list and click it.
4. On this page you will find all the configuration options for this payment gateway.
5. Enable the method by using the checkbox.
6. Enter the Authorize.net account details (API Login ID, Transaction Key and Public Client Key).

**IMPORTANT:** Live merchant accounts cannot be used in a sandbox environment, so to test the plugin, please make sure you are using a separate sandbox account. If you do not have a sandbox account, you can sign up for one from <https://developer.authorize.net/hello_world/sandbox.html>. Check the Authorize.net testing guide from <https://developer.authorize.net/hello_world/testing_guide/> to generate various test scenarios before going live.

That's it! You are ready to accept credit cards with your Authorize.net merchant account now connected to WooCommerce.

== Frequently Asked Questions ==

= Does it work with the WooCommerce Checkout block? =
Yes. Authorize.net shows on both the classic checkout and the Checkout block.

= Which cards can I accept? =
Visa, Mastercard, Discover, American Express, JCB and Diners Club, as your Authorize.net account allows. Pick the ones you accept under Allowed Card Types.

= How do I test payments? =
Create a free [Authorize.net sandbox account](https://developer.authorize.net/hello_world/sandbox.html), enter its API credentials and turn on Sandbox mode in the plugin settings. Live account credentials don't work in sandbox mode.

= Does it support subscriptions or saved cards? =
Not in this free version. WooCommerce Subscriptions, pre-orders, saved cards and eCheck are in the [Enterprise edition](https://pledgedplugins.com/products/authorize-net-payment-gateway-woocommerce/).

= Which API method does this plugin use? =
Since version 6.0.0, the plugin uses the latest Authorize.net  [Payment Transactions API](https://developer.authorize.net/api/reference/features/payment_transactions.html) along with [Accept.js](https://developer.authorize.net/api/reference/features/acceptjs.html) integration to provide maximum security to your transactions.

= Does this plugin support Authorize.net AIM emulation? =
Yes. If your merchant account provider only offers Authorize.net AIM emulation, set Processing API to **Legacy AIM** in the plugin settings. Authorize.net has [deprecated the AIM method](https://developer.authorize.net/api/upgrade_guide/#aim), so use your provider's own API where you can: we may already have a [WooCommerce integration](https://pledgedplugins.com/product-category/woocommerce/) for it.

= Does it support Apple Pay and Google Pay? =
Yes, with our [Apple Pay and Google Pay for WooCommerce](https://pledgedplugins.com/products/apple-pay-google-pay-woocommerce/) extension, sold separately. The wallets are charged through your Authorize.net account, for one-time payments. They need the **Authorize.net API** setting under Processing API; they are not available with Legacy AIM. How it works: https://docs.pledgedplugins.com/authorize-net/apple-pay-google-pay/

= Is SSL Required to use this plugin? =
A valid SSL certificate is required to ensure your customer credit card details are safe and make your site PCI DSS compliant. This plugin does not store the customer credit card numbers or sensitive information on your website.

== Screenshots ==

1. Authorize.net card fields on the WooCommerce Checkout block.
2. Authorize.net card fields on the classic checkout.
3. The Authorize.net settings page.

== Changelog ==

= 6.2.0 =
* Added the Authorize.net account's Payment Gateway ID as Google Pay's Gateway Merchant ID, so it no longer has to be entered in the Google Pay settings (with the WooCommerce Apple Pay and Google Pay extension)
* Apple Pay and Google Pay can now be offered while the Authorize.net card form is switched off
* With Legacy AIM selected, the settings page explains that Apple Pay and Google Pay need the Authorize.net API (with the WooCommerce Apple Pay and Google Pay extension)
* Raised minimum requirements to WooCommerce 7.6, WordPress 6.6 and PHP 7.2 (the block checkout script needs WooCommerce 7.6's checkout events and WordPress 6.6's react-jsx-runtime script)
* Fixed block checkout card icons and PHP warnings when no card types are allowed
* Fixed non-ASCII text in Authorize.net responses being corrupted
* Fixed an empty Statement Descriptor not falling back to the site name
* Fixed refunds and captures registering the plugin's hooks again
* Fixed block checkout card errors that could show an object instead of a message
* Gateway Debug logs now mask API keys, card and account numbers, CVV codes and payment tokens
* Added an admin warning when no Public Client Key is set
* Updated "WC tested up to" header to 11.3

= 6.1.29 =
* Updated "WC tested up to" header to 11.2
* Updated Freemius SDK to 2.13.5

= 6.1.28 =
* Fixed blocks CSS loading on every page
* Updated "WC tested up to" header to 11.1
* Updated compatibility info to WordPress 7.1

= 6.1.27 =
* Updated "WC tested up to" header to 11.0
* Updated Freemius SDK to 2.13.4

= 6.1.26 =
* Updated compatibility info to WordPress 7.0
* Updated "WC tested up to" header to 10.7
* Updated Freemius SDK to 2.13.1

= 6.1.25 =
* Updated "WC tested up to" header to 10.6

= 6.1.24 =
* Updated "WC tested up to" header to 10.4
* Updated compatibility info to WordPress 6.9

= 6.1.23 =
* Removed jquery-payment script handle
* Updated Freemius SDK to 2.13.0

= 6.1.22 =
* Update jquery-payment handle for WC >= 10.3

= 6.1.21 =
* Added backward compatibility for refunds
* Fixed response handling if WP_Error object is returned
* Updated "WC tested up to" header to 10.3
* Updated Freemius SDK to 2.12.2

= 6.1.20 =
* Fixed issue with accept.js loading on every page
* Updated "WC tested up to" header to 10.1

= 6.1.19 =
* HOTFIX: Fixed order line items issue in AIM mode

= 6.1.18 =
* Fixed order line items issue
* Updated "WC tested up to" header to 10.0
* Updated Freemius SDK to 2.12.1

= 6.1.17 =
* Fixed issues with WC version < 8.4.0
* Updated "WC tested up to" header to 9.9

= 6.1.16 =
* Mentioned payment amount in order note
* Fixed PHP notice on loading translation
* Fixed issue with data erasure
* Added filter for capturing on order status change
* Updated Freemius SDK to 2.12.0
* Updated "WC tested up to" header to 9.8
* Updated compatibility info to WordPress 6.8

= 6.1.15 =
* Updated "WC tested up to" header to 9.7
* Updated Freemius SDK to 2.11.0

= 6.1.14 =
* Updated "WC tested up to" header to 9.6
* Fixed error handling for error code E00027
* Fixed gateway log URL

= 6.1.13 =
* Updated "WC tested up to" header to 9.5
* Updated Freemius SDK to 2.10.1

= 6.1.12 =
* Updated compatibility info to WordPress 6.7
* Updated Freemius SDK to 2.9.0

= 6.1.11 =
* Added "Capture authorized transaction on status change" option
* Updated "WC tested up to" header to 9.4
* Updated Freemius SDK to 2.8.1

= 6.1.10 =
* Added fix for set order status to Failed only once on unsuccessful capture

= 6.1.9 =
* Set order status to Failed only once on unsuccessful capture
* Updated "WC tested up to" header to 9.3
* Updated Freemius SDK to 2.8.0

= 6.1.8 =
* Fixed orders going to on hold with 6.1.7 update rollout

= 6.1.7 =
* Added filters for checkout error messages
* Added a check for allowing double quotes in the API response
* Updated compatibility info to WordPress 6.6
* Updated "WC tested up to" header to 9.2
* Updated Freemius SDK to 2.7.3

= 6.1.6 =
* Added minor improvements in code base
* Updated "WC tested up to" header to 9.0
* Updated Freemius SDK to 2.7.2

= 6.1.5 =
* Added order key check for order payment page
* Updated compatibility info to WordPress 6.5
* Updated "WC tested up to" header to 8.7

= 6.1.4 =
* Fixed issue with Elementor editor container

= 6.1.3 =
* Fixed JS error not showing on checkout block

= 6.1.2 =
* Fixed issue with 6.1.0 update rollout

= 6.1.1 =
* Reversed to 6.0.7 position

= 6.1.0 =
* Added checkout block payments support
* Updated "WC tested up to" header to 8.5
* Updated Freemius SDK to 2.6.2

= 6.0.7 =
* Updated "WC tested up to" header to 8.3
* Updated compatibility info to WordPress 6.4
* Updated Freemius SDK to 2.6.0
* Declared incompatibility with cart and checkout blocks
* Added email to refund request
* Added "Line Items" option

= 6.0.6 =
* Updated "WC tested up to" header to 8.2
* Updated Freemius SDK to 2.5.12

= 6.0.5 =
* Updated "WC tested up to" header to 8.0
* Updated compatibility info to WordPress 6.3

= 6.0.4 =
* Saved "_authnet_cc_type" to order meta
* Updated "WC tested up to" header to 7.8
* Updated Freemius SDK to 2.5.10

= 6.0.3 =
* Added billTo fields to refund payment request
* Updated "WC tested up to" header to 7.7
* Updated Freemius SDK to 2.5.7

= 6.0.2 =
* Updated Freemius SDK to 2.5.5

= 6.0.1 =
* Made compatible with WooCommerce HPOS
* Updated "WC tested up to" header to 7.5

= 6.0.0 - MAJOR UPDATE =
* Implemented Payments API and added an option to use it
* Fixed captured payments being voided on cancelling orders
* Complete overhaul of the plugin
* Updated "WC tested up to" header to 7.4
* Updated Freemius SDK to 2.5.3

= 5.2.4 =
* Updated "WC tested up to" header to 7.3

= 5.2.3 =
* Updated Freemius SDK to 2.5.2
* Updated "WC tested up to" header to 7.1
* Updated compatibility info to WordPress 6.1

= 5.2.2 =
* Added minor improvements in code base
* Fixed plugin SEO texts
* Updated "WC tested up to" header to 7.0

= 5.2.1 =
* Fixed PHP notices
* Updated "WC tested up to" header to 6.7
* Updated compatibility info to WordPress 6.0

= 5.2.0 =
* Updated "WC tested up to" header to 6.5
* Added AVS and CVV responses to order notes
* Fixed capture payments that are put on hold by Authorize.net fraud filters
* Shown error while processing transaction with non ecommerce merchant account
* Saved "authorization_code" from transaction response to order meta
* General code clean up

= 5.1.28 =
* Updated "WC tested up to" header to 6.4
* Capture or void payment if the order is authorized regardless of whether it was changed from on-hold or not

= 5.1.27 =
* Updated Freemius SDK to 2.4.3
* Updated "WC tested up to" header to 6.3
* Updated compatibility info to WordPress 5.9

= 5.1.26 =
* Updated "WC tested up to" header to 6.0
* Restricted the state to be sent in the gateway request to 40 characters
* Restricted the country to be sent in the gateway request to 60 characters
* Restricted the zipcode to be sent in the gateway request to 20 characters
* Restricted the phone number to be sent in the gateway request to 25 characters
* Restricted the email address to be sent in the gateway request to 255 characters

= 5.1.25 =
* Updated "WC tested up to" header to 5.7
* Updated compatibility info to WordPress 5.8

= 5.1.24 =
* Updated "WC tested up to" header to 5.5

= 5.1.23 =
* Updated "WC tested up to" header to 5.3
* Updated Freemius SDK to 2.4.2

= 5.1.22 =
* Updated "WC tested up to" header to 5.1
* Updated compatibility info to WordPress 5.7

= 5.1.21 =
* Fixed notice for undefined line items
* Updated "WC tested up to" header to 5.0

= 5.1.20 =
* Updated Freemius SDK to 2.4.1
* Updated minimum WC version to 3.3
* Updated "WC tested up to" header to 4.9
* Fixed invalid line item ID issue
* Added filter on error message displayed at checkout

= 5.1.19 =
* Fixed "Pending Review" orders being marked as paid
* Updated "WC tested up to" header to 4.8
* Tested with WordPress 5.6

= 5.1.18 =
* Updated "WC tested up to" header to 4.6
* Compatible to WordPress 5.5+
* Updated Freemius SDK to 2.4.0

= 5.1.17 =
* Updated "WC tested up to" header to 4.4

= 5.1.16 =
* Fixed invalid line item ID issue and updated min WC version to 3.3
* Added initiation log for capture and void transactions

= 5.1.15 =
* Added descriptive error messages
* Updated "WC tested up to" header to 4.3

= 5.1.14 =
* Updated "WC tested up to" header to 4.2
* Added Pre-upgrade notice on pricing page

= 5.1.13 =
* Fixed order line items
* Print failed transaction response reason in order notes

= 5.1.12 =
* Sanitized user input in POST variable

= 5.1.11 =
* Added filters for Authorize.net request parameters and transaction POST URL

= 5.1.10 =
* Updated "WC tested up to" header to 4.0

= 5.1.9 =
* Restricted the line item id to be sent in the gateway request to 31 characters

= 5.1.8 =
* Updated "WC tested up to" header to 3.9
* Restricted the city to be sent in the gateway request to 40 characters
* Restricted the address to be sent in the gateway request to 60 characters
* Restricted the company to be sent in the gateway request to 50 characters
* Restricted the first name, last name to be sent in the gateway request to 50 characters
* Restricted the order description to be sent in the gateway request to 255 characters

= 5.1.7 =
* Updated "WC tested up to" header to 3.8

= 5.1.6 =
* Fixed order status not changing to Failed on decline

= 5.1.5 =
* Made compatible with WooCommerce Sequential Order Numbers Pro

= 5.1.4 =
* Restricted the line items to be sent in the gateway request to 30

= 5.1.3 =
* Updated "WC tested up to" header to 3.7

= 5.1.2 =
* Updated Freemius SDK to 2.3.0

= 5.1.1 =
* Sanitized line items to prevent invalid characters

= 5.1.0 - MAJOR UPDATE =
* Reverted back to Authorize.net AIM code
* Removed the use of Authorize.net SDK since it is not GPL licensed

= 5.0.3 =
* Fixed long item names in line items throwing an error

= 5.0.2 =
* Added line item data to gateway requests
* Added shipping and tax amounts to gateway requests

= 5.0.1 =
* Updated "WC tested up to" header to 3.6
* Replaced deprecated function "reduce_order_stock" with "wc_reduce_stock_levels"

= 5.0.0 - MAJOR UPDATE =
* Updated transaction methods to Payment Transactions API and implemented Authorize.net SDK
* Removed Authorize.net AIM code
* Added Freemius integration for analytics, upgrade and support

= 4.0.4 =
* Fixed issue with shipping field values

= 4.0.3 =
* Fixed PHP notices
* Changed logging method
* Removed deprecated script code
* Updated post meta saving method
* Added "Refund" transaction feature
* Added shipping fields to gateway request
* Added JCB, Diners Club in Allowed Card types option
* Prevented the "state" parameter from being sent in "capture", "void" or "credit" transactions

= 4.0.2 =
* Changed plugin description

= 4.0.1 =
* Added GDPR privacy support
* Fixed false negative on SSL warning notice in admin
* Added "minimum required" and "tested upto" headers for version check in WooCommerce 3.4

= 4.0.0 =
* Added "authorize only" option
* Added logging option
* Added option to restrict card types
* Added test mode option and made HTTPS mandatory for live mode
* Passed billing details to "Pay for Order" page
* Complete overhaul of the plugin with massive improvements to the code base

= 3.5.2 =
* Updated transaction endpoint URL

= 3.5.1 =
* Made "Order Received" link dynamic
* Included customer IP in the data sent to the gateway
* Added POT file for translation

= 3.5 =
* Fixed compatibility issues with other payment gateway plugins

= 3.2.1 =
* Compatible to WooCommerce 2.3.x
* Compatible to WordPress 4.x

= 3.0 =
* Compatible to WooCommerce 2.2.2
* Compatible to WordPress 4.0

= 2.0 =
* Compatible to WooCommerce 2.1.1
