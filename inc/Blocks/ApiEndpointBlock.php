<?php
/**
 * API Endpoint block.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

use KMD\DocsPro\Services\RenderingService;
use KMD\DocsPro\Support\Paths;
use KMD\DocsPro\Support\Sanitizer;
use WP_Block;

/**
 * `kmd-docs-pro/api-endpoint` — the block equivalent of `[kmd_api]`
 * (COMPONENT_LIBRARY.md #22). `method`/`path`/`auth` are attributes; the
 * body — headers, parameters, request/response examples, status codes — is
 * InnerBlocks content, composed from other blocks (a {@see CodeGroupBlock}
 * for request/response samples, a core table block for a parameter list,
 * etc.) rather than dedicated structured sub-fields. This is a deliberate
 * "compose from existing blocks" design, not a missing feature: it reuses
 * every block already built instead of duplicating a request/response/
 * parameter editor that would only exist for this one block type — the
 * exact "quality over quantity" tradeoff the M5 brief asked for.
 */
final class ApiEndpointBlock extends AbstractBlock {

	protected const SLUG = 'api-endpoint';

	/**
	 * @var list<string>
	 */
	private const METHODS = array( 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' );

	private RenderingService $renderer;

	private Sanitizer $sanitizer;

	public function __construct( Paths $paths, RenderingService $renderer, Sanitizer $sanitizer ) {
		parent::__construct( $paths );

		$this->renderer  = $renderer;
		$this->sanitizer = $sanitizer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		$method = strtoupper( (string) ( $attributes['method'] ?? 'GET' ) );

		return $this->renderer->render_component(
			'api-endpoint',
			array(
				'method'  => in_array( $method, self::METHODS, true ) ? $method : 'GET',
				'path'    => $this->sanitizer->text( $attributes['path'] ?? '' ),
				'auth'    => $this->sanitizer->text( $attributes['auth'] ?? '' ),
				'content' => $content,
			)
		);
	}
}
