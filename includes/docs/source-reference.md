# SMS source reference

> Paths are relative to the package root. Checked against the source by hand.

## Bootstrap and schema

- `includes/bit_setup_inc.php` — registers the package, autoloads the phone
  number library, and registers the `sms` Liberty service on commerce's hooks
  (see [README.md](README.md)).
- `admin/schema_inc.php` — tables `sms_consent` and `sms_message_log`, their
  sequences and indexes, permission `p_sms_admin`, default
  `sms_default_gateway`.
- `includes/sms_lib.php` — service functions `sms_commerce_checkout_process()`
  and `sms_commerce_order_status()`.

## Classes and interfaces (`includes/classes/`)

| File | Role |
|---|---|
| `SmsBroker.php` | The one send path: switch, E.164, consent check, brand prefix, not-live suppression, send log; gateway discovery; phone lookup on an order (`resolvePhone()`); settings list. |
| `SmsConsent.php` | Opt-in rows: grant, revoke, active check, active phone for an order or user, lists for the customer and admin pages. |
| `SmsOptIn.php` | Checkout opt-in wording (`getDisclosure()`), template values, and recording the opt-in with the order. |
| `SmsOrderTexts.php` | Admin "SMS Customer" box values, automatic status texts, order history row per text. |
| `SmsInbound.php` | STOP / START / HELP handling for incoming texts, webhook URL. |
| `SmsGatewayInterface.php` | Outbound adapter contract. |
| `SmsInboundGatewayInterface.php` | Incoming-text contract: signature check, parse, reply body. |
| `gateways/*SmsGateway.php` | Adapters: Anveo, Bandwidth, Plivo, Telnyx, Twilio (Twilio also implements the inbound interface). A new file here named `<Name>SmsGateway.php` is discovered automatically. |

## Web-facing controllers

| File | Access | Purpose |
|---|---|---|
| `admin/index.php` | `p_sms_admin` | Settings, per-gateway credentials, Test Send. |
| `admin/consent.php` | `p_sms_admin` | Opt-ins and send log; Stop Texts per number. |
| `my.php` | logged in | Text Message Settings: the customer's numbers, Stop Texts To This Number. |
| `inbound.php` | provider signature | Incoming-text webhook, `?gateway=<name>`, POST only. |

## Smarty plugins (`smartyplugins/`)

- `function.sms_order_phone.php` — `{sms_order_phone order=$order assign=var}`:
  the phone to prefill for an order.
- `function.sms_opt_in_offered.php` — `{sms_opt_in_offered order=$order assign=var}`:
  TRUE when the opt-in is offered for the order (offer on, address in an
  offered country).
- `function.sms_order_text_form.php` — `{sms_order_text_form order=$gBitOrder}`:
  assigns `$smsOrderText` for the admin box.

## Templates (`templates/`)

| File | Where it shows |
|---|---|
| `admin_sms_config.tpl` | `admin/index.php` |
| `admin_sms_consent.tpl` | `admin/consent.php` |
| `sms_my.tpl` | `my.php` |
| `commerce_checkout_opt_in.tpl` | checkout confirmation (`commerce_checkout_confirmation_tpl`) |
| `commerce_order_status_sms.tpl` | admin order status form (`commerce_order_status_form_tpl`) |
| `commerce_account_sms.tpl` | customer account page link (`commerce_account_tpl`) |

## Reading cautions

- Base schema files do not prove the migration state of a deployed database.
- Presence in this list does not make a file a supported public API; the
  classes above are called only through the service hooks, the controllers and
  `SmsBroker::send()`.
