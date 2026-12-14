# SMS security notes

## Direct HTTP access

The entire `includes/` subtree is private implementation material. The
package-level `.htaccess` denies Apache access recursively and explicitly
protects both `.htaccess` and `web.config`. The package-level `web.config`
denies all IIS users.

Nginx and Caddy do not consume directory-local access files. Their site
configuration must deny any URI path segment named `includes`:

### Nginx

```nginx
location ~ (^|/)includes(?:/|$) {
    deny all;
    return 403;
}
```

### Caddy

```caddyfile
@packageIncludes path_regexp packageIncludes (^|/)includes(?:/|$)
respond @packageIncludes 403
```

After deployment, request a known file beneath this package's `includes/`
directory and require HTTP 403 or 404. A PHP 500 response is a failure because
it proves that the server executed a directly requested implementation file.

## Application trust boundaries

- Request, cookie, header, upload, webhook, and API data are untrusted.
- Authentication does not imply authorization.
- Content-level access can be stricter than a global package permission.
- Identifiers must be validated before use in SQL, paths, redirects, or object
  construction.
- Secrets and credentials must remain in protected configuration, never in
  templates, responses, logs, or these documents.
- File operations must use validated storage helpers and must prevent traversal.

## Webhook and customer controls

- `inbound.php` takes no login. It answers 404 unless the package is active,
  the named gateway implements `SmsInboundGatewayInterface`, and the request
  is a POST. The provider signature is checked before anything is read or
  written; a failure returns 403 and records nothing. The gateway's auth token
  is the signing key, so rotating it must also update the provider console.
- STOP from any number revokes every opt-in for that number. START restores
  order updates only for a number that opted in before; it never creates a
  first opt-in.
- `my.php` (login required, ticket checked) stops only numbers found on the
  logged-in user's own opt-ins.
- `admin/index.php` and `admin/consent.php` require `p_sms_admin` and a ticket
  on every change.
- Message bodies are never stored in `sms_message_log`; order history rows
  hold the text that was sent, under the order's own access rules.

## Package boundary

Calling packages decide when messages are sent and own the associated business event.
