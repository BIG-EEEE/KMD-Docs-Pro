<?php
/**
 * Keyboard shortcut display, e.g. `[kmd_kbd]Ctrl+K[/kmd_kbd]`.
 *
 * @var list<string> $keys Individual key labels, in order.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);
?>
<span class="kmd-kbd-group" data-kmd-component="kbd">
	<?php foreach ( $keys as $kmd_index => $kmd_key ) : ?>
		<?php
		if ( $kmd_index > 0 ) :
			?>
			<span class="kmd-kbd-group__sep" aria-hidden="true">+</span><?php endif; ?>
		<kbd class="kmd-kbd"><?php echo esc_html( $kmd_key ); ?></kbd>
	<?php endforeach; ?>
</span>
