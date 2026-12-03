<?php

namespace App\Services\Import;

use InvalidArgumentException;

/**
 * A target table or column name that is malformed, protected or reserved.
 */
class InvalidIdentifierException extends InvalidArgumentException {}
