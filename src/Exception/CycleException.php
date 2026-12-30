<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when an element would depend on itself, directly or through others.
 */
final class CycleException extends \LogicException implements IdathaException {}
