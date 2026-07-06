<?php
/**
 * PHPStan-only stub: the slice of Elementor's public API this plugin's
 * optional Elementor integration (`inc/Integrations/Elementor/`,
 * `inc/Core/Providers/ElementorProvider.php`) references.
 *
 * Elementor is a soft dependency (AI_MEMORY.md M11.8 decision) — it is
 * never a Composer package (`DEPENDENCIES.md`: "minimal runtime deps,
 * prefer WordPress core APIs"), so its classes don't exist in `vendor/` for
 * PHPStan to resolve. This file is never included at runtime (see
 * `stubFiles` in `.phpstan.neon`) — it exists purely so static analysis can
 * see these classes' shapes. Every signature here is verified against
 * Elementor 4.1.4's actual source, not guessed; keep it in sync if the
 * Elementor-facing surface in `inc/Integrations/Elementor/` grows.
 *
 * @package KMD\DocsPro
 */

namespace Elementor {

	abstract class Widget_Base {

		/**
		 * @param array<string, mixed> $data
		 * @param array<string, mixed>|null $args
		 */
		public function __construct( array $data = array(), ?array $args = null ) {}

		abstract public function get_name();

		public function get_title() {}

		public function get_icon() {}

		/**
		 * @return array<int, string>
		 */
		public function get_keywords() {
			return array();
		}

		/**
		 * @return array<int, string>
		 */
		public function get_categories() {
			return array();
		}

		protected function register_controls() {}

		protected function render() {}

		/**
		 * @return mixed
		 */
		public function get_settings_for_display( $setting_key = null ) {}

		/**
		 * @param array<string, mixed> $args
		 * @param array<string, mixed> $options
		 */
		public function add_control( $id, array $args, array $options = array() ) {}

		/**
		 * @param array<string, mixed> $args
		 */
		public function start_controls_section( $id, array $args ) {}

		public function end_controls_section() {}

		protected function parse_text_editor( $content ) {}
	}

	class Repeater {

		/**
		 * @param array<string, mixed> $data
		 * @param array<string, mixed>|null $args
		 */
		public function __construct( array $data = array(), ?array $args = null ) {}

		/**
		 * @param array<string, mixed> $args
		 * @param array<string, mixed> $options
		 */
		public function add_control( $id, array $args, array $options = array() ) {}

		/**
		 * @return array<string, array<string, mixed>>
		 */
		public function get_controls() {
			return array();
		}
	}

	final class Controls_Manager {
		public const TEXT = 'text';
		public const NUMBER = 'number';
		public const TEXTAREA = 'textarea';
		public const SELECT = 'select';
		public const SWITCHER = 'switcher';
		public const MEDIA = 'media';
		public const WYSIWYG = 'wysiwyg';
		public const URL = 'url';
		public const REPEATER = 'repeater';
		public const CODE = 'code';
	}

	class Frontend {

		public function get_builder_content_for_display( $post_id, $with_css = false ) {}
	}

	class Widgets_Manager {

		public function register( Widget_Base $widget_instance ) {}
	}

	class Elements_Manager {

		/**
		 * @param array<string, mixed> $category_properties
		 */
		public function add_category( $category_name, array $category_properties ) {}
	}

	final class Plugin {

		public static ?Plugin $instance = null;

		public Frontend $frontend;

		public static function instance(): self {
			return self::$instance ?? new self();
		}
	}
}
