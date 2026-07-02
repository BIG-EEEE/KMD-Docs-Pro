<?php
/**
 * Content-component shortcodes.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Registers the documentation content components (COMPONENT_LIBRARY.md) as
 * shortcodes: callouts, cards, tabs, code groups, accordions, steps, a
 * timeline, keyboard shortcuts, badges, API method blocks, download cards,
 * video embeds, image galleries, and link previews.
 *
 * Shortcodes — not Gutenberg blocks — are this milestone's authoring surface
 * because the block editor doesn't exist until ROADMAP.md M5; each render
 * method here delegates to an overridable `templates/partials/components/*`
 * partial via {@see RenderingService::render_component()}, so M5's blocks
 * can reuse the exact same partials via their `render_callback` without any
 * duplicated markup (AI_MEMORY.md D-024).
 *
 * Container shortcodes (`kmd_cards`, `kmd_tabs`, `kmd_codegroup`,
 * `kmd_accordion`, `kmd_steps`, `kmd_timeline`, `kmd_gallery`) run
 * `do_shortcode()` on their captured content so nested item shortcodes
 * render; each item shortcode renders a self-contained fragment so it works
 * regardless of context.
 */
final class ShortcodeService implements Bootable {

	/**
	 * Shortcode tags whose content must not be smart-quoted/dashed by
	 * `wptexturize()` — verbatim code.
	 *
	 * @var list<string>
	 */
	private const NO_TEXTURIZE = array( 'kmd_code' );

	private RenderingService $renderer;

	private Sanitizer $sanitizer;

	private SettingsService $settings;

	public function __construct( RenderingService $renderer, Sanitizer $sanitizer, SettingsService $settings ) {
		$this->renderer  = $renderer;
		$this->sanitizer = $sanitizer;
		$this->settings  = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_shortcode( 'kmd_callout', array( $this, 'render_callout' ) );
		add_shortcode( 'kmd_cards', array( $this, 'render_cards' ) );
		add_shortcode( 'kmd_card', array( $this, 'render_card' ) );
		add_shortcode( 'kmd_tabs', array( $this, 'render_tabs' ) );
		add_shortcode( 'kmd_tab', array( $this, 'render_tab' ) );
		add_shortcode( 'kmd_codegroup', array( $this, 'render_codegroup' ) );
		add_shortcode( 'kmd_code', array( $this, 'render_code' ) );
		add_shortcode( 'kmd_accordion', array( $this, 'render_accordion' ) );
		add_shortcode( 'kmd_accordion_item', array( $this, 'render_accordion_item' ) );
		add_shortcode( 'kmd_steps', array( $this, 'render_steps' ) );
		add_shortcode( 'kmd_step', array( $this, 'render_step' ) );
		add_shortcode( 'kmd_timeline', array( $this, 'render_timeline' ) );
		add_shortcode( 'kmd_timeline_item', array( $this, 'render_timeline_item' ) );
		add_shortcode( 'kmd_kbd', array( $this, 'render_kbd' ) );
		add_shortcode( 'kmd_badge', array( $this, 'render_badge' ) );
		add_shortcode( 'kmd_api', array( $this, 'render_api' ) );
		add_shortcode( 'kmd_download', array( $this, 'render_download' ) );
		add_shortcode( 'kmd_video', array( $this, 'render_video' ) );
		add_shortcode( 'kmd_gallery', array( $this, 'render_gallery' ) );
		add_shortcode( 'kmd_gallery_item', array( $this, 'render_gallery_item' ) );
		add_shortcode( 'kmd_link_preview', array( $this, 'render_link_preview' ) );
		add_shortcode( 'kmd_divider', array( $this, 'render_divider' ) );

		add_filter(
			'no_texturize_shortcodes',
			static fn ( array $tags ): array => array_merge( $tags, self::NO_TEXTURIZE )
		);
	}

	/**
	 * `[kmd_callout type="info" title="Important"]...[/kmd_callout]`
	 *
	 * @param array<string, mixed>|string $atts    Shortcode attributes.
	 * @param string|null                 $content Enclosed content.
	 */
	public function render_callout( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'type'  => 'info',
				'title' => '',
			),
			(array) $atts,
			'kmd_callout'
		);

		$type = in_array( $args['type'], array( 'info', 'success', 'warning', 'danger', 'note', 'tip' ), true ) ? $args['type'] : 'info';

		return $this->renderer->render_component(
			'callout',
			array(
				'type'    => $type,
				'title'   => $this->sanitizer->text( $args['title'] ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_cards columns="3"]...[/kmd_cards]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_cards( $atts, ?string $content = null ): string {
		$args    = shortcode_atts( array( 'columns' => '3' ), (array) $atts, 'kmd_cards' );
		$columns = in_array( (int) $args['columns'], array( 2, 3, 4 ), true ) ? (int) $args['columns'] : 3;

		return $this->renderer->render_component(
			'cards',
			array(
				'columns' => $columns,
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_card title="" icon="" url=""]description[/kmd_card]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_card( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'title' => '',
				'icon'  => '',
				'url'   => '',
			),
			(array) $atts,
			'kmd_card'
		);

		return $this->renderer->render_component(
			'card',
			array(
				'title'   => $this->sanitizer->text( $args['title'] ),
				'icon'    => $this->sanitizer->text( $args['icon'] ),
				'url'     => $this->sanitizer->url( $args['url'] ),
				'content' => do_shortcode( trim( (string) $content ) ),
			)
		);
	}

	/**
	 * `[kmd_tabs]...[/kmd_tabs]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_tabs( $atts, ?string $content = null ): string {
		return $this->renderer->render_component(
			'tabs',
			array(
				'group_id' => 'kmd-tabs-' . wp_unique_id(),
				'content'  => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_tab title="npm"]...[/kmd_tab]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_tab( $atts, ?string $content = null ): string {
		$args = shortcode_atts( array( 'title' => '' ), (array) $atts, 'kmd_tab' );

		return $this->renderer->render_component(
			'tab',
			array(
				'tab_id'  => 'kmd-tab-' . wp_unique_id(),
				'title'   => $this->sanitizer->text( $args['title'] ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_codegroup]...[/kmd_codegroup]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_codegroup( $atts, ?string $content = null ): string {
		return $this->renderer->render_component(
			'codegroup',
			array(
				'group_id' => 'kmd-codegroup-' . wp_unique_id(),
				'content'  => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_code lang="js" label="Node"]...code...[/kmd_code]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_code( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'lang'      => (string) $this->settings->get( 'default_code_language', 'text' ),
				'label'     => '',
				'numbers'   => (bool) $this->settings->get( 'code_line_numbers_default', true ) ? 'true' : 'false',
				'highlight' => '',
				'wrap'      => (bool) $this->settings->get( 'code_wrap_default', false ) ? 'true' : 'false',
			),
			(array) $atts,
			'kmd_code'
		);

		return $this->renderer->render_component(
			'code',
			array(
				'code_id'           => 'kmd-code-' . wp_unique_id(),
				'lang'              => sanitize_key( $args['lang'] ),
				'label'             => $this->sanitizer->text( $args['label'] ),
				'code'              => $this->unwrap_code( (string) $content ),
				'show_line_numbers' => rest_sanitize_boolean( $args['numbers'] ),
				'highlight_lines'   => $this->sanitizer->line_range( $args['highlight'] ),
				'wrap'              => rest_sanitize_boolean( $args['wrap'] ),
			)
		);
	}

	/**
	 * Undo `wpautop()`'s `<p>`/`<br>` insertion inside verbatim code content
	 * (the standard workaround for classic-editor code shortcodes — see
	 * AI_MEMORY.md and KNOWN_LIMITATIONS.md for the residual edge cases this
	 * doesn't cover, fully resolved by the Gutenberg code block in M5).
	 */
	private function unwrap_code( string $content ): string {
		$content = trim( (string) preg_replace( '#^<p>|</p>\s*$#', '', trim( $content ) ) );
		$content = (string) preg_replace( '#<br\s*/?>#i', "\n", $content );
		$content = str_replace( array( '<p>', '</p>' ), array( '', "\n" ), $content );

		return trim( $content, "\n" );
	}

	/**
	 * `[kmd_accordion]...[/kmd_accordion]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_accordion( $atts, ?string $content = null ): string {
		return $this->renderer->render_component( 'accordion', array( 'content' => do_shortcode( (string) $content ) ) );
	}

	/**
	 * `[kmd_accordion_item title="" open="false"]...[/kmd_accordion_item]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_accordion_item( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'title' => '',
				'open'  => 'false',
			),
			(array) $atts,
			'kmd_accordion_item'
		);

		return $this->renderer->render_component(
			'accordion-item',
			array(
				'title'   => $this->sanitizer->text( $args['title'] ),
				'open'    => rest_sanitize_boolean( $args['open'] ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_steps]...[/kmd_steps]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_steps( $atts, ?string $content = null ): string {
		return $this->renderer->render_component( 'steps', array( 'content' => do_shortcode( (string) $content ) ) );
	}

	/**
	 * `[kmd_step title=""]...[/kmd_step]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_step( $atts, ?string $content = null ): string {
		$args = shortcode_atts( array( 'title' => '' ), (array) $atts, 'kmd_step' );

		return $this->renderer->render_component(
			'step',
			array(
				'title'   => $this->sanitizer->text( $args['title'] ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_timeline]...[/kmd_timeline]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_timeline( $atts, ?string $content = null ): string {
		return $this->renderer->render_component( 'timeline', array( 'content' => do_shortcode( (string) $content ) ) );
	}

	/**
	 * `[kmd_timeline_item date="" title=""]...[/kmd_timeline_item]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_timeline_item( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'date'  => '',
				'title' => '',
			),
			(array) $atts,
			'kmd_timeline_item'
		);

		return $this->renderer->render_component(
			'timeline-item',
			array(
				'date'    => $this->sanitizer->text( $args['date'] ),
				'title'   => $this->sanitizer->text( $args['title'] ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_kbd]Ctrl+K[/kmd_kbd]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_kbd( $atts, ?string $content = null ): string {
		$keys = array_filter( array_map( 'trim', explode( '+', wp_strip_all_tags( (string) $content ) ) ) );

		return $this->renderer->render_component( 'kbd', array( 'keys' => array_values( $keys ) ) );
	}

	/**
	 * `[kmd_badge type="new"]Label[/kmd_badge]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_badge( $atts, ?string $content = null ): string {
		$args = shortcode_atts( array( 'type' => 'default' ), (array) $atts, 'kmd_badge' );
		$type = in_array( $args['type'], array( 'default', 'new', 'beta', 'deprecated', 'success', 'warning', 'danger' ), true ) ? $args['type'] : 'default';

		return $this->renderer->render_component(
			'badge',
			array(
				'type'  => $type,
				'label' => $this->sanitizer->text( wp_strip_all_tags( (string) $content ) ),
			)
		);
	}

	/**
	 * `[kmd_api method="POST" path="/api/v1/events" auth="Public API"]...[/kmd_api]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_api( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'method' => 'GET',
				'path'   => '',
				'auth'   => '',
			),
			(array) $atts,
			'kmd_api'
		);

		$method = in_array( strtoupper( (string) $args['method'] ), array( 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' ), true )
			? strtoupper( (string) $args['method'] )
			: 'GET';

		return $this->renderer->render_component(
			'api-endpoint',
			array(
				'method'  => $method,
				'path'    => $this->sanitizer->text( $args['path'] ),
				'auth'    => $this->sanitizer->text( $args['auth'] ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_download url="" label="" size="" type="PDF"]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_download( $atts ): string {
		$args = shortcode_atts(
			array(
				'url'   => '',
				'label' => '',
				'size'  => '',
				'type'  => '',
			),
			(array) $atts,
			'kmd_download'
		);

		return $this->renderer->render_component(
			'download-card',
			array(
				'url'   => $this->sanitizer->url( $args['url'] ),
				'label' => $this->sanitizer->text( $args['label'] ),
				'size'  => $this->sanitizer->text( $args['size'] ),
				'type'  => $this->sanitizer->text( $args['type'] ),
			)
		);
	}

	/**
	 * `[kmd_video url="" title=""]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_video( $atts ): string {
		$args = shortcode_atts(
			array(
				'url'   => '',
				'title' => '',
			),
			(array) $atts,
			'kmd_video'
		);

		$url = $this->sanitizer->url( $args['url'] );

		if ( '' === $url ) {
			return '';
		}

		return $this->renderer->render_component(
			'video',
			array(
				'url'            => $url,
				'title'          => $this->sanitizer->text( $args['title'] ),
				'provider'       => $this->video_provider( $url ),
				'autoplay_muted' => (bool) $this->settings->get( 'video_autoplay_muted', false ),
			)
		);
	}

	/**
	 * Best-effort provider detection for the video facade's label/thumbnail strategy.
	 */
	private function video_provider( string $url ): string {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );

		if ( str_contains( $host, 'youtube' ) || str_contains( $host, 'youtu.be' ) ) {
			return 'youtube';
		}

		if ( str_contains( $host, 'vimeo' ) ) {
			return 'vimeo';
		}

		return 'file';
	}

	/**
	 * `[kmd_gallery]...[/kmd_gallery]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_gallery( $atts, ?string $content = null ): string {
		return $this->renderer->render_component(
			'gallery',
			array(
				'content'     => do_shortcode( (string) $content ),
				'max_columns' => max( 2, min( 6, $this->sanitizer->int( $this->settings->get( 'max_gallery_columns', 4 ) ) ) ),
			)
		);
	}

	/**
	 * `[kmd_gallery_item src="" alt="" caption=""]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_gallery_item( $atts ): string {
		$args = shortcode_atts(
			array(
				'src'     => '',
				'alt'     => '',
				'caption' => '',
			),
			(array) $atts,
			'kmd_gallery_item'
		);

		$src = $this->sanitizer->url( $args['src'] );

		if ( '' === $src ) {
			return '';
		}

		return $this->renderer->render_component(
			'gallery-item',
			array(
				'src'     => $src,
				'alt'     => $this->sanitizer->text( $args['alt'] ),
				'caption' => $this->sanitizer->text( $args['caption'] ),
				'lazy'    => (bool) $this->settings->get( 'lazy_load_images', true ),
			)
		);
	}

	/**
	 * `[kmd_link_preview url="" title="" description="" site=""]`
	 *
	 * Deliberately author-supplied, not live-fetched: an oEmbed/URL-metadata
	 * fetch at render time would be a runtime network call, which
	 * PRODUCT_REQUIREMENTS.md NFR-6 rules out by default.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_link_preview( $atts ): string {
		$args = shortcode_atts(
			array(
				'url'         => '',
				'title'       => '',
				'description' => '',
				'site'        => '',
			),
			(array) $atts,
			'kmd_link_preview'
		);

		$url = $this->sanitizer->url( $args['url'] );

		if ( '' === $url ) {
			return '';
		}

		return $this->renderer->render_component(
			'link-preview',
			array(
				'url'         => $url,
				'title'       => $this->sanitizer->text( $args['title'] ),
				'description' => $this->sanitizer->text( $args['description'] ),
				'site'        => $this->sanitizer->text( '' !== $args['site'] ? $args['site'] : wp_parse_url( $url, PHP_URL_HOST ) ),
			)
		);
	}

	/**
	 * `[kmd_divider style="solid" spacing="md"]` (M5 — shares the Divider
	 * block's partial, see `inc/Blocks/DividerBlock.php`).
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_divider( $atts ): string {
		$args = shortcode_atts(
			array(
				'style'   => 'solid',
				'spacing' => 'md',
			),
			(array) $atts,
			'kmd_divider'
		);

		return $this->renderer->render_component(
			'divider',
			array(
				'style'   => $this->sanitizer->key( $args['style'] ),
				'spacing' => $this->sanitizer->key( $args['spacing'] ),
			)
		);
	}
}
