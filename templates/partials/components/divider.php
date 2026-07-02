<?php
/**
 * Visual section divider (M5) — a styled `<hr>`, nothing more.
 *
 * @var string $style   solid|dashed|dotted.
 * @var string $spacing sm|md|lg.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

$kmd_style   = in_array( $style, array( 'solid', 'dashed', 'dotted' ), true ) ? $style : 'solid';
$kmd_spacing = in_array( $spacing, array( 'sm', 'md', 'lg' ), true ) ? $spacing : 'md';
?>
<hr class="kmd-divider kmd-divider--<?php echo esc_attr( $kmd_style ); ?> kmd-divider--<?php echo esc_attr( $kmd_spacing ); ?>" data-kmd-component="divider" />
