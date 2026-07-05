<?php
/**
 * Content-component shortcodes.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Services\Media\AssetManager;
use KMD\DocsPro\Services\Media\DownloadService;
use KMD\DocsPro\Services\Media\GalleryService;
use KMD\DocsPro\Services\Media\ImageService;
use KMD\DocsPro\Services\Media\LightboxService;
use KMD\DocsPro\Services\Media\MediaService;
use KMD\DocsPro\Services\Media\VideoService;
use KMD\DocsPro\Support\Sanitizer;

/**
 * Registers the documentation content components (COMPONENT_LIBRARY.md) as
 * shortcodes: callouts, cards, tabs, code groups, accordions, steps, a
 * timeline, keyboard shortcuts, badges, API method blocks, download cards,
 * video embeds, image galleries, link previews, and the M7 Media Framework's
 * Image Card, File Attachment, Asset Grid/File List, and Image Comparison.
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

	private MediaService $media;

	private ImageService $image;

	private GalleryService $gallery;

	private VideoService $video;

	private DownloadService $download;

	private LightboxService $lightbox;

	private AssetManager $assets;

	public function __construct(
		RenderingService $renderer,
		Sanitizer $sanitizer,
		SettingsService $settings,
		MediaService $media,
		ImageService $image,
		GalleryService $gallery,
		VideoService $video,
		DownloadService $download,
		LightboxService $lightbox,
		AssetManager $assets
	) {
		$this->renderer  = $renderer;
		$this->sanitizer = $sanitizer;
		$this->settings  = $settings;
		$this->media     = $media;
		$this->image     = $image;
		$this->gallery   = $gallery;
		$this->video     = $video;
		$this->download  = $download;
		$this->lightbox  = $lightbox;
		$this->assets    = $assets;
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
		add_shortcode( 'kmd_image', array( $this, 'render_image' ) );
		add_shortcode( 'kmd_file', array( $this, 'render_file' ) );
		add_shortcode( 'kmd_assets', array( $this, 'render_assets' ) );
		add_shortcode( 'kmd_asset', array( $this, 'render_asset' ) );
		add_shortcode( 'kmd_compare', array( $this, 'render_compare' ) );
		add_shortcode( 'kmd_table', array( $this, 'render_table' ) );
		add_shortcode( 'kmd_table_row', array( $this, 'render_table_row' ) );
		add_shortcode( 'kmd_table_cell', array( $this, 'render_table_cell' ) );
		add_shortcode( 'kmd_button', array( $this, 'render_button' ) );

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
	 * `[kmd_download url="" label="" size="" type="PDF"]` or, with real Media
	 * Library metadata, `[kmd_download id="123" version="2.1" description=""]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_download( $atts ): string {
		$args = shortcode_atts(
			array(
				'id'          => '0',
				'url'         => '',
				'label'       => '',
				'size'        => '',
				'type'        => '',
				'version'     => '',
				'description' => '',
			),
			(array) $atts,
			'kmd_download'
		);

		$attachment_id = $this->sanitizer->int( $args['id'] );

		$view_model = $this->download->resolve(
			array(
				'id'          => $attachment_id,
				'url'         => $this->sanitizer->url( $args['url'] ),
				'label'       => $this->sanitizer->text( $args['label'] ),
				'size'        => $this->sanitizer->text( $args['size'] ),
				'type'        => $this->sanitizer->text( $args['type'] ),
				'version'     => $this->sanitizer->text( $args['version'] ),
				'description' => $this->sanitizer->text( $args['description'] ),
			)
		);

		if ( '' === $view_model['url'] ) {
			return '';
		}

		return $this->renderer->render_component( 'download-card', $view_model );
	}

	/**
	 * `[kmd_video url="" title="" poster="" captions="" chapters="0:00 Intro|1:30 Setup"]transcript HTML[/kmd_video]`
	 *
	 * Chapters only take effect for self-hosted (`file` provider) videos —
	 * see {@see VideoService} for why. The enclosed content, if any, becomes
	 * a collapsed transcript slot.
	 *
	 * @param array<string, mixed>|string $atts    Shortcode attributes.
	 * @param string|null                 $content Optional transcript HTML.
	 */
	public function render_video( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'url'      => '',
				'title'    => '',
				'poster'   => '',
				'captions' => '',
				'chapters' => '',
			),
			(array) $atts,
			'kmd_video'
		);

		$url = $this->sanitizer->url( $args['url'] );

		if ( '' === $url ) {
			return '';
		}

		$provider = $this->video->detect_provider( $url );
		$chapters = 'file' === $provider ? $this->video->parse_chapters( (string) $args['chapters'] ) : array();

		return $this->renderer->render_component(
			'video',
			array(
				'url'            => $url,
				'title'          => $this->sanitizer->text( $args['title'] ),
				'provider'       => $provider,
				'autoplay_muted' => (bool) $this->settings->get( 'video_autoplay_muted', false ),
				'poster'         => $this->sanitizer->url( $args['poster'] ),
				'captions'       => $this->sanitizer->url( $args['captions'] ),
				'chapters'       => $chapters,
				'transcript'     => null !== $content ? do_shortcode( trim( $content ) ) : '',
			)
		);
	}

	/**
	 * `[kmd_gallery layout="grid|masonry|carousel|slider|justified"]...[/kmd_gallery]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_gallery( $atts, ?string $content = null ): string {
		$args = shortcode_atts( array( 'layout' => '' ), (array) $atts, 'kmd_gallery' );

		return $this->renderer->render_component(
			'gallery',
			array(
				'content'     => do_shortcode( (string) $content ),
				'max_columns' => $this->gallery->max_columns(),
				'layout'      => $this->gallery->resolve_layout( sanitize_key( (string) $args['layout'] ) ),
			)
		);
	}

	/**
	 * `[kmd_gallery_item src="" alt="" caption=""]` or, with a real Media
	 * Library attachment, `[kmd_gallery_item id="123" caption=""]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_gallery_item( $atts ): string {
		$args = shortcode_atts(
			array(
				'id'      => '0',
				'src'     => '',
				'alt'     => '',
				'caption' => '',
			),
			(array) $atts,
			'kmd_gallery_item'
		);

		$attachment_id = $this->sanitizer->int( $args['id'] );
		$image_data    = $attachment_id > 0 ? $this->media->image_data( $attachment_id, $this->image->default_size() ) : null;

		$src     = null !== $image_data ? $image_data['src'] : $this->sanitizer->url( $args['src'] );
		$srcset  = null !== $image_data ? $image_data['srcset'] : '';
		$sizes   = null !== $image_data ? $image_data['sizes'] : '';
		$alt     = null !== $image_data && '' === $args['alt'] ? $image_data['alt'] : $this->sanitizer->text( $args['alt'] );
		$caption = null !== $image_data && '' === $args['caption'] ? $image_data['caption'] : $this->sanitizer->text( $args['caption'] );

		if ( '' === $src ) {
			return '';
		}

		return $this->renderer->render_component(
			'gallery-item',
			array(
				'src'               => $src,
				'srcset'            => $srcset,
				'sizes'             => $sizes,
				'alt'               => $alt,
				'caption'           => $caption,
				'lazy'              => (bool) $this->settings->get( 'lazy_load_images', true ),
				'lightbox_attrs'    => $this->lightbox->attributes( $src, $caption, $alt ),
				'placeholder_style' => $this->image->placeholder_style(),
				'blur_placeholder'  => 'blur' === $this->image->placeholder_style() && $attachment_id > 0 ? $this->image->blur_placeholder( $attachment_id ) : '',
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

	/**
	 * `[kmd_image id="123" align="center" radius="md" shadow="true" size="large"]`
	 * or `[kmd_image src="" alt="" caption=""]` (free-standing, non-Library image).
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_image( $atts ): string {
		$args = shortcode_atts(
			array(
				'id'      => '0',
				'src'     => '',
				'alt'     => '',
				'caption' => '',
				'align'   => '',
				'radius'  => 'none',
				'shadow'  => 'false',
				'size'    => '',
			),
			(array) $atts,
			'kmd_image'
		);

		$attachment_id = $this->sanitizer->int( $args['id'] );
		$size          = '' !== $args['size'] ? $this->image->resolve_size( sanitize_key( (string) $args['size'] ) ) : $this->image->default_size();
		$image_data    = $attachment_id > 0 ? $this->media->image_data( $attachment_id, $size ) : null;

		$src     = null !== $image_data ? $image_data['src'] : $this->sanitizer->url( $args['src'] );
		$srcset  = null !== $image_data ? $image_data['srcset'] : '';
		$sizes   = null !== $image_data ? $image_data['sizes'] : '';
		$alt     = null !== $image_data && '' === $args['alt'] ? $image_data['alt'] : $this->sanitizer->text( $args['alt'] );
		$caption = null !== $image_data && '' === $args['caption'] ? $image_data['caption'] : $this->sanitizer->text( $args['caption'] );

		if ( '' === $src ) {
			return '';
		}

		return $this->renderer->render_component(
			'image-card',
			array(
				'src'               => $src,
				'srcset'            => $srcset,
				'sizes'             => $sizes,
				'alt'               => $alt,
				'caption'           => $caption,
				'alignment_class'   => $this->image->alignment_class( sanitize_key( (string) $args['align'] ) ),
				'radius_class'      => $this->image->radius_class( sanitize_key( (string) $args['radius'] ) ),
				'shadow_class'      => $this->image->shadow_class( rest_sanitize_boolean( $args['shadow'] ) ),
				'lazy'              => (bool) $this->settings->get( 'lazy_load_images', true ),
				'lightbox_attrs'    => $this->lightbox->attributes( $src, $caption, $alt ),
				'placeholder_style' => $this->image->placeholder_style(),
				'blur_placeholder'  => 'blur' === $this->image->placeholder_style() && $attachment_id > 0 ? $this->image->blur_placeholder( $attachment_id ) : '',
			)
		);
	}

	/**
	 * `[kmd_file id="123" description=""]` or `[kmd_file url="" label=""]` —
	 * a File Attachment with, for PDFs, an inline preview.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_file( $atts ): string {
		$args = shortcode_atts(
			array(
				'id'          => '0',
				'url'         => '',
				'label'       => '',
				'size'        => '',
				'type'        => '',
				'version'     => '',
				'description' => '',
			),
			(array) $atts,
			'kmd_file'
		);

		$attachment_id = $this->sanitizer->int( $args['id'] );

		$view_model = $this->download->resolve(
			array(
				'id'          => $attachment_id,
				'url'         => $this->sanitizer->url( $args['url'] ),
				'label'       => $this->sanitizer->text( $args['label'] ),
				'size'        => $this->sanitizer->text( $args['size'] ),
				'type'        => $this->sanitizer->text( $args['type'] ),
				'version'     => $this->sanitizer->text( $args['version'] ),
				'description' => $this->sanitizer->text( $args['description'] ),
			)
		);

		if ( '' === $view_model['url'] ) {
			return '';
		}

		$view_model['page_count'] = $view_model['is_pdf'] && $attachment_id > 0 ? $this->download->pdf_page_count( $attachment_id ) : null;

		return $this->renderer->render_component( 'file-attachment', $view_model );
	}

	/**
	 * `[kmd_assets layout="grid"]...[/kmd_assets]` — an Asset Grid/File List container.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_assets( $atts, ?string $content = null ): string {
		$args   = shortcode_atts( array( 'layout' => 'grid' ), (array) $atts, 'kmd_assets' );
		$layout = in_array( $args['layout'], array( 'grid', 'list' ), true ) ? $args['layout'] : 'grid';

		return $this->renderer->render_component(
			'asset-grid',
			array(
				'content' => do_shortcode( (string) $content ),
				'layout'  => $layout,
			)
		);
	}

	/**
	 * `[kmd_asset id="123"]` — a single entry inside `[kmd_assets]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_asset( $atts ): string {
		$args          = shortcode_atts( array( 'id' => '0' ), (array) $atts, 'kmd_asset' );
		$attachment_id = $this->sanitizer->int( $args['id'] );

		if ( $attachment_id <= 0 ) {
			return '';
		}

		$file_meta = $this->media->file_meta( $attachment_id );

		if ( '' === $file_meta['url'] ) {
			return '';
		}

		return $this->renderer->render_component(
			'asset-grid-item',
			array(
				'url'      => $file_meta['url'],
				'filename' => $file_meta['filename'],
				'size'     => $file_meta['size_human'],
				'type'     => $file_meta['type_label'],
				'category' => $this->assets->category( $attachment_id ),
				'is_image' => wp_attachment_is_image( $attachment_id ),
				'thumb'    => wp_attachment_is_image( $attachment_id ) ? $this->media->image_data( $attachment_id, 'thumbnail' ) : null,
			)
		);
	}

	/**
	 * `[kmd_compare before="" after="" before_label="" after_label=""]` —
	 * a two-image drag-handle comparison slider.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_compare( $atts ): string {
		$args = shortcode_atts(
			array(
				'before'       => '',
				'after'        => '',
				'before_id'    => '0',
				'after_id'     => '0',
				'before_label' => __( 'Before', 'kmd-docs-pro' ),
				'after_label'  => __( 'After', 'kmd-docs-pro' ),
			),
			(array) $atts,
			'kmd_compare'
		);

		$before_id = $this->sanitizer->int( $args['before_id'] );
		$after_id  = $this->sanitizer->int( $args['after_id'] );

		$before_data = $before_id > 0 ? $this->media->image_data( $before_id, $this->image->default_size() ) : null;
		$after_data  = $after_id > 0 ? $this->media->image_data( $after_id, $this->image->default_size() ) : null;

		$before_src = null !== $before_data ? $before_data['src'] : $this->sanitizer->url( $args['before'] );
		$after_src  = null !== $after_data ? $after_data['src'] : $this->sanitizer->url( $args['after'] );

		if ( '' === $before_src || '' === $after_src ) {
			return '';
		}

		return $this->renderer->render_component(
			'image-compare',
			array(
				'before_src'   => $before_src,
				'after_src'    => $after_src,
				'before_label' => $this->sanitizer->text( $args['before_label'] ),
				'after_label'  => $this->sanitizer->text( $args['after_label'] ),
			)
		);
	}

	/**
	 * `[kmd_table headers="Name|Type|Default" caption="" striped="true" sticky_header="true"]...[/kmd_table]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_table( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'headers'       => '',
				'caption'       => '',
				'striped'       => 'true',
				'sticky_header' => 'true',
			),
			(array) $atts,
			'kmd_table'
		);

		// `array_filter()` with no callback drops every falsy element, including
		// the literal string '0' (e.g. a legitimate column header for an exit
		// code or version number) — filter on '' explicitly instead.
		$headers = '' !== $args['headers']
			? array_map(
				array( $this->sanitizer, 'text' ),
				array_filter(
					array_map( 'trim', explode( '|', (string) $args['headers'] ) ),
					static fn ( string $label ): bool => '' !== $label
				)
			)
			: array();

		return $this->renderer->render_component(
			'table',
			array(
				'headers'       => array_values( $headers ),
				'caption'       => $this->sanitizer->text( $args['caption'] ),
				'striped'       => $this->sanitizer->bool( $args['striped'] ),
				'sticky_header' => $this->sanitizer->bool( $args['sticky_header'] ),
				'content'       => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_table_row]...[/kmd_table_row]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_table_row( $atts, ?string $content = null ): string {
		return $this->renderer->render_component(
			'table-row',
			array( 'content' => do_shortcode( (string) $content ) )
		);
	}

	/**
	 * `[kmd_table_cell align="center"]...[/kmd_table_cell]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_table_cell( $atts, ?string $content = null ): string {
		$args = shortcode_atts( array( 'align' => 'left' ), (array) $atts, 'kmd_table_cell' );

		return $this->renderer->render_component(
			'table-cell',
			array(
				'align'   => $this->sanitizer->select( $args['align'], array( 'left', 'center', 'right' ), 'left' ),
				'content' => do_shortcode( (string) $content ),
			)
		);
	}

	/**
	 * `[kmd_button url="" label="" variant="primary" size="md" icon="" target="false"]Label[/kmd_button]`
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_button( $atts, ?string $content = null ): string {
		$args = shortcode_atts(
			array(
				'url'     => '',
				'label'   => '',
				'variant' => 'primary',
				'size'    => 'md',
				'icon'    => '',
				'target'  => 'false',
			),
			(array) $atts,
			'kmd_button'
		);

		$label = '' !== trim( (string) $content ) ? wp_strip_all_tags( (string) $content ) : (string) $args['label'];

		return $this->renderer->render_component(
			'button',
			array(
				'url'     => $this->sanitizer->url( $args['url'] ),
				'label'   => $this->sanitizer->text( $label ),
				'variant' => $this->sanitizer->select( $args['variant'], array( 'primary', 'secondary', 'ghost' ), 'primary' ),
				'size'    => $this->sanitizer->select( $args['size'], array( 'sm', 'md' ), 'md' ),
				'icon'    => $this->sanitizer->text( $args['icon'] ),
				'target'  => $this->sanitizer->bool( $args['target'] ),
			)
		);
	}
}
