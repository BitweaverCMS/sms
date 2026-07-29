# SMS source reference

> Generated from the current checkout and then intended for human review.
> Paths are relative to the package root.

## Inventory summary

| Artifact | Count |
|---|---:|
| PHP files | 9 |
| Smarty templates | 1 |
| JavaScript files | 0 |
| CSS files | 0 |

## Bootstrap and schema artifacts

- `includes/bit_setup_inc.php`

## First-party classes and interfaces

- `includes/classes/SmsBroker.php:4` — `class SmsBroker {`
- `includes/classes/SmsGatewayInterface.php:9` — `interface SmsGatewayInterface {`
- `includes/classes/gateways/AnveoSmsGateway.php:6` — `class AnveoSmsGateway implements SmsGatewayInterface {`
- `includes/classes/gateways/BandwidthSmsGateway.php:6` — `class BandwidthSmsGateway implements SmsGatewayInterface {`
- `includes/classes/gateways/PlivoSmsGateway.php:6` — `class PlivoSmsGateway implements SmsGatewayInterface {`
- `includes/classes/gateways/TelnyxSmsGateway.php:6` — `class TelnyxSmsGateway implements SmsGatewayInterface {`
- `includes/classes/gateways/TwilioSmsGateway.php:4` — `class TwilioSmsGateway implements SmsGatewayInterface {`

## Web-facing PHP controllers

- `admin/index.php`

## Declared schema tables

No table declaration was mechanically identified. Inspect schema files and runtime SQL before concluding that the package is stateless.

## Plugin and module directories


## Templates

- `templates/admin_sms_config.tpl`

## Reading cautions

- Presence in this inventory does not make a file a supported public API.
- Bundled third-party libraries must be distinguished from package-owned code.
- Base schema files do not prove the migration state of a deployed database.
- Controllers may rely on include files, globals, services, and template callbacks not visible from their filename alone.
