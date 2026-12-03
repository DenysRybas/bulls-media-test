<?php

namespace App\Services\Import;

use InvalidArgumentException;

/**
 * A cell value that cannot be converted to its column's data type. The row is skipped and logged.
 */
class CastException extends InvalidArgumentException {}
