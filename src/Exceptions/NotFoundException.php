<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * Unknown id, malformed id or an id of another project: they all look the same (404).
 */
class NotFoundException extends ApiException {}
