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

kernel, users, themes; external SMS providers.

Dependency direction matters: this package may depend on the packages above;
the dependencies do not thereby depend on this package.

## Boundary

Calling packages decide when messages are sent and own the associated business event.

## Documentation map

- [Integrations and operations](integrations-operations.md) — gateway selection,
  configuration, suppression, retries, and credential rotation.
- [Architecture](architecture.md) — initialization, components, and request flow.
- [Source reference](source-reference.md) — source-derived files, classes,
  controllers, schema artifacts, plugins, and templates.
- [Development guide](development.md) — safe change workflow, extension points,
  validation, and maintenance guidance.
- [Security](security.md) — trust boundaries and direct-HTTP access requirements.
