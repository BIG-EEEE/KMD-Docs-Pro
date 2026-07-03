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

if ( null === $prev && null === $next ) {
	return;
}
?>
<nav class="kmd-pager" aria-label="<?php esc_attr_e( 'Document navigation', 'kmd-docs-pro' ); ?>" data-kmd-component="pager">
	<?php if ( null !== $prev ) : ?>
		<a class="kmd-pager__link kmd-pager__link--prev" href="<?php echo esc_url( (string) get_permalink( $prev->id() ) ); ?>">
			<svg class="kmd-icon--directional" width="16" height="16" aria-hidden="true"><use href="#kmd-icon-arrow-left"></use></svg>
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
			<svg class="kmd-icon--directional" width="16" height="16" aria-hidden="true"><use href="#kmd-icon-arrow-right"></use></svg>
		</a>
	<?php endif; ?>
</nav>
