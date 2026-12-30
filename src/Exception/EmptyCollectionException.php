<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when an element is requested from an empty structure.
 */
final class EmptyCollectionException extends \UnderflowException implements IdathaException {}
