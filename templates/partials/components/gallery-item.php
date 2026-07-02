<?php
/**
 * A single gallery image.
 *
 * @var string $src     Image URL.
 * @var string $alt     Alt text.
 * @var string $caption Optional caption.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<figure class="kmd-gallery__item">
	<img class="kmd-gallery__image" src="<?php echo esc_url( $src ); ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" decoding="async" />
	<?php if ( '' !== $caption ) : ?>
		<figcaption class="kmd-gallery__caption"><?php echo esc_html( $caption ); ?></figcaption>
	<?php endif; ?>
</figure>
