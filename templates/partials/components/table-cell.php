<?php
/**
 * A single table cell (Phase 5).
 *
 * @var string $align   left|center|right.
 * @var string $content Rich enclosed content (do_shortcode()'d, so a cell can
 *                       itself contain a badge/kbd/link).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

$kmd_align = in_array( $align, array( 'left', 'center', 'right' ), true ) ? $align : 'left';
?>
<td<?php echo 'left' !== $kmd_align ? ' data-kmd-align="' . esc_attr( $kmd_align ) . '"' : ''; ?>>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode path: wp_kses_post-sanitized at write time; display-time expansion of already-safe HTML. Block path: already-rendered inner-block HTML from WordPress core's own block-rendering pipeline. ?>
	<?php echo $content; ?>
</td>
