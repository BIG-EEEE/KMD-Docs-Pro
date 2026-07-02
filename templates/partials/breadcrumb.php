<?php
/**
 * Breadcrumb (COMPONENT_LIBRARY.md #2) with `BreadcrumbList` structured data.
 *
 * @var list<\KMD\DocsPro\Models\Document> $breadcrumb Ancestor chain, root first.
 * @var \KMD\DocsPro\Models\Document       $document   Current document.
 * @var string                              $home_url   Documentation home URL.
 * @var string                              $home_label Documentation home label.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

$kmd_items = array();

$kmd_items[] = array(
	'label' => $home_label,
	'url'   => $home_url,
);

foreach ( $breadcrumb as $kmd_ancestor ) {
	$kmd_link    = get_permalink( $kmd_ancestor->id() );
	$kmd_items[] = array(
		'label' => $kmd_ancestor->title(),
		'url'   => is_string( $kmd_link ) ? $kmd_link : '',
	);
}

$kmd_items[] = array(
	'label' => $document->title(),
	'url'   => '',
);

$kmd_structured = array(
	'@context'        => 'https://schema.org',
	'@type'           => 'BreadcrumbList',
	'itemListElement' => array(),
);

foreach ( $kmd_items as $kmd_index => $kmd_item ) {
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
		<?php foreach ( $kmd_items as $kmd_index => $kmd_item ) : ?>
			<li class="kmd-breadcrumb__item">
				<?php if ( '' !== $kmd_item['url'] ) : ?>
					<a class="kmd-breadcrumb__link" href="<?php echo esc_url( $kmd_item['url'] ); ?>"><?php echo esc_html( $kmd_item['label'] ); ?></a>
				<?php else : ?>
					<span class="kmd-breadcrumb__current" aria-current="page"><?php echo esc_html( $kmd_item['label'] ); ?></span>
				<?php endif; ?>
				<?php if ( $kmd_index < count( $kmd_items ) - 1 ) : ?>
					<svg class="kmd-breadcrumb__sep" width="14" height="14" aria-hidden="true"><use href="#kmd-icon-chevron-right"></use></svg>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoding is the correct escaping for a JSON-LD script context; </script> is defused below. ?>
<script type="application/ld+json"><?php echo str_replace( '</', '<\/', (string) wp_json_encode( $kmd_structured ) ); ?></script>
