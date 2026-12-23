# Authorize.net (free) – pending items

## Later: a refused capture still sends the customer's Processing or Completed email (low, queued 2026-12-22)

- **Problem:** when the capture in `capture_payment()` and `capture_payment_aim()` in `gateway.php` is refused, the order note says not to fulfil the order, and the first refusal also sets it to Failed with `_authnet_capture_failed`. The customer still gets WooCommerce's Processing or Completed email for the status change that started the capture: WooCommerce sends it on the same change, after the capture hook has run. No gateway plugin stops this yet (checked 2026-12-22).
- **Fix:** in the capture code, keep the IDs of orders whose capture was refused in this request, on every refusal (`_authnet_capture_failed` marks only the first). Filter `woocommerce_email_enabled_customer_processing_order` and `woocommerce_email_enabled_customer_completed_order`, which pass the order, and return false for those orders. Don't decide from the order's status: the status change can hold an older copy of the order than the one the capture set to Failed. Check it also works with `woocommerce_defer_transactional_emails` on, where WooCommerce sends the emails later. The admin's Failed order email still goes out.
- **Tests:** a new `tests/php/CaptureTest.php`: `test_a_refused_capture_stops_the_customer_status_email`, and a captured order still sends it. Then a sandbox run: authorize, change to Processing with the capture refused (no customer email), then a capture that goes through (email sent).
- **Docs:** say on the capture page of the plugin's docs folder that the customer gets no Processing or Completed email when the capture is refused.
- Same in Enterprise (`woo-authorize-net-gateway-enterprise`). MerchantE has the same entry.
