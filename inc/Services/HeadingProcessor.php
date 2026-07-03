<?php
/**
 * Heading processor.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Single-pass content transform that gives every `h2`-`h6` a stable `id`,
 * injects an anchor-link control next to it, and returns a flat outline —
 * the shared source of truth for both "anchor links" and the on-page Table
 * of Contents (Content Area / Right Sidebar requirements), so headings are
 * only ever parsed once per render.
 *
 * Pure content transform — no caching, no WordPress post lookups. Callers
 * (see `Services\DocumentViewFactory`) are responsible for caching the
 * result keyed by document + modified time.
 */
final class HeadingProcessor {

	private const WRAPPER_ID = 'kmd-heading-processor-root';

	/**
	 * @return array{html: string, toc: list<array{level: int, id: string, text: string}>}
	 */
	public function process( string $html ): array {
		if ( '' === trim( $html ) ) {
			return array(
				'html' => $html,
				'toc'  => array(),
			);
		}

		$dom = new DOMDocument();

		$previous_setting = libxml_use_internal_errors( true );
		$loaded           = $dom->loadHTML(
			'<?xml encoding="UTF-8"><div id="' . self::WRAPPER_ID . '">' . $html . '</div>',
			LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
		);
		libxml_clear_errors();
		libxml_use_internal_errors( $previous_setting );

		if ( ! $loaded ) {
			return array(
				'html' => $html,
				'toc'  => array(),
			);
		}

		$wrapper = $dom->getElementById( self::WRAPPER_ID );

		if ( ! $wrapper instanceof DOMElement ) {
			return array(
				'html' => $html,
				'toc'  => array(),
			);
		}

		$xpath    = new DOMXPath( $dom );
		$headings = $xpath->query( './/h2|.//h3|.//h4|.//h5|.//h6', $wrapper );

		$toc  = array();
		$used = array();

		if ( false !== $headings ) {
			foreach ( $headings as $heading ) {
				if ( ! $heading instanceof DOMElement ) {
					continue;
				}

				$text = trim( (string) $heading->textContent ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMElement property, not ours to rename.

				if ( '' === $text ) {
					continue;
				}

				$id          = $this->unique_id( $heading->getAttribute( 'id' ), $text, $used );
				$used[ $id ] = true;

				$heading->setAttribute( 'id', $id );
				$heading->setAttribute( 'class', trim( $heading->getAttribute( 'class' ) . ' kmd-heading' ) );

				$anchor = $dom->createElement( 'a' );
				$anchor->setAttribute( 'href', '#' . $id );
				$anchor->setAttribute( 'class', 'kmd-heading-anchor' );
				$anchor->setAttribute(
					'aria-label',
					sprintf(
						/* translators: %s: heading text. */
						__( 'Link to "%s"', 'kmd-docs-pro' ),
						$text
					)
				);
				$heading->appendChild( $anchor );

				$toc[] = array(
					'level' => (int) substr( $heading->nodeName, 1 ), // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMElement property, not ours to rename.
					'id'    => $id,
					'text'  => $text,
				);
			}
		}

		return array(
			'html' => $this->inner_html( $wrapper ),
			'toc'  => $toc,
		);
	}

	/**
	 * Resolve a unique, sanitized heading id.
	 *
	 * @param array<string, true> $used Already-assigned ids in this document.
	 */
	private function unique_id( string $existing, string $text, array $used ): string {
		$base = '' !== $existing ? sanitize_title( $existing ) : sanitize_title( $text );

		if ( '' === $base ) {
			$base = 'section';
		}

		$id     = $base;
		$suffix = 2;

		while ( isset( $used[ $id ] ) ) {
			$id = $base . '-' . $suffix;
			++$suffix;
		}

		return $id;
	}

	/**
	 * Serialize a DOM element's children back to an HTML string.
	 */
	private function inner_html( DOMElement $element ): string {
		$html = '';
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMElement/DOMNode properties, not ours to rename.
		$owner = $element->ownerDocument;

		if ( ! $owner instanceof DOMDocument ) {
			return $html;
		}

		foreach ( $element->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMElement/DOMNode property.
			$serialized = $owner->saveHTML( $child );
			$html      .= false !== $serialized ? $serialized : '';
		}

		return $html;
	}
}
