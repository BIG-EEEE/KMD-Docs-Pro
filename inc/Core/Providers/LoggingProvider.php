<?php
/**
 * Logging provider.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core\Providers;

use KMD\DocsPro\Core\Container;
use KMD\DocsPro\Core\Environment;
use KMD\DocsPro\Core\ErrorHandler;
use KMD\DocsPro\Core\Logger;
use KMD\DocsPro\Interfaces\LoggerInterface;
use KMD\DocsPro\Support\Paths;

/**
 * Wires the logging and error-handling infrastructure.
 *
 * Registered first so every other provider can depend on {@see LoggerInterface}
 * during their boot phase. The log threshold follows the environment: verbose
 * in development, quiet (info and above) in production.
 */
final class LoggingProvider extends AbstractServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->singleton(
			LoggerInterface::class,
			static function ( Container $c ): Logger {
				$environment = $c->get( Environment::class );
				$paths       = $c->get( Paths::class );

				$level = $environment->is_debug() ? LoggerInterface::DEBUG : LoggerInterface::INFO;

				return new Logger( $paths->logs(), $level, true );
			}
		);

		$container->singleton(
			ErrorHandler::class,
			static fn ( Container $c ): ErrorHandler => new ErrorHandler(
				$c->get( LoggerInterface::class ),
				$c->get( Environment::class ),
				KMD_DOCS_PRO_DIR
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$container->get( ErrorHandler::class )->register();
	}
}
