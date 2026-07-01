<?php
/**
 * Dependency injection container.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

use Closure;
use KMD\DocsPro\Exceptions\ContainerException;
use KMD\DocsPro\Exceptions\NotFoundException;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use Throwable;

/**
 * A small, fast, PSR-11 dependency-injection container.
 *
 * Features:
 *  - `bind()`      transient factory (new instance per resolution),
 *  - `singleton()` shared factory (resolved once, cached),
 *  - `instance()`  register a pre-built object,
 *  - `alias()`     map one identifier onto another,
 *  - constructor autowiring for un-registered concrete classes via Reflection,
 *  - lazy resolution — nothing is built until first {@see self::get()}.
 *
 * Design note (D-002): this is intentionally a lightweight custom container
 * rather than a heavyweight framework container, keeping runtime dependencies
 * to `psr/container` only.
 */
final class Container implements ContainerInterface {

	/**
	 * Registered bindings, keyed by identifier.
	 *
	 * @var array<string, array{concrete: Closure, shared: bool}>
	 */
	private array $bindings = array();

	/**
	 * Resolved shared instances, keyed by identifier.
	 *
	 * @var array<string, mixed>
	 */
	private array $instances = array();

	/**
	 * Identifier aliases (alias => target).
	 *
	 * @var array<string, string>
	 */
	private array $aliases = array();

	/**
	 * Identifiers currently being resolved — used to detect cycles.
	 *
	 * @var array<string, true>
	 */
	private array $building = array();

	/**
	 * Register the container with itself so it can be injected.
	 */
	public function __construct() {
		$this->instances[ self::class ]               = $this;
		$this->instances[ ContainerInterface::class ] = $this;
	}

	/**
	 * Register a shared (single-instance) binding.
	 *
	 * @param string                      $id       Identifier (usually a class or interface name).
	 * @param Closure|string|null         $concrete Factory closure, concrete class name, or null to
	 *                                              auto-resolve `$id` itself.
	 */
	public function singleton( string $id, Closure|string|null $concrete = null ): void {
		$this->bind( $id, $concrete, true );
	}

	/**
	 * Register a binding.
	 *
	 * @param string              $id       Identifier.
	 * @param Closure|string|null $concrete Factory closure, concrete class name, or null.
	 * @param bool                $shared   Whether the resolution is cached (singleton).
	 */
	public function bind( string $id, Closure|string|null $concrete = null, bool $shared = false ): void {
		unset( $this->instances[ $id ], $this->aliases[ $id ] );

		$concrete = $concrete ?? $id;

		if ( ! $concrete instanceof Closure ) {
			$class_name = $concrete;
			$concrete   = fn ( Container $c ): object => $c->build( $class_name );
		}

		$this->bindings[ $id ] = array(
			'concrete' => $concrete,
			'shared'   => $shared,
		);
	}

	/**
	 * Register an already-instantiated object as a shared instance.
	 *
	 * @template T of object
	 * @param string $id     Identifier.
	 * @param T      $object The instance.
	 * @return T
	 */
	public function instance( string $id, object $object ): object {
		unset( $this->aliases[ $id ] );
		$this->instances[ $id ] = $object;

		return $object;
	}

	/**
	 * Alias one identifier to another.
	 *
	 * @param string $alias  The alias.
	 * @param string $target The identifier it points to.
	 */
	public function alias( string $alias, string $target ): void {
		if ( $alias === $target ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
			throw new ContainerException( sprintf( 'Container alias "%s" cannot reference itself.', $alias ) );
		}

		$this->aliases[ $alias ] = $target;
	}

	/**
	 * Resolve an identifier (PSR-11).
	 *
	 * @param string $id Identifier.
	 * @return mixed
	 *
	 * @throws NotFoundException  When the identifier is unknown and un-buildable.
	 * @throws ContainerException When resolution fails.
	 */
	public function get( string $id ): mixed {
		return $this->make( $id );
	}

	/**
	 * Resolve an identifier, optionally overriding constructor parameters.
	 *
	 * @param string               $id         Identifier.
	 * @param array<string, mixed> $parameters Named constructor overrides.
	 * @return mixed
	 *
	 * @throws NotFoundException  When the identifier is unknown and un-buildable.
	 * @throws ContainerException When resolution fails.
	 */
	public function make( string $id, array $parameters = array() ): mixed {
		$id = $this->resolve_alias( $id );

		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}

		if ( isset( $this->bindings[ $id ] ) ) {
			$binding = $this->bindings[ $id ];
			$object  = $this->guarded( $id, fn () => ( $binding['concrete'] )( $this, $parameters ) );

			if ( $binding['shared'] ) {
				$this->instances[ $id ] = $object;
			}

			return $object;
		}

		// No explicit binding — attempt to autowire a concrete class.
		if ( ! class_exists( $id ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
			throw new NotFoundException( sprintf( 'Container has no binding for "%s" and it is not an instantiable class.', $id ) );
		}

		return $this->guarded( $id, fn () => $this->build( $id, $parameters ) );
	}

	/**
	 * Whether an identifier is resolvable (PSR-11).
	 *
	 * @param string $id Identifier.
	 */
	public function has( string $id ): bool {
		$id = $this->resolve_alias( $id );

		return isset( $this->instances[ $id ] )
			|| isset( $this->bindings[ $id ] )
			|| class_exists( $id );
	}

	/**
	 * Instantiate a concrete class, autowiring constructor dependencies.
	 *
	 * `$concrete` is expected to be a valid class name, but — unlike
	 * `make()`, which only reaches here after a `class_exists()` guard —
	 * this method is also reachable directly, so it re-verifies via the
	 * try/catch below rather than asserting `class-string` and losing that
	 * safety net (see AI_MEMORY.md M2.5 stabilization notes).
	 *
	 * @param string                $concrete   Fully-qualified class name.
	 * @param array<string, mixed> $parameters Named constructor overrides.
	 *
	 * @throws ContainerException When the class cannot be built.
	 */
	public function build( string $concrete, array $parameters = array() ): object {
		try {
			// @phpstan-ignore-next-line argument.type (defensive: `$concrete` is not statically provable as class-string at every call site; the catch below handles a non-class string).
			$reflector = new ReflectionClass( $concrete );
		} catch ( Throwable $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
			throw new ContainerException( sprintf( 'Container cannot reflect class "%s": %s', $concrete, $e->getMessage() ), 0, $e );
		}

		if ( ! $reflector->isInstantiable() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
			throw new ContainerException( sprintf( 'Class "%s" is not instantiable.', $concrete ) );
		}

		$constructor = $reflector->getConstructor();

		if ( null === $constructor ) {
			return $reflector->newInstance();
		}

		$arguments = array();

		foreach ( $constructor->getParameters() as $parameter ) {
			$arguments[] = $this->resolve_parameter( $parameter, $parameters, $concrete );
		}

		return $reflector->newInstanceArgs( $arguments );
	}

	/**
	 * Resolve a single constructor parameter.
	 *
	 * @param ReflectionParameter  $parameter Parameter to resolve.
	 * @param array<string, mixed> $overrides Caller-supplied named overrides.
	 * @param string               $context   Class being built (for error messages).
	 *
	 * @throws ContainerException When the parameter cannot be resolved.
	 */
	private function resolve_parameter( ReflectionParameter $parameter, array $overrides, string $context ): mixed {
		$name = $parameter->getName();

		if ( array_key_exists( $name, $overrides ) ) {
			return $overrides[ $name ];
		}

		$type = $parameter->getType();

		if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
			return $this->make( $type->getName() );
		}

		if ( $parameter->isDefaultValueAvailable() ) {
			return $parameter->getDefaultValue();
		}

		if ( $parameter->allowsNull() ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
		throw new ContainerException( sprintf( 'Cannot resolve parameter "$%s" of "%s"; provide an explicit binding or override.', $name, $context ) );
	}

	/**
	 * Run a resolver while guarding against circular dependencies.
	 *
	 * @param string  $id       Identifier being resolved.
	 * @param callable $resolver Resolver returning the built value.
	 *
	 * @throws ContainerException On a dependency cycle.
	 */
	private function guarded( string $id, callable $resolver ): mixed {
		if ( isset( $this->building[ $id ] ) ) {
			$chain = implode( ' -> ', array_keys( $this->building ) ) . ' -> ' . $id;

			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
			throw new ContainerException( sprintf( 'Circular dependency detected while resolving "%s" (chain: %s).', $id, $chain ) );
		}

		$this->building[ $id ] = true;

		try {
			return $resolver();
		} finally {
			unset( $this->building[ $id ] );
		}
	}

	/**
	 * Follow the alias chain to a concrete identifier.
	 *
	 * @param string $id Identifier or alias.
	 */
	private function resolve_alias( string $id ): string {
		$seen = array();

		while ( isset( $this->aliases[ $id ] ) ) {
			if ( isset( $seen[ $id ] ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal developer-facing message; only ever logged (Core\ErrorHandler), never echoed to a browser.
				throw new ContainerException( sprintf( 'Circular alias chain detected for "%s".', $id ) );
			}

			$seen[ $id ] = true;
			$id          = $this->aliases[ $id ];
		}

		return $id;
	}

	/**
	 * Forget a shared instance so the next resolution rebuilds it.
	 *
	 * @param string $id Identifier.
	 */
	public function forget( string $id ): void {
		$id = $this->resolve_alias( $id );
		unset( $this->instances[ $id ] );
	}
}
