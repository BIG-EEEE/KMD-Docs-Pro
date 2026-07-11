<?php
/**
 * Starter Documentation template manifest.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Templates\Manifests;

use KMD\DocsPro\Templates\TemplateManifest;

/**
 * The one built-in "local starter template" (M12 brief: no remote
 * marketplace yet) — a curated, flat 10-document pack under a single
 * category, distinct from {@see \KMD\DocsPro\Services\DemoContentGenerator}'s
 * much larger 130-document "exercise everything" tree (M4): this pack is
 * meant to be read, not just indexed, and collectively demonstrates
 * callouts, code blocks, code groups, tabs, accordions, and the table
 * component across real, useful content rather than lorem ipsum.
 */
final class StarterDocumentationManifest {

	public static function build(): TemplateManifest {
		return new TemplateManifest(
			'starter-documentation',
			__( 'Starter Documentation', 'kmd-docs-pro' ),
			__( 'A curated 10-document starter pack that demonstrates callouts, code blocks, tabs, accordions, and tables with real, useful content.', 'kmd-docs-pro' ),
			__( 'Documentation', 'kmd-docs-pro' ),
			__( 'The starter documentation pack created by the Setup Wizard.', 'kmd-docs-pro' ),
			array(
				array(
					'key'     => 'getting-started',
					'title'   => __( 'Getting Started', 'kmd-docs-pro' ),
					'icon'    => 'play',
					'content' => self::getting_started(),
				),
				array(
					'key'     => 'installation',
					'title'   => __( 'Installation', 'kmd-docs-pro' ),
					'icon'    => 'download',
					'content' => self::installation(),
				),
				array(
					'key'     => 'quick-start',
					'title'   => __( 'Quick Start', 'kmd-docs-pro' ),
					'icon'    => 'lightbulb',
					'content' => self::quick_start(),
				),
				array(
					'key'     => 'configuration',
					'title'   => __( 'Configuration', 'kmd-docs-pro' ),
					'icon'    => 'tools',
					'content' => self::configuration(),
				),
				array(
					'key'     => 'features',
					'title'   => __( 'Features', 'kmd-docs-pro' ),
					'icon'    => 'check-circle',
					'content' => self::features(),
				),
				array(
					'key'     => 'faq',
					'title'   => __( 'FAQ', 'kmd-docs-pro' ),
					'icon'    => 'help-circle',
					'content' => self::faq(),
				),
				array(
					'key'     => 'troubleshooting',
					'title'   => __( 'Troubleshooting', 'kmd-docs-pro' ),
					'icon'    => 'alert-triangle',
					'content' => self::troubleshooting(),
				),
				array(
					'key'     => 'developer-hooks',
					'title'   => __( 'Developer Hooks', 'kmd-docs-pro' ),
					'icon'    => 'code',
					'content' => self::developer_hooks(),
				),
				array(
					'key'     => 'changelog',
					'title'   => __( 'Changelog', 'kmd-docs-pro' ),
					'icon'    => 'list',
					'content' => self::changelog(),
				),
				array(
					'key'     => 'support',
					'title'   => __( 'Support', 'kmd-docs-pro' ),
					'icon'    => 'shield-check',
					'content' => self::support(),
				),
			)
		);
	}

	private static function getting_started(): string {
		return '<p>Welcome! This starter pack was created by the Setup Wizard so you can see a real, working documentation site right away — feel free to edit or delete any of these pages.</p>'
			. self::callout( 'info', __( 'What is this?', 'kmd-docs-pro' ), '<p>' . __( 'Ten example documents showing off callouts, code blocks, tabs, accordions, and tables — the building blocks every page on this site can use.', 'kmd-docs-pro' ) . '</p>' )
			. '<h2>' . __( 'Where to go next', 'kmd-docs-pro' ) . '</h2>'
			. '<ul><li>' . __( 'Read Installation if you are setting this up for the first time.', 'kmd-docs-pro' ) . '</li><li>' . __( 'Read Quick Start for the fastest path to your first document.', 'kmd-docs-pro' ) . '</li><li>' . __( 'Read Developer Hooks if you plan to extend or integrate with this site.', 'kmd-docs-pro' ) . '</li></ul>'
			. self::callout( 'success', __( 'Tip', 'kmd-docs-pro' ), '<p>' . __( 'Use the search bar (Ctrl/Cmd+K) to jump straight to any page instead of browsing the sidebar.', 'kmd-docs-pro' ) . '</p>' );
	}

	private static function installation(): string {
		return '<p>' . __( 'Most installs need nothing beyond activating the plugin — this page covers the handful of things worth checking afterward.', 'kmd-docs-pro' ) . '</p>'
			. '<h2>' . __( 'System requirements', 'kmd-docs-pro' ) . '</h2>'
			. self::table(
				array( __( 'Requirement', 'kmd-docs-pro' ), __( 'Minimum', 'kmd-docs-pro' ) ),
				array(
					array( 'PHP', '8.2' ),
					array( 'WordPress', '6.4' ),
					array( __( 'Pretty permalinks', 'kmd-docs-pro' ), __( 'Recommended', 'kmd-docs-pro' ) ),
				)
			)
			. self::callout( 'warning', __( 'Check System Health', 'kmd-docs-pro' ), '<p>' . __( 'KMD Docs Pro → System Health confirms every requirement above, plus permalinks, uploads, and REST API reachability, in one place.', 'kmd-docs-pro' ) . '</p>' )
			. '<h2>' . __( 'After activation', 'kmd-docs-pro' ) . '</h2>'
			. '<ol><li>' . __( 'Run the Setup Wizard (KMD Docs Pro → Settings → Run Setup Wizard Again) to name your documentation and set preferences.', 'kmd-docs-pro' ) . '</li><li>' . __( 'Visit your documentation home to confirm it renders.', 'kmd-docs-pro' ) . '</li></ol>';
	}

	private static function quick_start(): string {
		return '<p>' . __( 'There are a few equally valid ways to write documentation content — pick whichever fits your workflow.', 'kmd-docs-pro' ) . '</p>'
			. '[kmd_tabs]'
			. '[kmd_tab title="' . esc_attr__( 'Shortcodes', 'kmd-docs-pro' ) . '"]<p>' . __( 'Write plain shortcodes directly in the classic editor, e.g.', 'kmd-docs-pro' ) . ' <code>[kmd_callout type="info"]...[/kmd_callout]</code>.</p>[/kmd_tab]'
			. '[kmd_tab title="' . esc_attr__( 'Gutenberg Blocks', 'kmd-docs-pro' ) . '"]<p>' . __( 'Use the "KMD Docs Pro" block category in the block editor inserter for the same components with a visual UI.', 'kmd-docs-pro' ) . '</p>[/kmd_tab]'
			. '[kmd_tab title="' . esc_attr__( 'Elementor', 'kmd-docs-pro' ) . '"]<p>' . __( 'If Elementor is active, the "KMD Docs" widget panel offers every component as a drag-and-drop widget.', 'kmd-docs-pro' ) . '</p>[/kmd_tab]'
			. '[/kmd_tabs]'
			. self::callout( 'success', __( 'All three produce identical output', 'kmd-docs-pro' ), '<p>' . __( 'Shortcodes, blocks, and Elementor widgets render through the exact same templates — mix and match freely.', 'kmd-docs-pro' ) . '</p>' );
	}

	private static function configuration(): string {
		return '<p>' . __( 'Every setting lives under KMD Docs Pro → Settings, grouped into tabs. This page highlights the ones most people configure first.', 'kmd-docs-pro' ) . '</p>'
			. self::table(
				array( __( 'Setting', 'kmd-docs-pro' ), __( 'Tab', 'kmd-docs-pro' ), __( 'Default', 'kmd-docs-pro' ) ),
				array(
					array( __( 'Documentation title', 'kmd-docs-pro' ), __( 'General', 'kmd-docs-pro' ), __( 'Documentation', 'kmd-docs-pro' ) ),
					array( __( 'Documentation URL slug', 'kmd-docs-pro' ), __( 'General', 'kmd-docs-pro' ), 'docs' ),
					array( __( 'Enable search', 'kmd-docs-pro' ), __( 'Search', 'kmd-docs-pro' ), __( 'On', 'kmd-docs-pro' ) ),
					array( __( 'Sidebar behaviour', 'kmd-docs-pro' ), __( 'Navigation', 'kmd-docs-pro' ), __( 'Expanded, sticky', 'kmd-docs-pro' ) ),
				)
			)
			. '<h2>' . __( 'Reading a setting from code', 'kmd-docs-pro' ) . '</h2>'
			. self::code( 'php', 'functions.php', "kmd_docs_pro_container()\n\t->get( \\KMD\\DocsPro\\Services\\SettingsService::class )\n\t->get( 'documentation_title', 'Documentation' );" );
	}

	private static function features(): string {
		return '<p>' . __( 'A quick tour of what this documentation site can already do out of the box.', 'kmd-docs-pro' ) . '</p>'
			. self::table(
				array( __( 'Feature', 'kmd-docs-pro' ), __( 'Description', 'kmd-docs-pro' ) ),
				array(
					array( __( 'Search', 'kmd-docs-pro' ), __( 'Ranked, highlighted, keyboard-navigable full-text search.', 'kmd-docs-pro' ) ),
					array( __( 'Versions', 'kmd-docs-pro' ), __( 'Maintain multiple documentation streams side by side.', 'kmd-docs-pro' ) ),
					array( __( 'Navigation Builder', 'kmd-docs-pro' ), __( 'Drag-and-drop sidebar customization.', 'kmd-docs-pro' ) ),
					array( __( 'Related Articles', 'kmd-docs-pro' ), __( 'Automatic suggestions based on shared categories and terms.', 'kmd-docs-pro' ) ),
					array( __( 'Dark mode', 'kmd-docs-pro' ), __( 'Light, dark, and system-matching themes.', 'kmd-docs-pro' ) ),
				)
			)
			. self::callout( 'info', __( 'Keep exploring', 'kmd-docs-pro' ), '<p>' . __( 'Every one of these is configurable from Settings — nothing above requires writing code.', 'kmd-docs-pro' ) . '</p>' );
	}

	private static function faq(): string {
		return '<p>' . __( 'Quick answers to the questions new users ask most often.', 'kmd-docs-pro' ) . '</p>'
			. self::accordion(
				array(
					array(
						'title' => __( 'Can I delete this starter content?', 'kmd-docs-pro' ),
						'body'  => '<p>' . __( 'Yes — every document created by the Setup Wizard is a normal document. Delete, edit, or leave it exactly as it is.', 'kmd-docs-pro' ) . '</p>',
					),
					array(
						'title' => __( 'Will running the wizard again duplicate this content?', 'kmd-docs-pro' ),
						'body'  => '<p>' . __( 'No — re-running the import recognizes documents it already created and skips them, so nothing is duplicated.', 'kmd-docs-pro' ) . '</p>',
					),
					array(
						'title' => __( 'Where do I change the documentation title or URL?', 'kmd-docs-pro' ),
						'body'  => '<p>' . __( 'KMD Docs Pro → Settings → General.', 'kmd-docs-pro' ) . '</p>',
					),
				)
			);
	}

	private static function troubleshooting(): string {
		return '<p>' . __( 'The most common issues, and where to look first.', 'kmd-docs-pro' ) . '</p>'
			. self::callout( 'danger', __( 'Before anything else', 'kmd-docs-pro' ), '<p>' . __( 'Check KMD Docs Pro → System Health — most issues show up there as a clear warning.', 'kmd-docs-pro' ) . '</p>' )
			. self::accordion(
				array(
					array(
						'title' => __( 'My documentation URLs return a 404', 'kmd-docs-pro' ),
						'body'  => '<p>' . __( 'Visit Settings → Permalinks and click Save to flush rewrite rules, especially after changing the documentation URL slug.', 'kmd-docs-pro' ) . '</p>',
					),
					array(
						'title' => __( 'Search returns no results', 'kmd-docs-pro' ),
						'body'  => '<p>' . __( 'Confirm search is enabled in Settings → Search, then run Tools → Rebuild Search Index.', 'kmd-docs-pro' ) . '</p>',
					),
					array(
						'title' => __( 'A setting change is not visible on the frontend', 'kmd-docs-pro' ),
						'body'  => '<p>' . __( 'Clear caches from KMD Docs Pro → Tools → Clear Caches.', 'kmd-docs-pro' ) . '</p>',
					),
				)
			);
	}

	private static function developer_hooks(): string {
		return '<p>' . __( 'A sample of the action and filter hooks available for integrations. See HOOKS_REFERENCE.md for the complete list.', 'kmd-docs-pro' ) . '</p>'
			. self::table(
				array( __( 'Hook', 'kmd-docs-pro' ), __( 'Type', 'kmd-docs-pro' ), __( 'Fires', 'kmd-docs-pro' ) ),
				array(
					array( '<code>kmd_docs_pro/booted</code>', __( 'Action', 'kmd-docs-pro' ), __( 'After every service provider has booted.', 'kmd-docs-pro' ) ),
					array( '<code>kmd_docs_pro/settings/updated</code>', __( 'Action', 'kmd-docs-pro' ), __( 'After a settings save.', 'kmd-docs-pro' ) ),
					array( '<code>kmd_docs_pro/is_reader_context</code>', __( 'Filter', 'kmd-docs-pro' ), __( 'Whether the current request is a reader page.', 'kmd-docs-pro' ) ),
				)
			)
			. '<h2>' . __( 'Example', 'kmd-docs-pro' ) . '</h2>'
			. self::code( 'php', 'functions.php', "add_action( 'kmd_docs_pro/settings/updated', function ( array \$new, array \$old ): void {\n\t// React to a settings change.\n} );" );
	}

	private static function changelog(): string {
		return '<p>' . sprintf(
			/* translators: %s: plugin version. */
			__( 'This install is running KMD Docs Pro %s. See CHANGELOG.md in the plugin directory for the complete release history.', 'kmd-docs-pro' ),
			defined( 'KMD_DOCS_PRO_VERSION' ) ? KMD_DOCS_PRO_VERSION : ''
		) . '</p>'
			. self::callout( 'info', __( "What's new", 'kmd-docs-pro' ), '<p>' . __( 'Visit KMD Docs Pro → Settings → General → Run Setup Wizard Again, then Welcome, for a summary of the most recent release.', 'kmd-docs-pro' ) . '</p>' );
	}

	private static function support(): string {
		return '<p>' . __( 'Need help? Start here.', 'kmd-docs-pro' ) . '</p>'
			. self::table(
				array( __( 'Resource', 'kmd-docs-pro' ), __( 'Where', 'kmd-docs-pro' ) ),
				array(
					array( __( 'System diagnostics', 'kmd-docs-pro' ), __( 'KMD Docs Pro → System Health', 'kmd-docs-pro' ) ),
					array( __( 'Support link', 'kmd-docs-pro' ), __( 'Configurable in Settings → General', 'kmd-docs-pro' ) ),
					array( __( 'Debug report', 'kmd-docs-pro' ), __( 'KMD Docs Pro → Tools → Export Debug Information', 'kmd-docs-pro' ) ),
				)
			)
			. self::callout( 'success', __( 'Ready to reach out?', 'kmd-docs-pro' ), '<p>' . __( 'A debug report from the Tools page is the fastest way to get help — it includes your environment info and health check results.', 'kmd-docs-pro' ) . '</p>' );
	}

	private static function callout( string $type, string $title, string $body ): string {
		return sprintf( '[kmd_callout type="%s" title="%s"]%s[/kmd_callout]', $type, esc_attr( $title ), $body );
	}

	private static function code( string $lang, string $label, string $code ): string {
		return sprintf( "[kmd_code lang=\"%s\" label=\"%s\"]\n%s\n[/kmd_code]", $lang, esc_attr( $label ), $code );
	}

	/**
	 * @param list<string>              $headers Column headers.
	 * @param list<list<string>>        $rows    Row cell values (may contain safe inline HTML).
	 */
	private static function table( array $headers, array $rows ): string {
		$inner = '';

		foreach ( $rows as $row ) {
			$inner .= '[kmd_table_row]' . implode( '', array_map( static fn ( string $cell ): string => '[kmd_table_cell]' . $cell . '[/kmd_table_cell]', $row ) ) . '[/kmd_table_row]';
		}

		return sprintf( '[kmd_table headers="%s"]%s[/kmd_table]', esc_attr( implode( '|', $headers ) ), $inner );
	}

	/**
	 * @param list<array{title: string, body: string}> $items Question/answer pairs.
	 */
	private static function accordion( array $items ): string {
		$inner = '';

		foreach ( $items as $item ) {
			$inner .= sprintf( '[kmd_accordion_item title="%s"]%s[/kmd_accordion_item]', esc_attr( $item['title'] ), $item['body'] );
		}

		return '[kmd_accordion]' . $inner . '[/kmd_accordion]';
	}
}
