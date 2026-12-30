<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when a key does not exist.
 */
final class KeyNotFoundException extends \OutOfBoundsException implements IdathaException {}
