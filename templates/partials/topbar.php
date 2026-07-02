<?php
/**
 * Slim utility bar above the content column: mobile nav toggle, theme
 * toggle (COMPONENT_LIBRARY.md #14), and optional integrator-supplied links
 * (`kmd_docs_pro/header/links` filter — empty by default; this plugin does
 * not invent placeholder GitHub/changelog links for a site that hasn't
 * configured any).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

/**
 * Filters the extra links shown in the reader top bar.
 *
 * @param list<array{label: string, url: string}> $links Empty by default.
 */
$kmd_raw_links = (array) apply_filters( 'kmd_docs_pro/header/links', array() );
$kmd_links     = array_values(
	array_filter(
		$kmd_raw_links,
		// Defensive: the @param above documents the filter's contract, not a runtime guarantee — a misbehaving integration could still return a malformed shape.
		// @phpstan-ignore-next-line isset.offset
		static fn ( $link ): bool => is_array( $link ) && isset( $link['url'], $link['label'] )
	)
);
?>
<div class="kmd-topbar" data-kmd-component="topbar">
	<button type="button" class="kmd-topbar__menu" data-kmd-sidebar-toggle aria-expanded="false" aria-controls="kmd-sidebar" aria-label="<?php esc_attr_e( 'Toggle navigation', 'kmd-docs-pro' ); ?>">
		<svg width="20" height="20" aria-hidden="true"><use href="#kmd-icon-menu"></use></svg>
	</button>
	<div class="kmd-topbar__spacer"></div>
	<?php foreach ( $kmd_links as $kmd_link ) : ?>
		<a class="kmd-topbar__link" href="<?php echo esc_url( (string) $kmd_link['url'] ); ?>">
			<?php echo esc_html( (string) $kmd_link['label'] ); ?>
		</a>
	<?php endforeach; ?>
	<div class="kmd-theme-toggle" data-kmd-component="theme-toggle" role="group" aria-label="<?php esc_attr_e( 'Color theme', 'kmd-docs-pro' ); ?>">
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="light" aria-pressed="false" aria-label="<?php esc_attr_e( 'Light theme', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-sun"></use></svg>
		</button>
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="dark" aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark theme', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-moon"></use></svg>
		</button>
		<button type="button" class="kmd-theme-toggle__option" data-kmd-theme-option="system" aria-pressed="false" aria-label="<?php esc_attr_e( 'Match system theme', 'kmd-docs-pro' ); ?>">
			<svg width="16" height="16" aria-hidden="true"><use href="#kmd-icon-monitor"></use></svg>
		</button>
	</div>
</div>
