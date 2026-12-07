<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * Pushee failed (5xx). Retried automatically when that was safe.
 */
class ServerException extends ApiException {}
