<?php
/**
 * Related articles (ROADMAP.md M8 "Related Content Engine") — ranked by
 * shared categories, tags, and indexed headings/keywords
 * ({@see \KMD\DocsPro\Services\RelatedContentService::related()}). Reuses
 * the existing Card Grid/Card visual language (COMPONENT_LIBRARY.md #17)
 * rather than introducing a new card component.
 *
 * @var list<\KMD\DocsPro\Models\Document> $documents Ranked related documents.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
use KMD\DocsPro\Support\IconHelper;

if ( array() === $documents ) {
	return;
}
?>
<section class="kmd-related" data-kmd-component="related-articles" aria-labelledby="kmd-related-heading">
	<h2 id="kmd-related-heading" class="kmd-related__title"><?php esc_html_e( 'Related Articles', 'kmd-docs-pro' ); ?></h2>
	<div class="kmd-cardgrid kmd-cardgrid--cols-3">
		<?php foreach ( $documents as $kmd_related_doc ) : ?>
			<?php $kmd_related_link = get_permalink( $kmd_related_doc->id() ); ?>
			<a class="kmd-card" href="<?php echo esc_url( is_string( $kmd_related_link ) ? $kmd_related_link : '' ); ?>">
				<?php if ( '' !== $kmd_related_doc->icon() ) : ?>
					<span class="kmd-card__icon">
						<?php echo IconHelper::render( $kmd_related_doc->icon() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- IconHelper::render() builds its own escaped SVG markup. ?>
					</span>
				<?php endif; ?>
				<h3 class="kmd-card__title"><?php echo esc_html( $kmd_related_doc->title() ); ?></h3>
				<?php if ( '' !== $kmd_related_doc->excerpt() ) : ?>
					<p class="kmd-card__content"><?php echo esc_html( wp_trim_words( $kmd_related_doc->excerpt(), 16 ) ); ?></p>
				<?php endif; ?>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
				echo Icon::render(
					'arrow-right',
					array(
						'class' => 'kmd-card__arrow',
						'size'  => 16,
					)
				);
				?>
			</a>
		<?php endforeach; ?>
	</div>
</section>
