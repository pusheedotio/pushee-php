<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * The REST key is missing, unknown, revoked or of the wrong type (401).
 */
class AuthenticationException extends ApiException {}
