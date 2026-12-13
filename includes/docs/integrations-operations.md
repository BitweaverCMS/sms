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
