<?php
/**
 * Shortcode-to-block migrator.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Blocks\BlockCommentBuilder;

/**
 * Converts recognized `[kmd_*]` shortcodes in a document's content into
 * their native block equivalents (ROADMAP.md M5 "Shortcode Migration"),
 * preserving attributes and nesting.
 *
 * Only shortcodes with a real M5 block built for them are converted (see
 * {@see self::TAG_MAP}) — everything else is left completely untouched, so
 * documents using `[kmd_steps]`, `[kmd_video]`, etc. (no block equivalent
 * yet) keep working exactly as before, satisfying the "maintain full
 * backwards compatibility" requirement without special-casing anything: the
 * conversion regex ({@see get_shortcode_regex()}) is scoped to exactly the
 * tags in `TAG_MAP`, so an unlisted tag is never even matched.
 *
 * A pure string transform — no post I/O, no WordPress admin/REST
 * dependency, so it is independently testable once M11 lands. Post
 * load/save orchestration lives in {@see \KMD\DocsPro\Admin\ShortcodeMigrationTool}.
 */
final class ShortcodeMigrator {

	private BlockCommentBuilder $builder;

	public function __construct( BlockCommentBuilder $builder ) {
		$this->builder = $builder;
	}

	/**
	 * One entry per convertible shortcode tag.
	 *
	 * `attrs`: shortcode attribute name => block attribute name.
	 * `attr_types`: block attribute name => `int`|`bool` for the (rare)
	 *   attributes that aren't plain strings; anything absent defaults to string.
	 * `content_attr`: for shortcodes whose enclosed content becomes a single
	 *   plain-text block ATTRIBUTE rather than InnerBlocks content (Badge's
	 *   `label`, Code's `code`).
	 * `has_inner`: whether the shortcode's enclosed content becomes
	 *   InnerBlocks content (recursively converted, with any un-convertible
	 *   remainder wrapped in `core/html`).
	 *
	 * @var array<string, array{block: string, attrs: array<string, string>, attr_types?: array<string, string>, content_attr?: string, has_inner: bool}>
	 */
	private const TAG_MAP = array(
		'kmd_callout'        => array(
			'block'     => 'kmd-docs-pro/callout',
			'attrs'     => array(
				'type'  => 'type',
				'title' => 'title',
			),
			'has_inner' => true,
		),
		'kmd_badge'          => array(
			'block'        => 'kmd-docs-pro/badge',
			'attrs'        => array( 'type' => 'type' ),
			'content_attr' => 'label',
			'has_inner'    => false,
		),
		'kmd_divider'        => array(
			'block'     => 'kmd-docs-pro/divider',
			'attrs'     => array(
				'style'   => 'style',
				'spacing' => 'spacing',
			),
			'has_inner' => false,
		),
		'kmd_cards'          => array(
			'block'      => 'kmd-docs-pro/card-grid',
			'attrs'      => array( 'columns' => 'columns' ),
			'attr_types' => array( 'columns' => 'int' ),
			'has_inner'  => true,
		),
		'kmd_card'           => array(
			'block'     => 'kmd-docs-pro/card',
			'attrs'     => array(
				'title' => 'title',
				'icon'  => 'icon',
				'url'   => 'url',
			),
			'has_inner' => true,
		),
		'kmd_accordion'      => array(
			'block'     => 'kmd-docs-pro/accordion',
			'attrs'     => array(),
			'has_inner' => true,
		),
		'kmd_accordion_item' => array(
			'block'      => 'kmd-docs-pro/accordion-item',
			'attrs'      => array(
				'title' => 'title',
				'open'  => 'open',
			),
			'attr_types' => array( 'open' => 'bool' ),
			'has_inner'  => true,
		),
		'kmd_tabs'           => array(
			'block'     => 'kmd-docs-pro/tabs',
			'attrs'     => array(),
			'has_inner' => true,
		),
		'kmd_tab'            => array(
			'block'     => 'kmd-docs-pro/tab',
			'attrs'     => array( 'title' => 'title' ),
			'has_inner' => true,
		),
		'kmd_codegroup'      => array(
			'block'     => 'kmd-docs-pro/code-group',
			'attrs'     => array(),
			'has_inner' => true,
		),
		'kmd_code'           => array(
			'block'        => 'kmd-docs-pro/code',
			'attrs'        => array(
				'lang'      => 'lang',
				'label'     => 'label',
				'numbers'   => 'showLineNumbers',
				'highlight' => 'highlightLines',
				'wrap'      => 'wrap',
			),
			'attr_types'   => array(
				'showLineNumbers' => 'bool',
				'wrap'            => 'bool',
			),
			'content_attr' => 'code',
			'has_inner'    => false,
		),
		'kmd_api'            => array(
			'block'     => 'kmd-docs-pro/api-endpoint',
			'attrs'     => array(
				'method' => 'method',
				'path'   => 'path',
				'auth'   => 'auth',
			),
			'has_inner' => true,
		),
	);

	/**
	 * Tags this migrator knows how to convert.
	 *
	 * @return list<string>
	 */
	public function convertible_tags(): array {
		return array_keys( self::TAG_MAP );
	}

	/**
	 * Whether content contains at least one convertible shortcode.
	 */
	public function has_convertible_shortcodes( string $content ): bool {
		foreach ( self::TAG_MAP as $tag => $definition ) {
			if ( has_shortcode( $content, $tag ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Convert every convertible shortcode in `$content` into its block
	 * equivalent, recursively. Non-shortcode content is preserved verbatim,
	 * wrapped in `core/html` only where necessary so it round-trips as valid
	 * block markup without swallowing already-converted nested blocks.
	 */
	public function convert( string $content ): string {
		if ( ! $this->has_convertible_shortcodes( $content ) ) {
			return $content;
		}

		$pattern = get_shortcode_regex( array_keys( self::TAG_MAP ) );

		$converted = (string) preg_replace_callback( "/{$pattern}/", array( $this, 'convert_match' ), $content );

		return $this->wrap_raw_html_runs( $converted );
	}

	/**
	 * `preg_replace_callback()` handler for one shortcode match.
	 *
	 * @param array<int, string> $match Regex match groups (WordPress's own `get_shortcode_regex()` shape).
	 */
	private function convert_match( array $match ): string {
		// WP's own escape convention: [[tag]] means "print this literally, don't process it".
		if ( '[' === $match[1] && ']' === $match[6] ) {
			return substr( $match[0], 1, -1 );
		}

		$tag = $match[2];

		if ( ! isset( self::TAG_MAP[ $tag ] ) ) {
			return $match[0];
		}

		$definition = self::TAG_MAP[ $tag ];
		$raw_atts   = shortcode_parse_atts( trim( $match[3] ) );
		$atts       = is_array( $raw_atts ) ? $raw_atts : array();
		$inner      = $match[5] ?? '';

		$block_attrs = array();

		foreach ( $definition['attrs'] as $shortcode_key => $block_key ) {
			if ( ! array_key_exists( $shortcode_key, $atts ) ) {
				continue;
			}

			$block_attrs[ $block_key ] = $this->cast_attr( $atts[ $shortcode_key ], $definition['attr_types'][ $block_key ] ?? 'string' );
		}

		if ( isset( $definition['content_attr'] ) ) {
			$block_attrs[ $definition['content_attr'] ] = 'kmd_code' === $tag
				? $this->unwrap_code( $inner )
				: wp_strip_all_tags( $inner );

			return $this->builder->self_closing( $definition['block'], $block_attrs );
		}

		if ( ! $definition['has_inner'] ) {
			return $this->builder->self_closing( $definition['block'], $block_attrs );
		}

		$inner_html = '' !== trim( $inner ) ? $this->wrap_raw_html_runs( $this->convert( $inner ) ) : '';

		return $this->builder->paired( $definition['block'], $block_attrs, $inner_html );
	}

	/**
	 * Cast a raw shortcode attribute value into the block attribute's type.
	 */
	private function cast_attr( mixed $value, string $type ): int|bool|string {
		return match ( $type ) {
			'int'   => (int) $value,
			'bool'  => in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true ),
			default => (string) $value,
		};
	}

	/**
	 * Undo `wpautop()`'s `<p>`/`<br>` insertion inside verbatim code content
	 * — the exact same normalization {@see \KMD\DocsPro\Services\ShortcodeService::unwrap_code()}
	 * applies when rendering `[kmd_code]`, needed here too since the raw
	 * shortcode-enclosed text being migrated went through the same
	 * classic-editor `wpautop()` pass.
	 */
	private function unwrap_code( string $content ): string {
		$content = trim( (string) preg_replace( '#^<p>|</p>\s*$#', '', trim( $content ) ) );
		$content = (string) preg_replace( '#<br\s*/?>#i', "\n", $content );
		$content = str_replace( array( '<p>', '</p>' ), array( '', "\n" ), $content );

		return trim( $content, "\n" );
	}

	/**
	 * Split a mixed string of raw HTML and already-built block comments,
	 * wrapping only the raw-HTML runs in `core/html` — critical so that
	 * block comments nested inside what WAS a shortcode's raw content (e.g.
	 * a `[kmd_card]` converted while sitting inside a `[kmd_cards]`) stay
	 * top-level siblings the block parser recognizes, rather than becoming
	 * inert literal text swallowed by one giant Custom HTML block.
	 */
	private function wrap_raw_html_runs( string $mixed ): string {
		if ( '' === trim( $mixed ) ) {
			return '';
		}

		$result = '';
		$cursor = 0;
		$length = strlen( $mixed );

		while ( $cursor < $length ) {
			$next_block_start = strpos( $mixed, '<!-- wp:', $cursor );

			if ( false === $next_block_start ) {
				$result .= $this->wrap_html_segment( substr( $mixed, $cursor ) );
				break;
			}

			if ( $next_block_start > $cursor ) {
				$result .= $this->wrap_html_segment( substr( $mixed, $cursor, $next_block_start - $cursor ) );
			}

			$block_end = $this->find_block_comment_end( $mixed, $next_block_start );

			if ( null === $block_end ) {
				$result .= $this->wrap_html_segment( substr( $mixed, $next_block_start ) );
				break;
			}

			$result .= substr( $mixed, $next_block_start, $block_end - $next_block_start );
			$cursor  = $block_end;
		}

		return $result;
	}

	/**
	 * Wrap one raw-HTML segment in a Custom HTML block, or '' when blank.
	 */
	private function wrap_html_segment( string $segment ): string {
		if ( '' === trim( $segment ) ) {
			return '';
		}

		return "<!-- wp:html -->\n" . trim( $segment ) . "\n<!-- /wp:html -->\n";
	}

	/**
	 * Locate the end of a block comment (self-closing or paired) starting at `$start`.
	 */
	private function find_block_comment_end( string $content, int $start ): ?int {
		$tail = substr( $content, $start );

		if ( preg_match( '/^<!--\s*wp:([a-z][a-z0-9_-]*(?:\/[a-z][a-z0-9_-]*)?)(\s+\{.*?\})?\s*\/-->/s', $tail, $self_closing ) ) {
			return $start + strlen( $self_closing[0] );
		}

		if ( preg_match( '/^<!--\s*wp:([a-z][a-z0-9_-]*(?:\/[a-z][a-z0-9_-]*)?)(\s+\{.*?\})?\s*-->/s', $tail, $opening ) ) {
			$closing_tag = '<!-- /wp:' . $opening[1] . ' -->';
			$closing_pos = strpos( $content, $closing_tag, $start + strlen( $opening[0] ) );

			if ( false !== $closing_pos ) {
				return $closing_pos + strlen( $closing_tag );
			}
		}

		return null;
	}
}
