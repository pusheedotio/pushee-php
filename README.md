# Pushee PHP SDK

[![CI](https://github.com/pusheedotio/pushee-php/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/pusheedotio/pushee-php/actions/workflows/ci.yml)

`pushee/pushee-php` calls the [Pushee](https://pushee.io) REST API from your PHP server: send push notifications, SMS and email, manage subscribers, segments, templates and webhooks, and verify the webhooks Pushee sends you. It works with any PSR-18 HTTP client and needs PHP 8.2 or newer.

Using Laravel? Install [`pushee/laravel`](https://pushee.io/docs/laravel) instead: it brings this SDK plus a notification channel, a facade and a webhook route.

The SDK authenticates with a project's **REST key** (`sk_...`). It is a server secret: never ship it in an app or a web page.

## Install

```bash
composer require pushee/pushee-php guzzlehttp/guzzle
```

Any PSR-18 client works; Guzzle and the Symfony HTTP client are used automatically (with the configured timeout), anything else is found through `php-http/discovery`.

## Configure

```php
use Pushee\Pushee;

$pushee = new Pushee(apiKey: getenv('PUSHEE_API_KEY'));

$pushee->ping(); // ['project' => '01J...']
```

| Argument | Default | Meaning |
| --- | --- | --- |
| `apiKey` | `PUSHEE_API_KEY` | The project's REST key |
| `timeout` | `30.0` | Seconds, for the default Guzzle / Symfony client. Configure your own client's timeout yourself |
| `maxRetries` | `2` | Retries after the first attempt (see [Retries](#retries)) |
| `maxRetryDelay` | `60.0` | A `Retry-After` longer than this many seconds is not waited for |
| `httpClient`, `requestFactory`, `streamFactory` | discovered | Your own PSR-18 client and PSR-17 factories |
| `sleep` | `usleep` | Replaces the wait between retries (tests) |

## Send a notification

```php
$notification = $pushee->notifications->create([
    'title' => 'Order shipped',
    'body' => 'Your order #1042 is on its way.',
    'data' => ['order_id' => '1042', 'deep_link' => 'acme://orders/1042'],
    'external_ids' => ['user-42'],
], idempotencyKey: 'order-1042-shipped');

$notification['id'];     // keep it to read the delivery numbers later
$notification['status']; // "queued"
```

The array is the body of `POST /api/v1/notifications` as it is: exactly one audience (`all`, `subscriber_ids`, `external_ids`, `segment_id` or `filters`) and any of `localized`, `template_id`, `image_url`, `actions`, `collapse_id`, `thread_id`, `ios_interruption_level`, `android_channel_id`, `schedule`, `throttle_per_minute`, `ignore_frequency_cap`, `variants` and `ab_test`. Fields the SDK does not know yet are sent unchanged.

```php
// Scheduled in each subscriber's own time zone, in their language, to a saved segment.
$pushee->notifications->create([
    'title' => 'Flash sale',
    'localized' => ['de' => ['title' => 'Blitzangebot']],
    'segment_id' => '01JSEGMENT...',
    'schedule' => ['mode' => 'local', 'time' => '09:00'],
]);

$pushee->notifications->get($id);
$pushee->notifications->cancel($id);
$pushee->notifications->pickWinner($id, 'B'); // A/B test in winner mode; null sends the leader
$pushee->notifications->retryFailed($id);     // send the failed deliveries again
```

### With an image

Upload the image first and use its URL as `image_url`. `upload()` takes the file contents or a base64 string (a `data:image/...;base64,` prefix is fine); JPEG, PNG, GIF or WebP up to 5 MiB.

```php
$url = $pushee->media->upload(file_get_contents('hero.png')); // or ->uploadFile('hero.png')

$pushee->notifications->create([
    'title' => 'New arrivals',
    'image_url' => $url,
    'segment_id' => '01JSEGMENT...',
]);
```

## Every resource

| Resource | Methods |
| --- | --- |
| `notifications` | `create`, `list`, `get`, `cancel`, `pickWinner`, `retryFailed` |
| `media` | `upload`, `uploadFile` (both return the image URL) |
| `recurrences` | `list`, `create`, `get`, `update`, `delete`, `pause`, `resume` |
| `inAppMessages` | `list`, `create`, `get`, `update`, `delete` |
| `inbox` | `list`, `get`, `update`, `delete` |
| `templates` | `list`, `create`, `get`, `update`, `delete` |
| `segments` | `list`, `create`, `get`, `update`, `delete` |
| `subscribers` | `list`, `get`, `delete`, `updateTags`, `setExternalId`, `lookup` |
| `users` | `get`, `updateAliases`, `export`, `erase`, `erasure`, `merge`, `consent` |
| `subscriberOperations` | `start`, `get` |
| `attributes` | `list`, `create`, `get`, `update`, `delete` |
| `events` | `record` |
| `webhooks` | `list`, `create`, `get`, `update`, `delete`, `rotateSecret`, `test` |
| `imports` | `create`, `get`, `errors` (the CSV report as a string) |
| `sms` | `create`, `get`, `messages`, `cancel`; `sms->subscribers`: `list`, `create`, `get`, `update`, `delete`, `updateTags`, `setExternalId` |
| `whatsapp` | `create`, `get`, `templates`; `whatsapp->subscribers`: `list`, `create`, `get`, `delete`, `optOut` |
| `emails` | `create`, `list`, `get`, `cancel` |
| `emailContacts` | `list`, `create`, `get`, `update`, `delete` |
| `journeys` | `list`, `get`, `stats`, `enroll`, `exit` |
| `liveActivities` | `get`, `getUpdate`, `start`, `update`, `end` |

Responses are the decoded JSON as arrays, exactly as the [REST API reference](https://pushee.io/docs/rest-api) describes them. The SMS, WhatsApp, email and Live Activity endpoints wrap one object in `{"data": {...}}`; the SDK returns the object itself.

```php
$pushee->subscribers->updateTags($subscriberId, ['plan' => 'pro', 'trial' => null]); // null removes a tag
$pushee->subscribers->setExternalId($subscriberId, null);                            // null clears it
$pushee->subscribers->lookup(['user-42'], verifiedOnly: true);

$pushee->events->record([
    ['name' => 'purchase', 'external_id' => 'user-42', 'value' => 49.90, 'properties' => ['sku' => 'A-1']],
]);

$pushee->users->updateAliases('user-42', ['crm_id' => 'C-1009']);
$erasure = $pushee->users->erase('user-42'); // GDPR erasure, runs in the background
$pushee->users->erasure($erasure['id']);     // poll until status is "completed"

$operation = $pushee->users->merge('guest-7', into: 'user-42'); // runs in the background
$pushee->subscriberOperations->get($operation['id']);          // poll until status is "completed"
$pushee->users->consent('user-42', ['channel' => 'email']);

// A recurring notification: Monday to Friday at 09:00 in each subscriber's local time.
$recurrence = $pushee->recurrences->create([
    'name' => 'Daily digest',
    'title' => 'Your daily digest',
    'segment_id' => '01JSEGMENT...',
    'schedule' => ['frequency' => 'weekly', 'weekdays' => ['mon', 'tue', 'wed', 'thu', 'fri'], 'time' => '09:00', 'local_time' => true],
]);
$pushee->recurrences->pause($recurrence['id']);

$pushee->whatsapp->create([
    'external_id' => 'user-42',
    'template' => ['name' => 'order_shipped', 'language' => 'en_US', 'parameters' => ['body' => ['A-1042']]],
]);
```

## Pagination

Lists with a cursor (notifications, subscribers, journeys, emails, email contacts, SMS subscribers, SMS messages, WhatsApp subscribers, in-app messages and the inbox) return a `Pushee\Page`:

```php
$page = $pushee->notifications->list(['status' => 'sent', 'limit' => 50]);

foreach ($page as $notification) { /* this page */ }
$page->nextCursor; // null on the last page
$next = $page->next();

foreach ($pushee->subscribers->list(['platform' => 'ios'])->autoPaging() as $subscriber) {
    // every subscriber, fetching page after page
}
```

Templates, segments, webhooks, recurrences and attributes are not paged: `list()` returns all of them.

## Errors

Every exception implements `Pushee\Exceptions\PusheeException`.

| Exception | When |
| --- | --- |
| `AuthenticationException` | 401: missing, unknown or revoked key |
| `QuotaExceededException` | 402: a plan limit is used up; `errorCode` is `push_limit_reached`, `sms_limit_reached`, ... |
| `PermissionDeniedException` | 403 |
| `MissingScopeException` | 403 because the REST key lacks the operation's scope; `requiredScope` names it (`notifications:write`, ...). Extends `PermissionDeniedException` |
| `NotFoundException` | 404: unknown id, or an id of another project |
| `ConflictException` | 409: see `errorCode` (`already_decided`, `journey_not_active`, ...) |
| `ValidationException` | 422: `errors` maps each field to its messages |
| `RateLimitException` | 429 after the retries; `retryAfter` in seconds |
| `ServerException` | 5xx after the retries |
| `ApiException` | the base of the above (`status`, `errorCode`, `errors`, `body`, `headers`) |
| `ConnectionException` | no answer: DNS, TLS, timeout |

```php
try {
    $pushee->notifications->create($params);
} catch (\Pushee\Exceptions\ValidationException $e) {
    $e->errors; // field => list of messages, e.g. ['targeting' => [...]]
}
```

## Retries

- A `429` is retried after `Retry-After` (the request was not processed). A `Retry-After` longer than `maxRetryDelay` is not waited for: the hourly limits (imports, GDPR operations) throw a `RateLimitException` with `retryAfter` at once.
- A `5xx` or a network error is retried only when repeating the request is safe: `GET`, `PUT`, `PATCH`, `DELETE`, and `POST` requests with an `Idempotency-Key`. Waits grow exponentially (0.5 s, 1 s, 2 s, ... at most 8 s) with jitter.

## Idempotency

`notifications->create`, `emails->create` and `liveActivities->start/update/end` always send an `Idempotency-Key`: yours when you pass one, otherwise a random one that the SDK reuses for its own retries. Pass your own key (an order id, a job id) to make retries across processes or queue attempts safe too: Pushee answers a repeat with the original notification instead of sending again.

## Webhooks

Verify the raw body before you trust anything in a webhook request:

```php
use Pushee\Webhook;

$body = file_get_contents('php://input');

try {
    $event = Webhook::constructEvent($body, $_SERVER['HTTP_PUSHEE_SIGNATURE'] ?? null, getenv('PUSHEE_WEBHOOK_SECRET'));
} catch (\Pushee\Exceptions\WebhookSignatureException) {
    http_response_code(400);
    exit;
}

// Skip $event['id'] if you have seen it, queue the work, answer 2xx quickly.
http_response_code(204);
```

`Webhook::verify($body, $header, $secret, tolerance: 300)` returns a bool instead; it accepts any of several `v1` signatures (during a secret rotation) and refuses timestamps more than 5 minutes off. `Webhook::sign($body, $secret)` builds a header for your own tests.

## Identity verification

```php
use Pushee\Identity;

// On your server, for the signed-in user; hand it to the app, which passes it to the Pushee SDK.
$hash = Identity::hash($user->id, getenv('PUSHEE_IDENTITY_SECRET'));
```

## Development

```bash
composer install
composer test     # PHPUnit against a mock PSR-18 client
composer analyse  # PHPStan level 8
```

## License

MIT
