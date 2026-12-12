<?php

declare(strict_types=1);

namespace Pushee\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pushee\Pushee;
use Pushee\Tests\Support\MockClient;

final class ResourcesTest extends TestCase
{
    /**
     * Every call: what it sends (method, path with query, JSON body).
     *
     * @return iterable<string, array{\Closure(Pushee): mixed, string, string, mixed}>
     */
    public static function calls(): iterable
    {
        $base = 'https://pushee.io/api/v1/';

        yield 'notifications.create' => [fn (Pushee $p) => $p->notifications->create(['title' => 'Hi', 'segment_id' => '01SEG', 'schedule' => ['mode' => 'local', 'time' => '09:00']]), 'POST', $base.'notifications', ['title' => 'Hi', 'segment_id' => '01SEG', 'schedule' => ['mode' => 'local', 'time' => '09:00']]];
        yield 'notifications.list' => [fn (Pushee $p) => $p->notifications->list(['limit' => 10, 'status' => 'sent']), 'GET', $base.'notifications?limit=10&status=sent', null];
        yield 'notifications.get' => [fn (Pushee $p) => $p->notifications->get('01N'), 'GET', $base.'notifications/01N', null];
        yield 'notifications.cancel' => [fn (Pushee $p) => $p->notifications->cancel('01N'), 'POST', $base.'notifications/01N/cancel', null];
        yield 'notifications.pickWinner' => [fn (Pushee $p) => $p->notifications->pickWinner('01N', 'B'), 'POST', $base.'notifications/01N/ab-test/winner', ['variant' => 'B']];
        yield 'notifications.pickWinner leader' => [fn (Pushee $p) => $p->notifications->pickWinner('01N'), 'POST', $base.'notifications/01N/ab-test/winner', '{}'];

        yield 'templates.create' => [fn (Pushee $p) => $p->templates->create(['name' => 'Welcome', 'title' => 'Hi']), 'POST', $base.'templates', ['name' => 'Welcome', 'title' => 'Hi']];
        yield 'templates.get' => [fn (Pushee $p) => $p->templates->get('01T'), 'GET', $base.'templates/01T', null];
        yield 'templates.update' => [fn (Pushee $p) => $p->templates->update('01T', ['body' => null]), 'PATCH', $base.'templates/01T', ['body' => null]];
        yield 'templates.delete' => [fn (Pushee $p) => $p->templates->delete('01T'), 'DELETE', $base.'templates/01T', null];

        yield 'segments.create' => [fn (Pushee $p) => $p->segments->create(['name' => 'DE', 'definition' => ['match' => 'all', 'rules' => []]]), 'POST', $base.'segments', ['name' => 'DE', 'definition' => ['match' => 'all', 'rules' => []]]];
        yield 'segments.get' => [fn (Pushee $p) => $p->segments->get('01S'), 'GET', $base.'segments/01S', null];
        yield 'segments.update' => [fn (Pushee $p) => $p->segments->update('01S', ['name' => 'AT']), 'PATCH', $base.'segments/01S', ['name' => 'AT']];
        yield 'segments.delete' => [fn (Pushee $p) => $p->segments->delete('01S'), 'DELETE', $base.'segments/01S', null];

        yield 'subscribers.list' => [fn (Pushee $p) => $p->subscribers->list(['external_id' => 'user/42', 'identity_verified' => true, 'tag' => 'plan:pro']), 'GET', $base.'subscribers?external_id=user%2F42&identity_verified=true&tag=plan%3Apro', null];
        yield 'subscribers.get' => [fn (Pushee $p) => $p->subscribers->get('01D'), 'GET', $base.'subscribers/01D', null];
        yield 'subscribers.delete' => [fn (Pushee $p) => $p->subscribers->delete('01D'), 'DELETE', $base.'subscribers/01D', null];
        yield 'subscribers.updateTags' => [fn (Pushee $p) => $p->subscribers->updateTags('01D', ['plan' => 'pro', 'beta' => null]), 'PUT', $base.'subscribers/01D/tags', ['tags' => ['plan' => 'pro', 'beta' => null]]];
        yield 'subscribers.setExternalId clear' => [fn (Pushee $p) => $p->subscribers->setExternalId('01D', null), 'PUT', $base.'subscribers/01D/external-id', ['external_id' => null]];
        yield 'subscribers.lookup' => [fn (Pushee $p) => $p->subscribers->lookup(['user-42'], true), 'POST', $base.'subscribers/lookup', ['external_ids' => ['user-42'], 'verified_only' => true]];

        yield 'users.get' => [fn (Pushee $p) => $p->users->get('user/42'), 'GET', $base.'users/user%2F42', null];
        yield 'users.updateAliases' => [fn (Pushee $p) => $p->users->updateAliases('user-42', ['crm_id' => 'C-1']), 'PUT', $base.'users/user-42/aliases', ['aliases' => ['crm_id' => 'C-1']]];
        yield 'users.export' => [fn (Pushee $p) => $p->users->export('user 42'), 'GET', $base.'users/user%2042/export', null];
        yield 'users.erase' => [fn (Pushee $p) => $p->users->erase('user-42'), 'DELETE', $base.'users/user-42', null];
        yield 'users.erasure' => [fn (Pushee $p) => $p->users->erasure('01E'), 'GET', $base.'erasures/01E', null];

        yield 'events.record' => [fn (Pushee $p) => $p->events->record([['name' => 'purchase', 'external_id' => 'user-42', 'value' => 9.5]]), 'POST', $base.'events', ['events' => [['name' => 'purchase', 'external_id' => 'user-42', 'value' => 9.5]]]];

        yield 'webhooks.create' => [fn (Pushee $p) => $p->webhooks->create(['url' => 'https://hooks.example.com', 'events' => ['*']]), 'POST', $base.'webhooks', ['url' => 'https://hooks.example.com', 'events' => ['*']]];
        yield 'webhooks.get' => [fn (Pushee $p) => $p->webhooks->get('01W'), 'GET', $base.'webhooks/01W', null];
        yield 'webhooks.update' => [fn (Pushee $p) => $p->webhooks->update('01W', ['enabled' => false]), 'PATCH', $base.'webhooks/01W', ['enabled' => false]];
        yield 'webhooks.delete' => [fn (Pushee $p) => $p->webhooks->delete('01W'), 'DELETE', $base.'webhooks/01W', null];
        yield 'webhooks.rotateSecret' => [fn (Pushee $p) => $p->webhooks->rotateSecret('01W', 0), 'POST', $base.'webhooks/01W/rotate-secret', ['grace_period_hours' => 0]];
        yield 'webhooks.test' => [fn (Pushee $p) => $p->webhooks->test('01W'), 'POST', $base.'webhooks/01W/test', null];

        yield 'imports.create' => [fn (Pushee $p) => $p->imports->create(['platform' => 'ios', 'app_identifier' => 'com.acme', 'csv' => "id\n1"]), 'POST', $base.'imports', ['platform' => 'ios', 'app_identifier' => 'com.acme', 'csv' => "id\n1"]];
        yield 'imports.get' => [fn (Pushee $p) => $p->imports->get('01I'), 'GET', $base.'imports/01I', null];

        yield 'sms.create' => [fn (Pushee $p) => $p->sms->create(['body' => 'Hi', 'all' => true]), 'POST', $base.'sms', ['body' => 'Hi', 'all' => true]];
        yield 'sms.get' => [fn (Pushee $p) => $p->sms->get('01X'), 'GET', $base.'sms/01X', null];
        yield 'sms.messages' => [fn (Pushee $p) => $p->sms->messages('01X', ['status' => 'failed']), 'GET', $base.'sms/01X/messages?status=failed', null];
        yield 'sms.cancel' => [fn (Pushee $p) => $p->sms->cancel('01X'), 'POST', $base.'sms/01X/cancel', null];
        yield 'sms.subscribers.list' => [fn (Pushee $p) => $p->sms->subscribers->list(['phone' => '+4915112345678']), 'GET', $base.'sms/subscribers?phone=%2B4915112345678', null];
        yield 'sms.subscribers.create' => [fn (Pushee $p) => $p->sms->subscribers->create(['phone' => '+4915112345678']), 'POST', $base.'sms/subscribers', ['phone' => '+4915112345678']];
        yield 'sms.subscribers.update' => [fn (Pushee $p) => $p->sms->subscribers->update('01P', ['language' => 'de']), 'PATCH', $base.'sms/subscribers/01P', ['language' => 'de']];
        yield 'sms.subscribers.tags' => [fn (Pushee $p) => $p->sms->subscribers->updateTags('01P', ['a' => '1']), 'PUT', $base.'sms/subscribers/01P/tags', ['tags' => ['a' => '1']]];
        yield 'sms.subscribers.externalId' => [fn (Pushee $p) => $p->sms->subscribers->setExternalId('01P', 'u'), 'PUT', $base.'sms/subscribers/01P/external-id', ['external_id' => 'u']];
        yield 'sms.subscribers.delete' => [fn (Pushee $p) => $p->sms->subscribers->delete('01P'), 'DELETE', $base.'sms/subscribers/01P', null];

        yield 'emails.create' => [fn (Pushee $p) => $p->emails->create(['subject' => 'Hi', 'all' => true]), 'POST', $base.'emails', ['subject' => 'Hi', 'all' => true]];
        yield 'emails.list' => [fn (Pushee $p) => $p->emails->list(['kind' => 'transactional']), 'GET', $base.'emails?kind=transactional', null];
        yield 'emails.cancel' => [fn (Pushee $p) => $p->emails->cancel('01M'), 'POST', $base.'emails/01M/cancel', null];
        yield 'emailContacts.create' => [fn (Pushee $p) => $p->emailContacts->create(['email' => 'a@example.com']), 'POST', $base.'email-contacts', ['email' => 'a@example.com']];
        yield 'emailContacts.update' => [fn (Pushee $p) => $p->emailContacts->update('01C', ['name' => 'A']), 'PATCH', $base.'email-contacts/01C', ['name' => 'A']];
        yield 'emailContacts.delete' => [fn (Pushee $p) => $p->emailContacts->delete('01C'), 'DELETE', $base.'email-contacts/01C', null];

        yield 'journeys.list' => [fn (Pushee $p) => $p->journeys->list(['status' => 'active']), 'GET', $base.'journeys?status=active', null];
        yield 'journeys.stats' => [fn (Pushee $p) => $p->journeys->stats('01J'), 'GET', $base.'journeys/01J/stats', null];
        yield 'journeys.enroll' => [fn (Pushee $p) => $p->journeys->enroll('01J', ['external_id' => 'user-42']), 'POST', $base.'journeys/01J/enroll', ['external_id' => 'user-42']];
        yield 'journeys.exit' => [fn (Pushee $p) => $p->journeys->exit('01J', ['subscriber_id' => '01D']), 'POST', $base.'journeys/01J/exit', ['subscriber_id' => '01D']];

        yield 'liveActivities.get' => [fn (Pushee $p) => $p->liveActivities->get('order-1042'), 'GET', $base.'live-activities/order-1042', null];
        yield 'liveActivities.getUpdate' => [fn (Pushee $p) => $p->liveActivities->getUpdate('01U'), 'GET', $base.'live-activity-updates/01U', null];
        yield 'liveActivities.start' => [fn (Pushee $p) => $p->liveActivities->start('DeliveryAttributes', ['external_ids' => ['user-42']]), 'POST', $base.'live-activities/DeliveryAttributes/start', ['external_ids' => ['user-42']]];
        yield 'liveActivities.update' => [fn (Pushee $p) => $p->liveActivities->update('order-1042', ['content_state' => ['eta' => 5]]), 'POST', $base.'live-activities/order-1042/update', ['content_state' => ['eta' => 5]]];
        yield 'liveActivities.end' => [fn (Pushee $p) => $p->liveActivities->end('order-1042'), 'POST', $base.'live-activities/order-1042/end', '{}'];

        yield 'notifications.retryFailed' => [fn (Pushee $p) => $p->notifications->retryFailed('01N'), 'POST', $base.'notifications/01N/retry-failed', null];
        yield 'notifications.list recurrence' => [fn (Pushee $p) => $p->notifications->list(['recurrence_id' => '01R']), 'GET', $base.'notifications?recurrence_id=01R', null];

        yield 'media.upload base64' => [fn (Pushee $p) => $p->media->upload('data:image/png;base64,iVBORw0KGgo='), 'POST', $base.'media', ['data' => 'data:image/png;base64,iVBORw0KGgo=']];
        yield 'media.upload bytes' => [fn (Pushee $p) => $p->media->upload("\x89PNG\r\n\x1A\n"), 'POST', $base.'media', ['data' => 'iVBORw0KGgo=']];

        yield 'recurrences.list' => [fn (Pushee $p) => $p->recurrences->list(), 'GET', $base.'recurrences', null];
        yield 'recurrences.create' => [fn (Pushee $p) => $p->recurrences->create(['name' => 'Daily', 'title' => 'Hi', 'all' => true, 'schedule' => ['frequency' => 'daily', 'time' => '09:00']]), 'POST', $base.'recurrences', ['name' => 'Daily', 'title' => 'Hi', 'all' => true, 'schedule' => ['frequency' => 'daily', 'time' => '09:00']]];
        yield 'recurrences.get' => [fn (Pushee $p) => $p->recurrences->get('01R'), 'GET', $base.'recurrences/01R', null];
        yield 'recurrences.update' => [fn (Pushee $p) => $p->recurrences->update('01R', ['name' => 'Weekly']), 'PATCH', $base.'recurrences/01R', ['name' => 'Weekly']];
        yield 'recurrences.delete' => [fn (Pushee $p) => $p->recurrences->delete('01R'), 'DELETE', $base.'recurrences/01R', null];
        yield 'recurrences.pause' => [fn (Pushee $p) => $p->recurrences->pause('01R'), 'POST', $base.'recurrences/01R/pause', null];
        yield 'recurrences.resume' => [fn (Pushee $p) => $p->recurrences->resume('01R'), 'POST', $base.'recurrences/01R/resume', null];

        yield 'inAppMessages.list' => [fn (Pushee $p) => $p->inAppMessages->list(['status' => 'active']), 'GET', $base.'in-app-messages?status=active', null];
        yield 'inAppMessages.create' => [fn (Pushee $p) => $p->inAppMessages->create(['name' => 'Promo', 'content' => ['layout' => 'modal']]), 'POST', $base.'in-app-messages', ['name' => 'Promo', 'content' => ['layout' => 'modal']]];
        yield 'inAppMessages.get' => [fn (Pushee $p) => $p->inAppMessages->get('01A'), 'GET', $base.'in-app-messages/01A', null];
        yield 'inAppMessages.update' => [fn (Pushee $p) => $p->inAppMessages->update('01A', ['status' => 'paused']), 'PATCH', $base.'in-app-messages/01A', ['status' => 'paused']];
        yield 'inAppMessages.delete' => [fn (Pushee $p) => $p->inAppMessages->delete('01A'), 'DELETE', $base.'in-app-messages/01A', null];

        yield 'inbox.list' => [fn (Pushee $p) => $p->inbox->list(['external_id' => 'user/42', 'unread' => true]), 'GET', $base.'inbox?external_id=user%2F42&unread=1', null];
        yield 'inbox.get' => [fn (Pushee $p) => $p->inbox->get('01B'), 'GET', $base.'inbox/01B', null];
        yield 'inbox.update' => [fn (Pushee $p) => $p->inbox->update('01B', ['read' => true]), 'PATCH', $base.'inbox/01B', ['read' => true]];
        yield 'inbox.delete' => [fn (Pushee $p) => $p->inbox->delete('01B'), 'DELETE', $base.'inbox/01B', null];

        yield 'subscriberOperations.start' => [fn (Pushee $p) => $p->subscriberOperations->start(['type' => 'tag', 'key' => 'plan', 'value' => 'pro', 'selection' => ['mode' => 'ids', 'ids' => ['01D']]]), 'POST', $base.'subscriber-operations', ['type' => 'tag', 'key' => 'plan', 'value' => 'pro', 'selection' => ['mode' => 'ids', 'ids' => ['01D']]]];
        yield 'subscriberOperations.get' => [fn (Pushee $p) => $p->subscriberOperations->get('01O'), 'GET', $base.'subscriber-operations/01O', null];

        yield 'users.merge' => [fn (Pushee $p) => $p->users->merge('user/42', 'user-43'), 'POST', $base.'users/user%2F42/merge', ['into' => 'user-43']];
        yield 'users.consent' => [fn (Pushee $p) => $p->users->consent('user/42', ['channel' => 'email']), 'GET', $base.'users/user%2F42/consent?channel=email', null];

        yield 'whatsapp.create' => [fn (Pushee $p) => $p->whatsapp->create(['external_id' => 'user-42', 'text' => 'Hi']), 'POST', $base.'whatsapp/messages', ['external_id' => 'user-42', 'text' => 'Hi']];
        yield 'whatsapp.get' => [fn (Pushee $p) => $p->whatsapp->get('01W'), 'GET', $base.'whatsapp/messages/01W', null];
        yield 'whatsapp.templates' => [fn (Pushee $p) => $p->whatsapp->templates(['status' => 'APPROVED']), 'GET', $base.'whatsapp/templates?status=APPROVED', null];
        yield 'whatsapp.subscribers.list' => [fn (Pushee $p) => $p->whatsapp->subscribers->list(['phone' => '+4915112345678']), 'GET', $base.'whatsapp/subscribers?phone=%2B4915112345678', null];
        yield 'whatsapp.subscribers.create' => [fn (Pushee $p) => $p->whatsapp->subscribers->create(['phone' => '+4915112345678', 'opt_in' => true]), 'POST', $base.'whatsapp/subscribers', ['phone' => '+4915112345678', 'opt_in' => true]];
        yield 'whatsapp.subscribers.get' => [fn (Pushee $p) => $p->whatsapp->subscribers->get('01P'), 'GET', $base.'whatsapp/subscribers/01P', null];
        yield 'whatsapp.subscribers.delete' => [fn (Pushee $p) => $p->whatsapp->subscribers->delete('01P'), 'DELETE', $base.'whatsapp/subscribers/01P', null];
        yield 'whatsapp.subscribers.optOut' => [fn (Pushee $p) => $p->whatsapp->subscribers->optOut('01P'), 'POST', $base.'whatsapp/subscribers/01P/opt-out', null];

        yield 'attributes.list' => [fn (Pushee $p) => $p->attributes->list(), 'GET', $base.'attributes', null];
        yield 'attributes.create' => [fn (Pushee $p) => $p->attributes->create(['key' => 'age', 'type' => 'number']), 'POST', $base.'attributes', ['key' => 'age', 'type' => 'number']];
        yield 'attributes.get' => [fn (Pushee $p) => $p->attributes->get('01T'), 'GET', $base.'attributes/01T', null];
        yield 'attributes.update' => [fn (Pushee $p) => $p->attributes->update('01T', ['description' => null]), 'PATCH', $base.'attributes/01T', ['description' => null]];
        yield 'attributes.delete' => [fn (Pushee $p) => $p->attributes->delete('01T'), 'DELETE', $base.'attributes/01T', null];
    }

    /**
     * @param  \Closure(Pushee): mixed  $call
     */
    #[DataProvider('calls')]
    public function test_each_call_sends_the_documented_request(\Closure $call, string $method, string $url, mixed $body): void
    {
        $mock = (new MockClient)->push(200, ['data' => [], 'next_cursor' => null]);

        $call($mock->client());

        $request = $mock->last();
        $this->assertSame($method, $request->getMethod());
        $this->assertSame($url, (string) $request->getUri());

        if (is_string($body)) {
            $this->assertSame($body, (string) $request->getBody());
        } else {
            $this->assertSame($body, $mock->lastJson());
        }

        if ($body !== null) {
            $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        }
    }

    public function test_sends_that_take_a_key_get_one(): void
    {
        $mock = new MockClient;
        $client = $mock->client();

        $client->emails->create(['subject' => 'Hi']);
        $client->liveActivities->start('T', []);
        $client->liveActivities->update('a', [], 'my-key');

        $this->assertNotSame('', $mock->requests[0]->getHeaderLine('Idempotency-Key'));
        $this->assertNotSame('', $mock->requests[1]->getHeaderLine('Idempotency-Key'));
        $this->assertSame('my-key', $mock->requests[2]->getHeaderLine('Idempotency-Key'));
    }

    public function test_lists_without_cursor_return_the_items(): void
    {
        $mock = (new MockClient)
            ->push(200, ['data' => [['id' => '01T']]])
            ->push(200, ['data' => [['id' => '01S']]])
            ->push(200, ['data' => [['id' => '01W']]]);
        $client = $mock->client();

        $this->assertSame([['id' => '01T']], $client->templates->list());
        $this->assertSame([['id' => '01S']], $client->segments->list());
        $this->assertSame([['id' => '01W']], $client->webhooks->list());
    }

    public function test_segment_list_with_meta_keeps_truncated(): void
    {
        $client = (new MockClient)->push(200, ['data' => [['id' => '01S']], 'truncated' => true])->client();

        $this->assertSame(['data' => [['id' => '01S']], 'truncated' => true], $client->segments->listWithMeta());
    }

    public function test_pages_walk_every_cursor(): void
    {
        $mock = (new MockClient)
            ->push(200, ['data' => [['id' => '3'], ['id' => '2']], 'next_cursor' => '2'])
            ->push(200, ['data' => [['id' => '1']], 'next_cursor' => null]);

        $page = $mock->client()->notifications->list(['limit' => 2, 'status' => 'sent']);

        $this->assertCount(2, $page);
        $this->assertTrue($page->hasMore());
        $this->assertSame(['3', '2', '1'], array_column(iterator_to_array($page->autoPaging(), false), 'id'));
        $this->assertSame('https://pushee.io/api/v1/notifications?cursor=2&limit=2&status=sent', (string) $mock->last()->getUri());
        $this->assertCount(2, $mock->requests);
    }

    public function test_the_last_page_has_no_next(): void
    {
        $mock = (new MockClient)->push(200, ['data' => [], 'next_cursor' => null]);

        $page = $mock->client()->subscribers->list();

        $this->assertFalse($page->hasMore());
        $this->assertNull($page->next());
    }

    public function test_import_errors_are_csv_text(): void
    {
        $csv = "row,onesignal_id,reason,message\n3,9b2f-0003,missing_token,\"No token.\"\n";
        $mock = (new MockClient)->push(200, $csv, ['Content-Type' => 'text/csv']);

        $this->assertSame($csv, $mock->client()->imports->errors('01I'));
        $this->assertSame('text/csv', $mock->last()->getHeaderLine('Accept'));
        $this->assertSame('https://pushee.io/api/v1/imports/01I/errors', (string) $mock->last()->getUri());
    }

    public function test_the_newer_endpoints_return_the_object_inside_data(): void
    {
        $mock = (new MockClient)
            ->push(201, ['data' => ['id' => '01P', 'phone' => '+4915112345678']])
            ->push(200, ['data' => ['id' => '01M', 'status' => 'queued']])
            ->push(200, ['data' => ['id' => '01N']]);
        $client = $mock->client();

        $this->assertSame(['id' => '01P', 'phone' => '+4915112345678'], $client->sms->subscribers->create(['phone' => '+4915112345678']));
        $this->assertSame(['id' => '01M', 'status' => 'queued'], $client->emails->get('01M'));
        // Older endpoints answer the object itself: nothing is unwrapped there.
        $this->assertSame(['data' => ['id' => '01N']], $client->notifications->get('01N'));
    }

    public function test_media_upload_returns_the_url(): void
    {
        $client = (new MockClient)->push(201, ['url' => 'https://pushee.io/media/01P/01F.png'])->client();

        $this->assertSame('https://pushee.io/media/01P/01F.png', $client->media->upload('iVBORw0KGgo='));
    }

    public function test_a_refused_upload_is_not_retried(): void
    {
        $mock = (new MockClient)->push(422, ['message' => 'The file must be an image.', 'errors' => ['data' => ['The file must be an image.']]]);

        try {
            $mock->client()->media->upload('bm90IGFuIGltYWdl');
            $this->fail('Expected a ValidationException.');
        } catch (\Pushee\Exceptions\ValidationException) {
            $this->assertCount(1, $mock->requests);
        }
    }

    public function test_whatsapp_returns_the_object_inside_data(): void
    {
        $client = (new MockClient)->push(202, ['data' => ['id' => '01W', 'status' => 'queued']])->client();

        $this->assertSame(['id' => '01W', 'status' => 'queued'], $client->whatsapp->create(['to' => '+4915112345678', 'text' => 'Hi']));
    }

    public function test_empty_tags_are_sent_as_an_object(): void
    {
        $mock = new MockClient;

        $mock->client()->subscribers->updateTags('01D', []);

        $this->assertSame('{"tags":{}}', (string) $mock->last()->getBody());
    }
}
