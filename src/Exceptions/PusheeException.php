<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * Marker for every exception this SDK throws, so `catch (PusheeException $e)` catches them all.
 */
interface PusheeException extends \Throwable {}
