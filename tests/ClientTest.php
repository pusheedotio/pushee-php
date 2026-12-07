<?php

declare(strict_types=1);

namespace Pushee\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pushee\Exceptions\ApiException;
use Pushee\Exceptions\AuthenticationException;
use Pushee\Exceptions\ConflictException;
use Pushee\Exceptions\ConnectionException;
use Pushee\Exceptions\MissingScopeException;
use Pushee\Exceptions\NotFoundException;
use Pushee\Exceptions\PermissionDeniedException;
use Pushee\Exceptions\QuotaExceededException;
use Pushee\Exceptions\RateLimitException;
use Pushee\Exceptions\ServerException;
use Pushee\Exceptions\ValidationException;
use Pushee\Pushee;
use Pushee\Tests\Support\MockClient;

final class ClientTest extends TestCase
{
    public function test_it_sends_the_key_and_json_headers(): void
    {
        $mock = (new MockClient)->push(200, ['project' => '01PROJECT']);

        $this->assertSame(['project' => '01PROJECT'], $mock->client()->ping());

        $request = $mock->last();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('https://pushee.io/api/v1/ping', (string) $request->getUri());
        $this->assertSame('Bearer sk_test_key', $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertSame('pushee-php/'.Pushee::VERSION, $request->getHeaderLine('User-Agent'));
        $this->assertFalse($request->hasHeader('Content-Type'));
    }

    public function test_it_requires_a_key(): void
    {
        $previous = getenv('PUSHEE_API_KEY');
        putenv('PUSHEE_API_KEY');

        try {
            $this->expectException(\InvalidArgumentException::class);
            new Pushee(httpClient: new MockClient);
        } finally {
            if ($previous !== false) {
                putenv('PUSHEE_API_KEY='.$previous);
            }
        }
    }

    public function test_the_key_is_not_in_debug_output(): void
    {
        $client = (new MockClient)->client();

        $this->assertStringNotContainsString('sk_test_key', print_r($client, true));
    }

    /**
     * @return iterable<string, array{int, array<string, mixed>, class-string<ApiException>}>
     */
    public static function errors(): iterable
    {
        yield '401' => [401, ['message' => 'Unauthenticated.'], AuthenticationException::class];
        yield '402' => [402, ['message' => 'Quota used up.', 'code' => 'push_limit_reached', 'errors' => ['limit' => ['Quota used up.']]], QuotaExceededException::class];
        yield '404' => [404, ['message' => 'Not found.'], NotFoundException::class];
        yield '409' => [409, ['message' => 'Already decided.', 'code' => 'already_decided'], ConflictException::class];
        yield '422' => [422, ['message' => 'The title field is required.', 'errors' => ['title' => ['The title field is required.']]], ValidationException::class];
        yield '418' => [418, ['message' => 'Teapot.'], ApiException::class];
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  class-string<ApiException>  $class
     */
    #[DataProvider('errors')]
    public function test_it_maps_errors_to_exceptions(int $status, array $body, string $class): void
    {
        $mock = (new MockClient)->push($status, $body);

        try {
            $mock->client()->notifications->get('01MISSING');
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertSame($class, $e::class);
            $this->assertSame($status, $e->status);
            $this->assertSame($body['message'], $e->getMessage());
            $this->assertSame($body['code'] ?? null, $e->errorCode);
            $this->assertSame($body['errors'] ?? [], $e->errors);
        }

        $this->assertCount(1, $mock->requests);
    }

    public function test_a_missing_scope_is_its_own_exception(): void
    {
        $mock = (new MockClient)->push(403, ['message' => 'This API key lacks the notifications:write scope.', 'required_scope' => 'notifications:write']);

        try {
            $mock->client()->notifications->create(['title' => 'Hi', 'all' => true]);
            $this->fail('No exception');
        } catch (MissingScopeException $e) {
            $this->assertInstanceOf(PermissionDeniedException::class, $e);
            $this->assertSame('notifications:write', $e->requiredScope);
            $this->assertSame(403, $e->status);
        }

        // Not retried: a 403 never changes by itself.
        $this->assertCount(1, $mock->requests);
    }

    public function test_a_403_without_scope_is_permission_denied(): void
    {
        $mock = (new MockClient)->push(403, ['message' => 'Forbidden.']);

        $this->expectException(PermissionDeniedException::class);
        $mock->client()->ping();
    }

    public function test_a_non_json_error_has_a_generic_message(): void
    {
        $mock = (new MockClient)->push(413, '<html>Too large</html>');

        try {
            $mock->client()->events->record([['name' => 'x', 'external_id' => 'u']]);
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertSame('HTTP 413', $e->getMessage());
            $this->assertSame('<html>Too large</html>', $e->body);
        }
    }

    public function test_it_retries_a_429_after_retry_after(): void
    {
        $mock = (new MockClient)
            ->push(429, ['message' => 'Too Many Attempts.'], ['Retry-After' => '3'])
            ->push(200, ['data' => [], 'next_cursor' => null]);

        $mock->client()->notifications->list();

        $this->assertCount(2, $mock->requests);
        $this->assertSame([3.0], $mock->sleeps);
    }

    public function test_a_429_is_retried_even_for_a_post_without_key(): void
    {
        $mock = (new MockClient)
            ->push(429, ['message' => 'Too Many Attempts.'], ['Retry-After' => '1'])
            ->push(200, ['accepted' => 1]);

        $mock->client()->events->record([['name' => 'purchase', 'external_id' => 'user-42']]);

        $this->assertCount(2, $mock->requests);
    }

    public function test_a_long_retry_after_is_not_waited_for(): void
    {
        $mock = (new MockClient)->push(429, ['message' => 'Too Many Attempts.'], ['Retry-After' => '3600']);

        try {
            $mock->client(maxRetryDelay: 60)->imports->create(['platform' => 'ios', 'app_identifier' => 'com.acme', 'csv' => 'id']);
            $this->fail('No exception');
        } catch (RateLimitException $e) {
            $this->assertSame(3600, $e->retryAfter);
        }

        $this->assertCount(1, $mock->requests);
        $this->assertSame([], $mock->sleeps);
    }

    public function test_it_gives_up_after_max_retries(): void
    {
        $mock = (new MockClient)
            ->push(503, ['message' => 'Down'])
            ->push(503, ['message' => 'Down'])
            ->push(503, ['message' => 'Down']);

        try {
            $mock->client(maxRetries: 2)->subscribers->get('01SUB');
            $this->fail('No exception');
        } catch (ServerException $e) {
            $this->assertSame(503, $e->status);
        }

        $this->assertCount(3, $mock->requests);
        $this->assertCount(2, $mock->sleeps);
        $this->assertLessThanOrEqual(0.625, $mock->sleeps[0]);
        $this->assertGreaterThanOrEqual(0.75, $mock->sleeps[1]);
    }

    public function test_a_post_without_idempotency_key_is_not_retried_on_a_5xx(): void
    {
        $mock = (new MockClient)->push(503, ['message' => 'Down'])->push(200, []);

        $this->expectException(ServerException::class);

        try {
            $mock->client()->events->record([['name' => 'purchase', 'external_id' => 'user-42']]);
        } finally {
            $this->assertCount(1, $mock->requests);
        }
    }

    public function test_a_notification_create_is_retried_with_the_same_generated_key(): void
    {
        $mock = (new MockClient)
            ->push(502, ['message' => 'Bad gateway'])
            ->pushNetworkError()
            ->push(202, ['id' => '01NOTIF', 'status' => 'queued']);

        $result = $mock->client()->notifications->create(['title' => 'Hi', 'all' => true]);

        $this->assertSame('01NOTIF', $result['id']);
        $this->assertCount(3, $mock->requests);
        $keys = array_map(fn ($r) => $r->getHeaderLine('Idempotency-Key'), $mock->requests);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $keys[0]);
        $this->assertSame([$keys[0], $keys[0], $keys[0]], $keys);
    }

    public function test_a_given_idempotency_key_is_sent(): void
    {
        $mock = (new MockClient)->push(202, ['id' => '01NOTIF']);

        $mock->client()->notifications->create(['title' => 'Hi', 'all' => true], 'order-1042');

        $this->assertSame('order-1042', $mock->last()->getHeaderLine('Idempotency-Key'));
    }

    public function test_network_errors_become_connection_exceptions(): void
    {
        $mock = (new MockClient)->pushNetworkError();

        $this->expectException(ConnectionException::class);

        try {
            $mock->client()->events->record([['name' => 'x', 'external_id' => 'u']]);
        } finally {
            $this->assertCount(1, $mock->requests);
        }
    }

    public function test_a_get_is_retried_after_a_network_error(): void
    {
        $mock = (new MockClient)->pushNetworkError()->push(200, ['id' => '01SUB']);

        $this->assertSame(['id' => '01SUB'], $mock->client()->subscribers->get('01SUB'));
        $this->assertCount(2, $mock->requests);
    }

    public function test_retries_can_be_turned_off(): void
    {
        $mock = (new MockClient)->push(429, ['message' => 'Too Many Attempts.'], ['Retry-After' => '1']);

        $this->expectException(RateLimitException::class);
        $mock->client(maxRetries: 0)->ping();
    }

    public function test_retry_after_accepts_an_http_date(): void
    {
        $this->assertSame(30, RateLimitException::parseRetryAfter(gmdate('D, d M Y H:i:s', 1_000_030).' GMT', 1_000_000));
        $this->assertNull(RateLimitException::parseRetryAfter('soon'));
        $this->assertNull(RateLimitException::parseRetryAfter(''));
    }
}
