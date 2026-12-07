<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * A webhook request whose `Pushee-Signature` is missing, stale or does not match, or whose body is not JSON.
 */
class WebhookSignatureException extends \RuntimeException implements PusheeException {}
