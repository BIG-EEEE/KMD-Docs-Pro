<?php
/**
 * Not-found container exception.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Exceptions;

use Psr\Container\NotFoundExceptionInterface;

/**
 * Thrown by {@see \KMD\DocsPro\Core\Container::get()} when no binding exists
 * for the requested identifier and it cannot be auto-wired.
 *
 * Implements the PSR-11 {@see NotFoundExceptionInterface}.
 */
class NotFoundException extends PluginException implements NotFoundExceptionInterface {

}
