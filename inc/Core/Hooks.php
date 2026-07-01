<?php
/**
 * Hook manager.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Core;

/**
 * Thin, typed facade over the WordPress hook system.
 *
 * WordPress actions and filters ARE the plugin's event bus, so rather than
 * shipping a second, parallel event dispatcher (which would duplicate core
 * behaviour and violate DRY — see AI_MEMORY decision log), event dispatch is
 * expressed through this manager: {@see self::dispatch()} fires a namespaced
 * action, {@see self::filter()} applies a namespaced filter.
 *
 * Every registration is recorded so the health/diagnostics subsystem can report
 * exactly what the plugin attached.
 */
final class Hooks {

	/**
	 * Registered hooks, each as [type, hook, priority].
	 *
	 * @var list<array{type: string, hook: string, priority: int}>
	 */
	private array $registered = array();

	/**
	 * Attach an action callback.
	 *
	 * @param string   $hook          Hook name.
	 * @param callable $callback      Listener.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Number of accepted args.
	 */
	public function on( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		add_action( $hook, $callback, $priority, $accepted_args );
		$this->registered[] = array(
			'type'     => 'action',
			'hook'     => $hook,
			'priority' => $priority,
		);
	}

	/**
	 * Attach a filter callback.
	 *
	 * @param string   $hook          Hook name.
	 * @param callable $callback      Filter.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Number of accepted args.
	 */
	public function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		add_filter( $hook, $callback, $priority, $accepted_args );
		$this->registered[] = array(
			'type'     => 'filter',
			'hook'     => $hook,
			'priority' => $priority,
		);
	}

	/**
	 * Fire an action.
	 *
	 * @param non-empty-string $hook Hook name.
	 * @param mixed  ...$args Arguments passed to listeners.
	 */
	public function dispatch( string $hook, mixed ...$args ): void {
		do_action( $hook, ...$args );
	}

	/**
	 * Apply a filter and return the (possibly modified) value.
	 *
	 * @param non-empty-string $hook  Hook name.
	 * @param mixed  $value Value to filter.
	 * @param mixed  ...$args Additional context passed to filters.
	 * @return mixed
	 */
	public function filter( string $hook, mixed $value, mixed ...$args ): mixed {
		return apply_filters( $hook, $value, ...$args );
	}

	/**
	 * Detach an action callback.
	 *
	 * @param string   $hook     Hook name.
	 * @param callable $callback Listener.
	 * @param int      $priority Priority it was added at.
	 */
	public function off( string $hook, callable $callback, int $priority = 10 ): void {
		remove_action( $hook, $callback, $priority );
	}

	/**
	 * All recorded registrations (for diagnostics).
	 *
	 * @return list<array{type: string, hook: string, priority: int}>
	 */
	public function registered(): array {
		return $this->registered;
	}
}
