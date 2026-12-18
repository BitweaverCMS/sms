# SMS Gateway Operations

`SmsBroker` selects `sms_default_gateway` and delegates to a gateway adapter.
Supported adapters expose their own configuration keys for sender number and
credentials. `sms_enabled` is the master switch. Non-live environments suppress
real delivery unless `sms_send_when_not_live` is explicitly enabled.

The broker contract is one outbound message attempt for a validated recipient.
Provider acceptance is not handset delivery. Record provider message IDs and
sanitized error codes when available; never log message bodies with sensitive
order data or any gateway credential.

Retries can create duplicate texts. Retry only failures known to be pre-acceptance,
or use a durable message/idempotency record. For gateway changes, configure and
test the new adapter in a non-live environment with real sending still suppressed,
then perform a controlled live test. Credential rotation must update all web and
worker processes and invalidate any cached broker instance.


## Consent gate and the one send path

`SmsBroker::send( $rawPhone, $iso2, $body, $options )` is the only path to a
gateway; `notify()` (order texts) and `sendTest()` (admin Test Send) call it.
In order it: honours `sms_enabled`, normalises the number to E.164, requires
an active `SmsConsent` row for the number and `purpose` (default
`order_updates`), prefixes `sms_brand_name` ("Brand: ...") unless the body
already starts with it, suppresses when not live, then sends. Only the admin
Test Send (`admin_test`) skips the switch, consent and suppression.

`sms_consent` keeps one row per opt-in with the exact disclosure wording,
source, order, user and IP; revoking sets `revoked_at` and keeps the row. A
STOP reply revokes every purpose for the number (`revoke( $phone, NULL, ... )`),
because carriers treat STOP as all messages from that sender.

`sms_message_log` gets one row per attempt with a status (`sent`, `failed`,
`suppressed`, `no_consent`, `invalid_phone`, `no_gateway`) and the provider
message id from `getLastMessageId()`; bodies are never stored. With
`sms_enabled` off nothing is attempted or logged.

Tables come from `admin/schema_inc.php` on install. An existing site database
needs the same DDL applied by hand before the package is activated; until the
tables exist every send fails at the log insert.

## Checkout opt-in

With `sms_enabled` and `sms_opt_in_enabled` on, `bit_setup_inc.php` registers
the `sms` Liberty service on commerce's order hooks:
`commerce_checkout_confirmation_tpl` renders `commerce_checkout_opt_in.tpl`
(unticked checkbox, mobile number prefilled from the billing phone, links to
`sms_terms_url` / `sms_privacy_url`), and `commerce_checkout_process_function`
(`sms_commerce_checkout_process` in `includes/sms_lib.php`) calls
`SmsOptIn::recordCheckoutOptIn()` once the order exists. The wording on the
page and the `disclosure_text` stored with the consent both come from
`SmsOptIn::getDisclosure()`; the brand is `sms_brand_name`, else the site
title. A new opt-in gets one confirmation text; a repeat opt-in for the same
number records nothing new. The box shows only when the order's billing
(else delivery) country is in `sms_opt_in_countries` (empty means US,CA, the
countries carrier registration covers; `ALL` means every country), and a
number whose own country is outside that list is not recorded. An invalid number records no consent and sets
`$order->mErrors['sms']`. Opting in is never required to place the order.

## Order texts

With `sms_enabled` on, `bit_setup_inc.php` also registers
`commerce_order_status_form_tpl` (`commerce_order_status_sms.tpl`, the
"SMS Customer" box on the admin order status form) and
`commerce_order_status_function` (`sms_commerce_order_status` →
`SmsOrderTexts::handleStatus()`).

- Ticked box: sends the edited message (default asks the customer to check
  their email) to the SMS To number. The box shows whether that number has
  opted in; a number that has not is refused and the reason shows as a
  warning. No automatic text is added on top.
- Automatic: when the status changes to a name listed in
  `sms_status_text_names` (comma separated, matched by name so ids can differ
  per site, e.g. `Shipped`), the opted-in number for the order (else for the
  customer) gets "Your order #N is now Shipped. <order url>". Customers who
  did not opt in are skipped quietly. Fires on every `updateStatus()` caller,
  including ShipStation.
- Each text sent or held back adds an order history row
  "📳 +1NNN: Brand: text", with "[held back: site is not live]" when
  suppressed. `SmsConsent::getActivePhone()` picks the number.

## Replies (STOP, START, HELP)

`inbound.php?gateway=<name>` is the provider's incoming-message webhook (HTTP
POST, no login). Only gateways implementing `SmsInboundGatewayInterface`
answer (Twilio today); others get 404. The provider signature is checked
first (Twilio: `X-Twilio-Signature`, HMAC-SHA1 with `sms_twilio_auth_token`
over the full URL plus sorted posted fields; the https form of the URL is
also tried because a proxy may pass the request on as http). A failed check
returns 403, records nothing, and writes the URL to the PHP error log.

`SmsInbound::handle()`:
- STOP, STOPALL, UNSUBSCRIBE, CANCEL, END, QUIT, OPTOUT, REVOKE: revoke every
  opt-in for the number (`revoked_source` keyword). No reply; the provider's
  opt-out reply stands.
- START, UNSTOP, YES, OPTIN: restore order updates only for a number that
  opted in before (keeps its user id). No reply.
- HELP, INFO: reply `sms_help_text` (brand prefixed) when set, else no reply
  so the provider's HELP reply stands.
- Each inbound text logs `in_stop`, `in_start`, `in_help` or `in_other`
  (purpose `inbound`, provider message id, a short note; no body).

The admin page `admin/consent.php` shows the webhook URL to paste into the
provider.

## Customer and admin pages

- `my.php` (Text Message Settings, login required): the customer's opted-in
  numbers with Stop Texts To This Number (revokes every purpose for that
  number, `revoked_source` account) and the numbers already stopped. Linked
  from the commerce account page through `commerce_account_tpl`.
- `admin/consent.php` (`p_sms_admin`, linked from the settings page):
  opt-ins and the send log, filtered by phone, order or customer user id,
  with Stop Texts per number (`revoked_source` admin).
- The checkout and admin phone prefill use `SmsBroker::resolvePhone()`:
  billing, delivery, then the customer's saved addresses, default first.

