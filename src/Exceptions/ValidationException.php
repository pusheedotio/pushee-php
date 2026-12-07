<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * The request was refused (422); `errors` maps each field (`title`, `targeting`, `schedule.at`, ...) to its messages.
 */
class ValidationException extends ApiException {}
