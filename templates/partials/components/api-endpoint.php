<?php
/**
 * API method block: HTTP method + path badge row, e.g.
 * `[kmd_api method="POST" path="/api/v1/events" auth="Public API"]...[/kmd_api]`.
 *
 * @var string $method  GET|POST|PUT|PATCH|DELETE.
 * @var string $path    Endpoint path.
 * @var string $auth    Optional auth label.
 * @var string $content Sanitized-at-write-time HTML body.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<div class="kmd-api" data-kmd-component="api-endpoint">
	<div class="kmd-api__row">
		<span class="kmd-api__method kmd-api__method--<?php echo esc_attr( strtolower( $method ) ); ?>"><?php echo esc_html( $method ); ?></span>
		<code class="kmd-api__path"><?php echo esc_html( $path ); ?></code>
		<?php if ( '' !== $auth ) : ?>
			<span class="kmd-api__auth">
				<svg width="14" height="14" aria-hidden="true"><use href="#kmd-icon-note"></use></svg>
				<?php echo esc_html( $auth ); ?>
			</span>
		<?php endif; ?>
	</div>
	<?php if ( '' !== $content ) : ?>
		<div class="kmd-api__content">
			<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode path: wp_kses_post-sanitized at write time; display-time expansion of already-safe HTML. Block path: already-rendered inner-block HTML from WordPress core's own block-rendering pipeline. ?>
			<?php echo $content; ?>
		</div>
	<?php endif; ?>
</div>
