<?php

declare(strict_types=1);

namespace Pushee;

use Http\Discovery\Psr17FactoryDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Pushee\Http\DefaultClient;
use Pushee\Http\Transport;
use Pushee\Resources\Attributes;
use Pushee\Resources\EmailContacts;
use Pushee\Resources\Emails;
use Pushee\Resources\Events;
use Pushee\Resources\Imports;
use Pushee\Resources\InAppMessages;
use Pushee\Resources\Inbox;
use Pushee\Resources\Journeys;
use Pushee\Resources\LiveActivities;
use Pushee\Resources\Media;
use Pushee\Resources\Notifications;
use Pushee\Resources\Recurrences;
use Pushee\Resources\Segments;
use Pushee\Resources\Sms;
use Pushee\Resources\SubscriberOperations;
use Pushee\Resources\Subscribers;
use Pushee\Resources\Templates;
use Pushee\Resources\Users;
use Pushee\Resources\Webhooks;
use Pushee\Resources\WhatsApp;

/**
 * The Pushee REST API client.
 *
 * ```php
 * $pushee = new Pushee\Pushee('sk_...');
 * $pushee->notifications->create(['title' => 'Hello', 'external_ids' => ['user-42']]);
 * ```
 *
 * The REST key is a server secret: never ship it in an app or a web page.
 */
final class Pushee
{
    public const VERSION = '1.2.0';

    private const API_URL = 'https://pushee.io/api/v1';

    public readonly Notifications $notifications;

    public readonly Templates $templates;

    public readonly Segments $segments;

    public readonly Subscribers $subscribers;

    public readonly Users $users;

    public readonly Events $events;

    public readonly Webhooks $webhooks;

    public readonly Imports $imports;

    public readonly Sms $sms;

    public readonly Emails $emails;

    public readonly EmailContacts $emailContacts;

    public readonly Journeys $journeys;

    public readonly LiveActivities $liveActivities;

    public readonly Media $media;

    public readonly Recurrences $recurrences;

    public readonly InAppMessages $inAppMessages;

    public readonly Inbox $inbox;

    public readonly SubscriberOperations $subscriberOperations;

    public readonly WhatsApp $whatsapp;

    public readonly Attributes $attributes;

    private readonly Transport $transport;

    /**
     * @param  string|null  $apiKey  the project's REST key (`sk_...`); `PUSHEE_API_KEY` when null
     * @param  float  $timeout  seconds, for the default HTTP client (configure your own client's timeout yourself)
     * @param  int  $maxRetries  retries after the first attempt (see the README, "Retries")
     * @param  float  $maxRetryDelay  a `Retry-After` longer than this (seconds) is not waited for
     * @param  null|callable(float): void  $sleep  replaces `usleep` between retries (tests)
     */
    public function __construct(
        ?string $apiKey = null,
        float $timeout = 30.0,
        int $maxRetries = 2,
        float $maxRetryDelay = 60.0,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        ?callable $sleep = null,
        ?string $userAgent = null,
    ) {
        $apiKey ??= self::env('PUSHEE_API_KEY');

        if ($apiKey === null || trim($apiKey) === '') {
            throw new \InvalidArgumentException('A Pushee REST key is required: pass $apiKey or set PUSHEE_API_KEY.');
        }

        $this->transport = new Transport(
            apiKey: trim($apiKey),
            baseUrl: self::API_URL,
            client: $httpClient ?? DefaultClient::create($timeout),
            requestFactory: $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory(),
            streamFactory: $streamFactory ?? Psr17FactoryDiscovery::findStreamFactory(),
            maxRetries: max(0, $maxRetries),
            maxRetryDelay: $maxRetryDelay,
            sleep: $sleep,
            userAgent: $userAgent ?? 'pushee-php/'.self::VERSION,
        );

        $this->notifications = new Notifications($this->transport);
        $this->templates = new Templates($this->transport);
        $this->segments = new Segments($this->transport);
        $this->subscribers = new Subscribers($this->transport);
        $this->users = new Users($this->transport);
        $this->events = new Events($this->transport);
        $this->webhooks = new Webhooks($this->transport);
        $this->imports = new Imports($this->transport);
        $this->sms = new Sms($this->transport);
        $this->emails = new Emails($this->transport);
        $this->emailContacts = new EmailContacts($this->transport);
        $this->journeys = new Journeys($this->transport);
        $this->liveActivities = new LiveActivities($this->transport);
        $this->media = new Media($this->transport);
        $this->recurrences = new Recurrences($this->transport);
        $this->inAppMessages = new InAppMessages($this->transport);
        $this->inbox = new Inbox($this->transport);
        $this->subscriberOperations = new SubscriberOperations($this->transport);
        $this->whatsapp = new WhatsApp($this->transport);
        $this->attributes = new Attributes($this->transport);
    }

    /**
     * Checks the key; answers `['project' => '<project id>']`.
     *
     * @return array<string, mixed>
     */
    public function ping(): array
    {
        return $this->transport->json('GET', 'ping') ?? [];
    }

    /**
     * Hides the key from var_dump and print_r.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['apiKey' => '***'];
    }

    private static function env(string $name): ?string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
