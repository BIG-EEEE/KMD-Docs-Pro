<?php
/**
 * Breadcrumb (COMPONENT_LIBRARY.md #2) with `BreadcrumbList` structured data.
 *
 * M8: the item list (Home, optional version/category crumbs, hierarchy
 * ancestors, current document) is fully assembled by
 * {@see \KMD\DocsPro\Services\BreadcrumbService::items_for()} — this
 * partial only renders it.
 *
 * @var list<array{label: string, url: string}> $breadcrumb_items Home first, current document last (empty url).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

$kmd_structured = array(
	'@context'        => 'https://schema.org',
	'@type'           => 'BreadcrumbList',
	'itemListElement' => array(),
);

foreach ( $breadcrumb_items as $kmd_index => $kmd_item ) {
	$kmd_entry = array(
		'@type'    => 'ListItem',
		'position' => $kmd_index + 1,
		'name'     => $kmd_item['label'],
	);

	if ( '' !== $kmd_item['url'] ) {
		$kmd_entry['item'] = $kmd_item['url'];
	}

	$kmd_structured['itemListElement'][] = $kmd_entry;
}
?>
<nav class="kmd-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'kmd-docs-pro' ); ?>" data-kmd-component="breadcrumb">
	<ol class="kmd-breadcrumb__list">
		<?php foreach ( $breadcrumb_items as $kmd_index => $kmd_item ) : ?>
			<li class="kmd-breadcrumb__item">
				<?php if ( '' !== $kmd_item['url'] ) : ?>
					<a class="kmd-breadcrumb__link" href="<?php echo esc_url( $kmd_item['url'] ); ?>"><?php echo esc_html( $kmd_item['label'] ); ?></a>
				<?php else : ?>
					<span class="kmd-breadcrumb__current" aria-current="page"><?php echo esc_html( $kmd_item['label'] ); ?></span>
				<?php endif; ?>
				<?php if ( $kmd_index < count( $breadcrumb_items ) - 1 ) : ?>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
					echo Icon::render(
						'chevron-right',
						array(
							'class' => 'kmd-breadcrumb__sep kmd-icon--directional',
							'size'  => 14,
						)
					);
					?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoding is the correct escaping for a JSON-LD script context; </script> is defused below. ?>
<script type="application/ld+json"><?php echo str_replace( '</', '<\/', (string) wp_json_encode( $kmd_structured ) ); ?></script>
