# SMS package documentation

> Engineering documentation derived from the source in this package. The
> package's `includes/` directory must be denied to direct HTTP requests.

## Purpose

SMS provides a gateway-neutral broker for sending operational text messages.

## Responsibility

Owns gateway discovery, configuration, normalization, provider adapters,
recipient consent records, and the send log. No text reaches a gateway
without an active opt-in for that number and purpose.

## Dependencies

kernel, users, themes, liberty; an SMS provider account (Twilio, Telnyx,
Plivo, Bandwidth or Anveo).

Phone numbers are parsed with giggsey `libphonenumber-for-php-lite`, loaded
from `config/externals/libphonenumber/src/` (for example as a git submodule
of the site checkout).

Commerce is optional. When it is present, this package fills commerce's
generic order hooks; commerce never names this package.

Dependency direction matters: this package may depend on the packages above;
the dependencies do not thereby depend on this package.

## Boundary

Calling packages decide when messages are sent and own the associated business event.
Every text goes through `SmsBroker::send()`, which refuses a number without an
active opt-in for that purpose, so a calling package cannot text someone who
did not agree.

The brand at the start of every text and in the opt-in wording comes only from
the `sms_brand_name` setting (else the site title); nothing in the package
names a particular site.

## Hooks filled (Liberty service `sms`)

| Hook | Filled with | When |
|---|---|---|
| `commerce_checkout_confirmation_tpl` | opt-in checkbox and mobile number | `sms_enabled` and `sms_opt_in_enabled` |
| `commerce_checkout_process_function` | record the opt-in with the new order, send one confirmation text | same |
| `commerce_order_status_form_tpl` | admin "SMS Customer" box | `sms_enabled` |
| `commerce_order_status_function` | send the admin's text, or the automatic status text | `sms_enabled` |
| `commerce_account_tpl` | link to Text Message Settings | `sms_enabled` |

## Install

1. Place the package at `<site>/sms/` and the phone number library at
   `config/externals/libphonenumber/`.
2. Install the package from the Bitweaver installer (creates `sms_consent` and
   `sms_message_log`). An existing site can apply the same tables by hand.
3. Settings (`sms/admin/index.php`): gateway and its credentials, Brand Name,
   Terms and Privacy Policy URLs, then Enable SMS and Offer Text Message
   Opt-In. Keep "Send SMS when site is not live" off on test sites.
4. Point the provider's incoming-message webhook at the URL shown on
   `sms/admin/consent.php` so STOP and START replies are recorded.

## Documentation map

Index: [toc.md](toc.md).

- [Integrations and operations](integrations-operations.md) — gateway selection,
  configuration, suppression, retries, and credential rotation.
- [Architecture](architecture.md) — initialization, components, and request flow.
- [Source reference](source-reference.md) — source-derived files, classes,
  controllers, schema artifacts, plugins, and templates.
- [Development guide](development.md) — safe change workflow, extension points,
  validation, and maintenance guidance.
- [Security](security.md) — trust boundaries and direct-HTTP access requirements.
