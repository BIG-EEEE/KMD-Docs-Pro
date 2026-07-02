<?php
/**
 * Tag / status badge, e.g. `[kmd_badge type="beta"]Beta[/kmd_badge]`.
 *
 * @var string $type  default|new|beta|deprecated|success|warning|danger.
 * @var string $label Badge text.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<span class="kmd-badge kmd-badge--<?php echo esc_attr( $type ); ?>" data-kmd-component="badge"><?php echo esc_html( $label ); ?></span>
