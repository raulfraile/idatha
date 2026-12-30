<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when there is not any element in a position.
 */
final class IndexNotFoundException extends \OutOfRangeException implements IdathaException {}
