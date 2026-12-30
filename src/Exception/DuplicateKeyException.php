<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when a key is added twice to a structure that does not accept it.
 */
final class DuplicateKeyException extends \LogicException implements IdathaException {}
