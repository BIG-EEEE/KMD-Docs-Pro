<?php
/**
 * Requirements exception.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Exceptions;

/**
 * Raised when the runtime environment does not satisfy the plugin's minimum
 * requirements. The bootstrap converts this into an admin notice and aborts
 * loading rather than allowing a fatal error.
 */
class RequirementsException extends PluginException {

}
