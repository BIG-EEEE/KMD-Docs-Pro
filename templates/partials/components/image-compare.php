<?php
/**
 * Image Comparison / Before-After slider, e.g.
 * `[kmd_compare before_id="1" after_id="2" before_label="Before" after_label="After"]`.
 *
 * A distinct two-image component (not a gallery layout) — drag-handle
 * interaction over exactly two images. `assets/ts/frontend/compare.ts`
 * wires the drag handle; without JS the two images stack, both fully
 * visible, as a progressive-enhancement fallback.
 *
 * @var string $before_src   "Before" image URL.
 * @var string $after_src    "After" image URL.
 * @var string $before_label "Before" label.
 * @var string $after_label  "After" label.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
?>
<div class="kmd-compare" data-kmd-component="image-compare" role="group" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: "before" label, 2: "after" label. */ __( '%1$s / %2$s image comparison', 'kmd-docs-pro' ), $before_label, $after_label ) ); ?>">
	<div class="kmd-compare__frame">
		<img class="kmd-compare__image kmd-compare__image--after" src="<?php echo esc_url( $after_src ); ?>" alt="<?php echo esc_attr( $after_label ); ?>" loading="lazy" decoding="async" />
		<div class="kmd-compare__before-clip">
			<img class="kmd-compare__image kmd-compare__image--before" src="<?php echo esc_url( $before_src ); ?>" alt="<?php echo esc_attr( $before_label ); ?>" loading="lazy" decoding="async" />
		</div>
		<button
			type="button"
			class="kmd-compare__handle"
			aria-label="<?php esc_attr_e( 'Drag to compare images', 'kmd-docs-pro' ); ?>"
			role="slider"
			aria-valuemin="0"
			aria-valuemax="100"
			aria-valuenow="50"
		>
			<?php echo Icon::render( 'split', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		</button>
	</div>
	<div class="kmd-compare__labels">
		<span class="kmd-compare__label"><?php echo esc_html( $before_label ); ?></span>
		<span class="kmd-compare__label"><?php echo esc_html( $after_label ); ?></span>
	</div>
</div>
