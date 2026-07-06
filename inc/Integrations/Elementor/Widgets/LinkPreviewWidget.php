<?php
/**
 * Elementor integration — Link Preview widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

use Elementor\Controls_Manager;

/**
 * The Elementor equivalent of `[kmd_link_preview]` — deliberately
 * author-supplied, not live-fetched (see `ShortcodeService::render_link_preview()`'s
 * docblock: a runtime oEmbed/URL-metadata fetch would violate
 * PRODUCT_REQUIREMENTS.md NFR-6). No matching block exists yet.
 */
final class LinkPreviewWidget extends AbstractKmdWidget {

	public function get_name(): string {
		return 'kmd-link-preview';
	}

	public function get_title(): string {
		return __( 'Link Preview', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-link';
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'content_section',
			array( 'label' => __( 'Link Preview', 'kmd-docs-pro' ) )
		);

		$this->add_control(
			'url',
			array(
				'label'       => __( 'URL', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);

		$this->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'kmd-docs-pro' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => '',
			)
		);

		$this->add_control(
			'site',
			array(
				'label'       => __( 'Site name', 'kmd-docs-pro' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'description' => __( 'Defaults to the URL\'s host when left blank.', 'kmd-docs-pro' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$url      = $this->sanitizer()->url( $settings['url']['url'] ?? '' );

		if ( '' === $url ) {
			return;
		}

		$site = $this->sanitizer()->text( $settings['site'] ?? '' );

		$this->render_via(
			'link-preview',
			array(
				'url'         => $url,
				'title'       => $this->sanitizer()->text( $settings['title'] ?? '' ),
				'description' => $this->sanitizer()->text( $settings['description'] ?? '' ),
				'site'        => '' !== $site ? $site : $this->sanitizer()->text( (string) wp_parse_url( $url, PHP_URL_HOST ) ),
			)
		);
	}
}
