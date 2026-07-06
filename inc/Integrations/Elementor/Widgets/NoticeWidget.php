<?php
/**
 * Elementor integration — Notice widget.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Integrations\Elementor\Widgets;

/**
 * "Notice" is the same `callout` component under a second, more
 * discoverable name in the widget panel (the M11.8 brief lists both
 * separately) — extends {@see CalloutWidget} rather than duplicating its
 * controls/render logic, since the two are otherwise identical.
 */
final class NoticeWidget extends CalloutWidget {

	public function get_name(): string {
		return 'kmd-notice';
	}

	public function get_title(): string {
		return __( 'Notice', 'kmd-docs-pro' );
	}

	public function get_icon(): string {
		return 'eicon-info-circle-o';
	}

	public function get_keywords(): array {
		return array( 'notice', 'callout', 'alert' );
	}
}
