<?php
/**
 * Container exception.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Exceptions;

use Psr\Container\ContainerExceptionInterface;

/**
 * Thrown when the container cannot build or resolve a binding
 * (for example an un-instantiable class or an unresolvable dependency).
 *
 * Implements the PSR-11 {@see ContainerExceptionInterface} so the container
 * remains interoperable with any PSR-11 consumer.
 */
class ContainerException extends PluginException implements ContainerExceptionInterface {

}
