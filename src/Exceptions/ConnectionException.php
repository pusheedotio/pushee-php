<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * The request did not get an answer: DNS, TLS, connection refused, timeout. The SDK already
 * retried it when that was safe (see the README, "Retries").
 */
class ConnectionException extends \RuntimeException implements PusheeException {}
