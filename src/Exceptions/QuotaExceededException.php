<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * A plan limit is used up (402): `code` is `push_limit_reached`, `sms_limit_reached`, `email_limit_reached` or `subscriber_limit_reached`.
 */
class QuotaExceededException extends ApiException {}
