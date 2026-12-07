<?php

declare(strict_types=1);

namespace Pushee\Tests;

use PHPUnit\Framework\TestCase;
use Pushee\Exceptions\WebhookSignatureException;
use Pushee\Identity;
use Pushee\Webhook;

final class WebhookTest extends TestCase
{
    // The test vector of docs/webhooks.md.
    private const TEST_VECTOR_SECRET = 'whsec_KEEP_THIS_ON_YOUR_SERVER_0123456789abcdef';

    private const BODY = '{"id":"01jg0000000000000000000000","type":"webhook.test","created_at":"2026-01-01T00:00:00.000Z","project_id":"01jf0000000000000000000000","data":{"webhook_id":"01jh0000000000000000000000","message":"This is a test event from Pushee."}}';

    private const HEADER = 't=1767225600,v1=d00ff153b34e21cbbf326fbeeced36a0c80ef97403314a7c3294daef5eebf7e1';

    private const NOW = 1767225600;

    public function test_the_documented_test_vector_verifies(): void
    {
        $this->assertTrue(Webhook::verify(self::BODY, self::HEADER, self::TEST_VECTOR_SECRET, now: self::NOW));
        $this->assertSame(self::HEADER, Webhook::sign(self::BODY, self::TEST_VECTOR_SECRET, self::NOW));

        $event = Webhook::constructEvent(self::BODY, self::HEADER, self::TEST_VECTOR_SECRET, now: self::NOW);
        $this->assertSame('webhook.test', $event['type']);
    }

    public function test_it_refuses_a_tampered_body_a_wrong_secret_and_a_stale_timestamp(): void
    {
        $this->assertFalse(Webhook::verify(self::BODY.' ', self::HEADER, self::TEST_VECTOR_SECRET, now: self::NOW));
        $this->assertFalse(Webhook::verify(self::BODY, self::HEADER, 'whsec_other', now: self::NOW));
        $this->assertFalse(Webhook::verify(self::BODY, self::HEADER, self::TEST_VECTOR_SECRET, now: self::NOW + 301));
        $this->assertFalse(Webhook::verify(self::BODY, self::HEADER, self::TEST_VECTOR_SECRET, now: self::NOW - 301));
        $this->assertTrue(Webhook::verify(self::BODY, self::HEADER, self::TEST_VECTOR_SECRET, now: self::NOW + 300));
        $this->assertTrue(Webhook::verify(self::BODY, self::HEADER, self::TEST_VECTOR_SECRET, tolerance: 600, now: self::NOW + 400));
    }

    public function test_it_refuses_malformed_headers(): void
    {
        foreach ([null, '', 'v1=d00ff153b34e21cbbf326fbeeced36a0c80ef97403314a7c3294daef5eebf7e1', 't=1767225600', 't=abc,v1=00', 'garbage'] as $header) {
            $this->assertFalse(Webhook::verify(self::BODY, $header, self::TEST_VECTOR_SECRET, now: self::NOW), (string) $header);
        }
    }

    public function test_any_of_two_signatures_after_a_rotation_is_enough(): void
    {
        $old = 't=1767225600,v1='.str_repeat('0', 64).',v1=d00ff153b34e21cbbf326fbeeced36a0c80ef97403314a7c3294daef5eebf7e1';

        $this->assertTrue(Webhook::verify(self::BODY, $old, self::TEST_VECTOR_SECRET, now: self::NOW));
        $this->assertTrue(Webhook::verify(self::BODY, ' t=1767225600 , v1=D00FF153B34E21CBBF326FBEECED36A0C80EF97403314A7C3294DAEF5EEBF7E1 ', self::TEST_VECTOR_SECRET, now: self::NOW));
    }

    public function test_construct_event_throws_on_a_bad_signature_or_body(): void
    {
        try {
            Webhook::constructEvent(self::BODY, 't=1,v1=00', self::TEST_VECTOR_SECRET, now: self::NOW);
            $this->fail('No exception');
        } catch (WebhookSignatureException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(WebhookSignatureException::class);
        Webhook::constructEvent('not json', Webhook::sign('not json', self::TEST_VECTOR_SECRET, self::NOW), self::TEST_VECTOR_SECRET, now: self::NOW);
    }

    public function test_the_identity_hash_is_the_hmac_of_the_external_id(): void
    {
        $this->assertSame(hash_hmac('sha256', 'user-42', 'secret'), Identity::hash('user-42', 'secret'));
        $this->assertSame(64, strlen(Identity::hash('user-42', 'secret')));

        $this->expectException(\InvalidArgumentException::class);
        Identity::hash('user-42', '');
    }
}
