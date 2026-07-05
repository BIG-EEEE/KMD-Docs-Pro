<?php
/**
 * A call-to-action link styled as a button (Phase 5 — fills the "Button"
 * content-component gap tracked in PROJECT_STATE.md).
 *
 * @var string $url     Link target.
 * @var string $label   Button label.
 * @var string $variant primary|secondary|ghost.
 * @var string $size    sm|md.
 * @var string $icon    Optional icon name ({@see \KMD\DocsPro\Support\Icon::has()}).
 * @var bool   $target  Whether to open in a new tab.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;

if ( '' === $url || '' === $label ) {
	return;
}

$kmd_variant = in_array( $variant, array( 'primary', 'secondary', 'ghost' ), true ) ? $variant : 'primary';
$kmd_size    = in_array( $size, array( 'sm', 'md' ), true ) ? $size : 'md';
?>
<a
	class="kmd-button kmd-button--<?php echo esc_attr( $kmd_variant ); ?> kmd-button--<?php echo esc_attr( $kmd_size ); ?>"
	href="<?php echo esc_url( $url ); ?>"
	data-kmd-component="button"
	<?php echo $target ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
>
	<?php if ( '' !== $icon && Icon::has( $icon ) ) : ?>
		<?php echo Icon::render( $icon, array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
	<?php endif; ?>
	<span><?php echo esc_html( $label ); ?></span>
</a>
