<?php
/**
 * A data table with an optional caption, sticky header, and zebra striping
 * (Phase 5 — fills the "Responsive Table" content-component gap tracked in
 * PROJECT_STATE.md). Reuses every existing `.kmd-prose table`/`.kmd-table-wrap`
 * rule verbatim (see `_prose.scss`) — this partial only adds the opt-in
 * `--sticky`/`--flat` modifiers and the caption/header row.
 *
 * @var list<string> $headers       Optional column header labels.
 * @var string       $caption       Optional caption text.
 * @var bool         $striped       Whether alternating rows are tinted (default true).
 * @var bool         $sticky_header Whether the header row sticks while scrolling (default true).
 * @var string       $content       Pre-rendered `kmd_table_row` fragments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

$kmd_classes = array( 'kmd-table' );

if ( $sticky_header ) {
	$kmd_classes[] = 'kmd-table--sticky';
}

if ( ! $striped ) {
	$kmd_classes[] = 'kmd-table--flat';
}
?>
<figure class="<?php echo esc_attr( implode( ' ', $kmd_classes ) ); ?>" data-kmd-component="table">
	<div class="kmd-table-wrap">
		<table>
			<?php if ( array() !== $headers ) : ?>
				<thead>
					<tr>
						<?php foreach ( $headers as $kmd_header ) : ?>
							<th scope="col"><?php echo esc_html( $kmd_header ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
			<?php endif; ?>
			<tbody>
				<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered by ShortcodeService::render_table_row() or WordPress core's own InnerBlocks rendering (block path) — both trusted internal renderers. ?>
				<?php echo $content; ?>
			</tbody>
		</table>
	</div>
	<?php if ( '' !== $caption ) : ?>
		<figcaption class="kmd-table__caption"><?php echo esc_html( $caption ); ?></figcaption>
	<?php endif; ?>
</figure>
