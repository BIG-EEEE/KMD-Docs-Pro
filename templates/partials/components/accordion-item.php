<?php
/**
 * A single expandable section, built on native `<details>/<summary>`.
 *
 * @var string $title   Section title.
 * @var bool   $open    Whether it starts expanded.
 * @var string $content Sanitized-at-write-time HTML body.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
?>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Both ternary branches are static strings; $open is a bool. ?>
<details class="kmd-accordion__item"<?php echo $open ? ' open' : ''; ?>>
	<summary class="kmd-accordion__trigger">
		<span class="kmd-accordion__title"><?php echo esc_html( $title ); ?></span>
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static.
		echo Icon::render(
			'chevron-down',
			array(
				'class' => 'kmd-accordion__chevron',
				'size'  => 18,
			)
		);
		?>
	</summary>
	<div class="kmd-accordion__content">
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode path: wp_kses_post-sanitized at write time; display-time expansion of already-safe HTML. Block path: already-rendered inner-block HTML from WordPress core's own block-rendering pipeline. ?>
		<?php echo $content; ?>
	</div>
</details>
