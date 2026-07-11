<?php
/**
 * Right sidebar (Right Sidebar requirements): sticky on-page TOC with
 * scroll-spy (COMPONENT_LIBRARY.md #4), reading time, last-updated,
 * version/difficulty badges, and the "Was this helpful?" feedback widget
 * (COMPONENT_LIBRARY.md #15 — REST wiring for the vote itself is a later
 * milestone; the UI here is real and complete).
 *
 * @var list<array{level: int, id: string, text: string}> $toc                  On-page outline.
 * @var \KMD\DocsPro\Models\Document                        $document             Current document.
 * @var string                                              $toc_behavior         `scrollspy` or `static` (Navigation setting).
 * @var bool                                                $show_feedback_widget Whether to render the "Was this helpful?" widget.
 * @var bool                                                $show_reading_time    Whether to render the estimated reading time.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

$kmd_difficulty_label = array(
	'beginner'     => __( 'Beginner', 'kmd-docs-pro' ),
	'intermediate' => __( 'Intermediate', 'kmd-docs-pro' ),
	'advanced'     => __( 'Advanced', 'kmd-docs-pro' ),
);
?>
<aside class="kmd-toc-rail" data-kmd-component="toc-rail">
	<?php if ( array() !== $toc ) : ?>
		<?php // Native <details> gives the mobile "Collapsible TOC" requirement full keyboard/screen-reader support with zero JS; CSS resets it back to a plain, always-open block on desktop (see _layout.scss). ?>
		<details class="kmd-toc-collapse" open>
			<summary class="kmd-toc-collapse__summary">
				<span><?php esc_html_e( 'On this page', 'kmd-docs-pro' ); ?></span>
				<?php echo Icon::render( 'chevron-down', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
			</summary>
			<nav class="kmd-toc" aria-label="<?php esc_attr_e( 'On this page', 'kmd-docs-pro' ); ?>" data-kmd-component="toc" data-kmd-toc-behavior="<?php echo esc_attr( $toc_behavior ); ?>">
				<ul class="kmd-toc__list">
					<?php foreach ( $toc as $kmd_item ) : ?>
						<li class="kmd-toc__item kmd-toc__item--level-<?php echo esc_attr( (string) $kmd_item['level'] ); ?>">
							<a class="kmd-toc__link" href="#<?php echo esc_attr( $kmd_item['id'] ); ?>" data-kmd-toc-target="<?php echo esc_attr( $kmd_item['id'] ); ?>">
								<?php echo esc_html( $kmd_item['text'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		</details>
	<?php endif; ?>

	<div class="kmd-doc-meta" data-kmd-component="doc-meta">
		<?php if ( $show_reading_time && $document->reading_time() > 0 ) : ?>
			<p class="kmd-doc-meta__row">
				<?php echo Icon::render( 'clock', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				<?php
				printf(
					/* translators: %d: number of minutes. */
					esc_html( _n( '%d min read', '%d min read', $document->reading_time(), 'kmd-docs-pro' ) ),
					(int) $document->reading_time()
				);
				?>
			</p>
		<?php endif; ?>
		<?php $kmd_modified_ts = strtotime( $document->date_modified() ); ?>
		<?php if ( false !== $kmd_modified_ts ) : ?>
			<p class="kmd-doc-meta__row">
				<?php echo Icon::render( 'file-text', array( 'size' => 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				<?php
				printf(
					/* translators: %s: human-readable time difference, e.g. "3 days". */
					esc_html__( 'Updated %s ago', 'kmd-docs-pro' ),
					esc_html( human_time_diff( $kmd_modified_ts ) )
				);
				?>
			</p>
		<?php endif; ?>
		<?php if ( array() !== array_filter( array( $document->version_group(), $document->difficulty() ) ) ) : ?>
			<p class="kmd-doc-meta__badges">
				<?php if ( '' !== $document->version_group() ) : ?>
					<span class="kmd-badge kmd-badge--default"><?php echo esc_html( 'v' . $document->version_group() ); ?></span>
				<?php endif; ?>
				<?php if ( isset( $kmd_difficulty_label[ $document->difficulty() ] ) ) : ?>
					<span class="kmd-badge kmd-badge--<?php echo esc_attr( $document->difficulty() ); ?>"><?php echo esc_html( $kmd_difficulty_label[ $document->difficulty() ] ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</div>

	<?php if ( $show_feedback_widget ) : ?>
		<div class="kmd-feedback" data-kmd-component="feedback" data-kmd-doc-id="<?php echo esc_attr( (string) $document->id() ); ?>">
			<p class="kmd-feedback__question"><?php esc_html_e( 'Was this helpful?', 'kmd-docs-pro' ); ?></p>
			<div class="kmd-feedback__choices" role="group" aria-label="<?php esc_attr_e( 'Was this helpful?', 'kmd-docs-pro' ); ?>">
				<button type="button" class="kmd-feedback__choice" data-kmd-feedback="yes" aria-label="<?php esc_attr_e( 'Yes', 'kmd-docs-pro' ); ?>">
					<?php echo Icon::render( 'smile', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				</button>
				<button type="button" class="kmd-feedback__choice" data-kmd-feedback="neutral" aria-label="<?php esc_attr_e( 'Somewhat', 'kmd-docs-pro' ); ?>">
					<?php echo Icon::render( 'meh', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				</button>
				<button type="button" class="kmd-feedback__choice" data-kmd-feedback="no" aria-label="<?php esc_attr_e( 'No', 'kmd-docs-pro' ); ?>">
					<?php echo Icon::render( 'frown', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
				</button>
			</div>
			<p class="kmd-feedback__thanks" hidden><?php esc_html_e( 'Thanks for the feedback!', 'kmd-docs-pro' ); ?></p>
		</div>
	<?php endif; ?>
</aside>
