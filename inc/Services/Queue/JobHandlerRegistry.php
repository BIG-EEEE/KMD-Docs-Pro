<?php
/**
 * Job handler registry.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services\Queue;

/**
 * Maps a job `type` string to the callable that actually performs the work
 * (ROADMAP.md M9 "Background Processing Engine") — mirrors the
 * `Blocks\BlockRegistry`/`Blocks\PatternRegistry` split of "what's
 * registered" from "when it runs" ({@see \KMD\DocsPro\Core\Providers\QueueProvider}
 * owns the latter).
 *
 * A handler is `callable(array<string, mixed> $payload): array{done: bool,
 * progress?: int, result?: array<string, mixed>, next_payload?: array<string,
 * mixed>}`. `done: false` plus a `next_payload` tells
 * {@see BackgroundProcessor} to enqueue one more job of the same type with
 * that payload — the batching mechanism a long-running operation (a full
 * search reindex across 10,000+ documents) uses to make progress across many
 * short cron ticks instead of one long request.
 */
final class JobHandlerRegistry {

	/**
	 * @var array<string, callable(array<string, mixed>): array<string, mixed>>
	 */
	private array $handlers = array();

	/**
	 * @param callable(array<string, mixed>): array<string, mixed> $handler Handler callable.
	 */
	public function register( string $type, callable $handler ): void {
		$this->handlers[ $type ] = $handler;
	}

	public function has( string $type ): bool {
		return isset( $this->handlers[ $type ] );
	}

	/**
	 * Run the handler registered for a job type.
	 *
	 * @param array<string, mixed> $payload Job payload.
	 * @return array<string, mixed>
	 * @throws \RuntimeException When no handler is registered for `$type`.
	 */
	public function run( string $type, array $payload ): array {
		if ( ! isset( $this->handlers[ $type ] ) ) {
			throw new \RuntimeException( sprintf( 'No job handler registered for type "%s".', $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal, developer-facing message only ever logged, never echoed to a browser.
		}

		return ( $this->handlers[ $type ] )( $payload );
	}
}
