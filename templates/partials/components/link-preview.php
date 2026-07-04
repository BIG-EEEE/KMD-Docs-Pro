<?php
/**
 * Link preview card — author-supplied metadata, never a live fetch (see
 * ShortcodeService::render_link_preview() for why).
 *
 * @var string $url         Target URL.
 * @var string $title       Preview title.
 * @var string $description Optional description.
 * @var string $site        Site/host label.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
?>
<a class="kmd-link-preview" href="<?php echo esc_url( $url ); ?>" data-kmd-component="link-preview" target="_blank" rel="noopener noreferrer">
	<span class="kmd-link-preview__body">
		<?php if ( '' !== $title ) : ?>
			<span class="kmd-link-preview__title"><?php echo esc_html( $title ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $description ) : ?>
			<span class="kmd-link-preview__description"><?php echo esc_html( $description ); ?></span>
		<?php endif; ?>
		<span class="kmd-link-preview__site">
			<?php echo Icon::render( 'external-link', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			<?php echo esc_html( $site ); ?>
		</span>
	</span>
</a>
