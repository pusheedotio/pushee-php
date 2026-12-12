# Changelog

All notable changes to `pushee/pushee-php` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses [semantic versioning](https://semver.org/).

## [1.2.0] - 2026-12-12

### Added

- `media->upload()` and `media->uploadFile()`: upload a JPEG, PNG, GIF or WebP image (raw bytes or base64) and get the URL for `image_url`.
- `notifications->retryFailed()`, and the `recurrence_id` filter on `notifications->list()`.
- `recurrences`: `list`, `create`, `get`, `update`, `delete`, `pause`, `resume`.
- `inAppMessages`: `list`, `create`, `get`, `update`, `delete`.
- `inbox` (Message Center): `list`, `get`, `update`, `delete`.
- `subscriberOperations`: `start`, `get`.
- `users->merge()` and `users->consent()`.
- `whatsapp`: `create`, `get`, `templates`; `whatsapp->subscribers`: `list`, `create`, `get`, `delete`, `optOut`.
- `attributes`: `list`, `create`, `get`, `update`, `delete`.

## [1.1.1]

### Changed

- Tested with Guzzle 8 (the default HTTP client is created with the same options when Guzzle 7 or 8 is installed) and PHPUnit 13. No API change.

## [1.1.0]

### Added

- `segments()->listWithMeta()` returns `['data' => …, 'truncated' => bool]`, so callers can see when the segment list was cut off.

### Fixed

- `imports()->create()` documents `platform` and `app_identifier` as optional.

## [1.0.0]

### Added

- `Pushee\Pushee` client for the REST API (`/api/v1`) on any PSR-18 client: key from arguments or `PUSHEE_API_KEY`, timeout for the default Guzzle or Symfony client.
- Resources: `notifications` (incl. A/B `pickWinner`), `templates`, `segments`, `subscribers`, `users` (aliases, export, erasure), `events`, `webhooks`, `imports`, `ping`, `sms` (+ `sms->subscribers`), `emails`, `emailContacts`, `journeys`, `liveActivities`.
- Automatic retries for 429 (honouring `Retry-After`) and, for requests that are safe to repeat, 5xx and network errors.
- Automatic `Idempotency-Key` for `notifications->create`, `emails->create` and `liveActivities->start/update/end`.
- Cursor pagination with `Page` and `autoPaging()`.
- Typed exceptions (`AuthenticationException`, `MissingScopeException` with `requiredScope` for keys without the operation's scope, `QuotaExceededException`, `ValidationException`, `RateLimitException`, ...).
- `Webhook::verify()`, `Webhook::constructEvent()`, `Webhook::sign()` and `Identity::hash()`.
