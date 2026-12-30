<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when a value already has another key in a map that does not accept it.
 */
final class DuplicateValueException extends \LogicException implements IdathaException {}
