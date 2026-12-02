# Authorize.net (free) – pending items


## Point merchants to the wallet plugin (added 2026-12-02)

Goal: merchants on this gateway find out they can add Apple Pay and Google Pay. Do both with the next release. Product: https://pledgedplugins.com/products/apple-pay-google-pay-woocommerce/ (product 49610, still a draft: check the URL once it's published).

- [ ] **Release notes and readme.** A changelog line in the release that ships the wallet integration ("Works with Apple Pay & Google Pay for WooCommerce, sold separately"), plus a readme FAQ entry "Does it support Apple Pay and Google Pay?" with the product link and https://docs.pledgedplugins.com/authorize-net/apple-pay-google-pay/.
- [ ] **Readme on WordPress.org.** The update screen and the plugin page are this plugin's widest reach, so keep the readme FAQ entry and changelog line above plain and factual (WordPress.org allows naming a paid add-on, not nagging).
- [ ] **Hint when Legacy AIM hides the wallets.** With `free_api_method = aim` the AIM gateway loads, which has no wallet support, so the extension hides the wallets and the merchant isn't told why. When the extension is active and the API method is AIM, show one line on the settings page: "Apple Pay and Google Pay need the XML API: switch API Method to use them." Files: `includes/class-wc-gateway-authnet.php` (and the AIM gateway's settings page if that's where the setting shows). Test: line shown with AIM + `WCAPGP`, absent with the XML API or without the extension.
