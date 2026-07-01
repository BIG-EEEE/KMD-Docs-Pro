<?php
/**
 * Base exception for the plugin.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Exceptions;

use RuntimeException;

/**
 * Root exception type for all KMD Docs Pro errors.
 *
 * Catching this type catches every exception the plugin throws on purpose,
 * which lets the {@see \KMD\DocsPro\Core\ErrorHandler} distinguish plugin
 * faults from unrelated third-party failures.
 */
class PluginException extends RuntimeException {

}
