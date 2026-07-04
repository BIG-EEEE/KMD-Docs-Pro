<?php
/**
 * Previous/next document pager (COMPONENT_LIBRARY.md #12).
 *
 * @var \KMD\DocsPro\Models\Document|null $prev Previous sibling document.
 * @var \KMD\DocsPro\Models\Document|null $next Next sibling document.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

if ( null === $prev && null === $next ) {
	return;
}
?>
<nav class="kmd-pager" aria-label="<?php esc_attr_e( 'Document navigation', 'kmd-docs-pro' ); ?>" data-kmd-component="pager">
	<?php if ( null !== $prev ) : ?>
		<a class="kmd-pager__link kmd-pager__link--prev" href="<?php echo esc_url( (string) get_permalink( $prev->id() ) ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
			echo Icon::render(
				'arrow-left',
				array(
					'class' => 'kmd-icon--directional',
					'size'  => 20,
				)
			);
			?>
			<span class="kmd-pager__body">
				<span class="kmd-pager__label"><?php esc_html_e( 'Previous', 'kmd-docs-pro' ); ?></span>
				<span class="kmd-pager__title"><?php echo esc_html( $prev->title() ); ?></span>
			</span>
		</a>
	<?php else : ?>
		<span class="kmd-pager__spacer"></span>
	<?php endif; ?>

	<?php if ( null !== $next ) : ?>
		<a class="kmd-pager__link kmd-pager__link--next" href="<?php echo esc_url( (string) get_permalink( $next->id() ) ); ?>">
			<span class="kmd-pager__body">
				<span class="kmd-pager__label"><?php esc_html_e( 'Next', 'kmd-docs-pro' ); ?></span>
				<span class="kmd-pager__title"><?php echo esc_html( $next->title() ); ?></span>
			</span>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
			echo Icon::render(
				'arrow-right',
				array(
					'class' => 'kmd-icon--directional',
					'size'  => 20,
				)
			);
			?>
		</a>
	<?php endif; ?>
</nav>
