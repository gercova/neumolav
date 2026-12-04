<?php

namespace App\Exceptions\Radiology;

use RuntimeException;

/**
 * The image cannot be analyzed (not a chest X-ray, unsupported format, too large...).
 * Retrying will not change the outcome, so the radiograph is marked as "omitido".
 */
class RadiographNotEligibleException extends RuntimeException {}
