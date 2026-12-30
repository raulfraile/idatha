<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when a map cannot be converted to an array, as PHP arrays only accept some keys.
 */
final class KeyConversionException extends \LogicException implements IdathaException {}
