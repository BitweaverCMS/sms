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

