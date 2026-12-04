<?php

namespace App\Exceptions\Radiology;

use RuntimeException;

/**
 * Transient failure talking to the AI service (down, timeout, 5xx, invalid payload).
 * The queued job is retried according to its backoff.
 */
class RadiologyServiceException extends RuntimeException {}
