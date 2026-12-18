<?php

namespace App\Services\Logs;

use RuntimeException;

/**
 * A log search that cannot be read. The message is written for the reader.
 */
final class LogSearchSyntaxError extends RuntimeException {}
