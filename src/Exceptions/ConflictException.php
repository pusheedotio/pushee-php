<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * The resource is not in a state that allows this (409); see `code`.
 */
class ConflictException extends ApiException {}
