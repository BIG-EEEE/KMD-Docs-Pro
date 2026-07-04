<?php
/**
 * A single Asset Grid/File List entry, e.g. `[kmd_asset id="123"]`.
 *
 * @var string                                                                                       $url      File URL.
 * @var string                                                                                        $filename Original filename.
 * @var string                                                                                        $size     Human-readable file size.
 * @var string                                                                                        $type     Friendly file-type label.
 * @var string                                                                                        $category Optional asset category (admin-assigned), '' if none.
 * @var bool                                                                                           $is_image Whether the attachment is an image.
 * @var array{src: string, srcset: string, sizes: string, width: int, height: int, alt: string, caption: string}|null $thumb Thumbnail data for image attachments.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

use KMD\DocsPro\Support\Icon;
?>
<a class="kmd-asset-grid__item" href="<?php echo esc_url( $url ); ?>" data-kmd-component="asset-grid-item" download>
	<span class="kmd-asset-grid__thumb">
		<?php if ( $is_image && null !== $thumb ) : ?>
			<img src="<?php echo esc_url( $thumb['src'] ); ?>" alt="<?php echo esc_attr( $thumb['alt'] ); ?>" loading="lazy" decoding="async" />
		<?php else : ?>
			<?php echo Icon::render( 'file-text', array( 'size' => 28 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
		<?php endif; ?>
	</span>
	<span class="kmd-asset-grid__body">
		<span class="kmd-asset-grid__filename"><?php echo esc_html( $filename ); ?></span>
		<span class="kmd-asset-grid__meta">
			<?php echo esc_html( trim( $type . ( '' !== $type && '' !== $size ? ' · ' : '' ) . $size ) ); ?>
			<?php if ( '' !== $category ) : ?>
				<span class="kmd-asset-grid__category"><?php echo esc_html( $category ); ?></span>
			<?php endif; ?>
		</span>
	</span>
</a>
