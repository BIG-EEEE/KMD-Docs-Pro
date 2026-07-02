<?php
/**
 * Built-in documentation block patterns.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Blocks;

/**
 * The 8 named starter patterns ROADMAP.md M5 "Block Patterns" calls for
 * (Getting Started, Installation Guide, API Reference, FAQ, Tutorial,
 * Release Notes, Troubleshooting, Changelog) — each one a complete,
 * ready-to-edit section built entirely from the 12 blocks
 * {@see \KMD\DocsPro\Core\Providers\BlocksProvider::BLOCKS} registers plus
 * WordPress core blocks (heading, paragraph, list, table), serialized with
 * {@see BlockCommentBuilder} exactly the way the editor itself would save
 * them.
 *
 * Every string here is static, author-supplied pattern content (not user or
 * database input), so the escaping helpers below exist for HTML-validity
 * hygiene, not as a security boundary.
 */
final class DocumentationPatterns {

	private const CATEGORY_SLUG = 'kmd-docs-pro';

	private BlockCommentBuilder $builder;

	public function __construct( BlockCommentBuilder $builder ) {
		$this->builder = $builder;
	}

	/**
	 * Register the pattern category and all 8 patterns.
	 */
	public function register_all( PatternRegistry $registry ): void {
		$registry->add_category( self::CATEGORY_SLUG, __( 'KMD Docs Pro', 'kmd-docs-pro' ) );

		foreach ( $this->definitions() as $name => $definition ) {
			$registry->add(
				'kmd-docs-pro/' . $name,
				array(
					'title'       => $definition['title'],
					'description' => $definition['description'],
					'categories'  => array( self::CATEGORY_SLUG ),
					'keywords'    => $definition['keywords'],
					'content'     => $definition['content'],
				)
			);
		}
	}

	/**
	 * @return array<string, array{title: string, description: string, keywords: list<string>, content: string}>
	 */
	private function definitions(): array {
		return array(
			'getting-started'    => array(
				'title'       => __( 'Getting Started', 'kmd-docs-pro' ),
				'description' => __( 'An opening section with prerequisites, an install command, and next-step cards.', 'kmd-docs-pro' ),
				'keywords'    => array( 'onboarding', 'intro', 'quick start' ),
				'content'     => $this->getting_started(),
			),
			'installation-guide' => array(
				'title'       => __( 'Installation Guide', 'kmd-docs-pro' ),
				'description' => __( 'Package-manager install commands, a configuration warning, and a verification step.', 'kmd-docs-pro' ),
				'keywords'    => array( 'install', 'setup', 'requirements' ),
				'content'     => $this->installation_guide(),
			),
			'api-reference'      => array(
				'title'       => __( 'API Reference', 'kmd-docs-pro' ),
				'description' => __( 'A documented REST endpoint with request/response examples and a parameters table.', 'kmd-docs-pro' ),
				'keywords'    => array( 'rest', 'endpoint', 'reference' ),
				'content'     => $this->api_reference(),
			),
			'faq'                => array(
				'title'       => __( 'FAQ', 'kmd-docs-pro' ),
				'description' => __( 'A set of frequently asked questions in an accordion.', 'kmd-docs-pro' ),
				'keywords'    => array( 'questions', 'help', 'support' ),
				'content'     => $this->faq(),
			),
			'tutorial'           => array(
				'title'       => __( 'Tutorial', 'kmd-docs-pro' ),
				'description' => __( 'A step-by-step walkthrough with tabbed alternative approaches and code samples.', 'kmd-docs-pro' ),
				'keywords'    => array( 'walkthrough', 'guide', 'how to' ),
				'content'     => $this->tutorial(),
			),
			'release-notes'      => array(
				'title'       => __( 'Release Notes', 'kmd-docs-pro' ),
				'description' => __( 'A single version entry with Added / Changed / Fixed sections.', 'kmd-docs-pro' ),
				'keywords'    => array( 'version', 'updates', 'whats new' ),
				'content'     => $this->release_notes(),
			),
			'troubleshooting'    => array(
				'title'       => __( 'Troubleshooting', 'kmd-docs-pro' ),
				'description' => __( 'Common problems in an accordion, with a critical-issue callout.', 'kmd-docs-pro' ),
				'keywords'    => array( 'problems', 'errors', 'debugging' ),
				'content'     => $this->troubleshooting(),
			),
			'changelog'          => array(
				'title'       => __( 'Changelog', 'kmd-docs-pro' ),
				'description' => __( 'A version-by-version changelog table.', 'kmd-docs-pro' ),
				'keywords'    => array( 'history', 'versions', 'releases' ),
				'content'     => $this->changelog(),
			),
		);
	}

	private function getting_started(): string {
		$prereqs = $this->list_block(
			array(
				__( 'WordPress 6.4 or later', 'kmd-docs-pro' ),
				__( 'PHP 8.2 or later', 'kmd-docs-pro' ),
				__( 'Administrator access to your site', 'kmd-docs-pro' ),
			)
		);

		$cards = $this->builder->paired(
			'kmd-docs-pro/card-grid',
			array( 'columns' => 3 ),
			implode(
				"\n",
				array(
					$this->card( __( 'Configuration', 'kmd-docs-pro' ), 'dashicons-admin-settings', '#', __( 'Set your defaults before you write your first page.', 'kmd-docs-pro' ) ),
					$this->card( __( 'Add Your First Doc', 'kmd-docs-pro' ), 'dashicons-media-document', '#', __( 'Create a document and see it rendered instantly.', 'kmd-docs-pro' ) ),
					$this->card( __( 'Explore the API', 'kmd-docs-pro' ), 'dashicons-rest-api', '#', __( 'Automate documentation from your own tooling.', 'kmd-docs-pro' ) ),
				)
			)
		);

		return implode(
			"\n",
			array(
				$this->heading( __( 'Getting Started', 'kmd-docs-pro' ), 2 ),
				$this->paragraph( __( 'Welcome! This guide walks you through installing and configuring the plugin in a few minutes.', 'kmd-docs-pro' ) ),
				$this->callout( 'tip', __( 'Before you begin', 'kmd-docs-pro' ), __( 'Make sure you have the prerequisites below installed and a moment of uninterrupted time — the whole setup takes about five minutes.', 'kmd-docs-pro' ) ),
				$this->heading( __( 'Prerequisites', 'kmd-docs-pro' ), 3 ),
				$prereqs,
				$this->heading( __( 'Installation', 'kmd-docs-pro' ), 3 ),
				$this->code( 'bash', __( 'Terminal', 'kmd-docs-pro' ), "composer require kmd/docs-pro\nwp plugin activate kmd-docs-pro" ),
				$this->heading( __( "What's Next", 'kmd-docs-pro' ), 3 ),
				$cards,
			)
		);
	}

	private function installation_guide(): string {
		$composer = $this->code( 'bash', 'Composer', 'composer require kmd/docs-pro' );
		$npm      = $this->code( 'bash', 'npm', 'npm install @kmd/docs-pro' );
		$manual   = $this->code( 'bash', __( 'Manual', 'kmd-docs-pro' ), "wp plugin install kmd-docs-pro.zip\nwp plugin activate kmd-docs-pro" );

		$group = $this->builder->paired(
			'kmd-docs-pro/code-group',
			array(),
			implode( "\n", array( $composer, $npm, $manual ) )
		);

		return implode(
			"\n",
			array(
				$this->heading( __( 'Installation', 'kmd-docs-pro' ), 2 ),
				$this->paragraph( __( 'Choose the installation method that matches your workflow.', 'kmd-docs-pro' ) ),
				$group,
				$this->callout( 'warning', __( 'Before you activate', 'kmd-docs-pro' ), __( 'Back up your database if you are installing on a production site.', 'kmd-docs-pro' ) ),
				$this->heading( __( 'Verify Installation', 'kmd-docs-pro' ), 3 ),
				$this->paragraph( __( 'Confirm the plugin is active and reporting a healthy status:', 'kmd-docs-pro' ) ),
				$this->code( 'bash', '', 'wp plugin list --status=active | grep kmd-docs-pro' ),
			)
		);
	}

	private function api_reference(): string {
		$request  = $this->code( 'bash', __( 'Request', 'kmd-docs-pro' ), "curl -X GET https://example.com/wp-json/kmd-docs-pro/v1/documents/42 \\\n  -H \"X-WP-Nonce: \$NONCE\"" );
		$response = $this->code( 'json', __( 'Response', 'kmd-docs-pro' ), "{\n  \"id\": 42,\n  \"title\": \"Getting Started\",\n  \"slug\": \"getting-started\"\n}" );
		$group    = $this->builder->paired( 'kmd-docs-pro/code-group', array(), implode( "\n", array( $request, $response ) ) );

		$params = $this->table(
			array( __( 'Parameter', 'kmd-docs-pro' ), __( 'Type', 'kmd-docs-pro' ), __( 'Description', 'kmd-docs-pro' ) ),
			array(
				array( '<code>id</code>', __( 'integer', 'kmd-docs-pro' ), __( 'The document post ID.', 'kmd-docs-pro' ) ),
				array( '<code>context</code>', __( 'string', 'kmd-docs-pro' ), __( '"view" or "edit"; defaults to "view".', 'kmd-docs-pro' ) ),
			)
		);

		$status_codes = $this->paragraph_html(
			implode(
				' ',
				array(
					$this->badge( 'success', '200 OK' ),
					$this->badge( 'warning', '404 Not Found' ),
					$this->badge( 'danger', '403 Forbidden' ),
				)
			)
		);

		$endpoint_body = implode(
			"\n",
			array(
				$this->paragraph( __( 'Returns a single document by ID.', 'kmd-docs-pro' ) ),
				$this->heading( __( 'Parameters', 'kmd-docs-pro' ), 4 ),
				$params,
				$group,
				$this->heading( __( 'Status Codes', 'kmd-docs-pro' ), 4 ),
				$status_codes,
			)
		);

		$endpoint = $this->builder->paired(
			'kmd-docs-pro/api-endpoint',
			array(
				'method' => 'GET',
				'path'   => '/wp-json/kmd-docs-pro/v1/documents/{id}',
				'auth'   => __( 'Requires a valid nonce', 'kmd-docs-pro' ),
			),
			$endpoint_body
		);

		return implode(
			"\n",
			array(
				$this->heading( __( 'Get a Document', 'kmd-docs-pro' ), 2 ),
				$endpoint,
			)
		);
	}

	private function faq(): string {
		$items = array(
			array( __( 'Does this work with the Classic Editor?', 'kmd-docs-pro' ), __( 'Yes — every block also ships as a shortcode, so content written before the block editor keeps working unchanged.', 'kmd-docs-pro' ) ),
			array( __( 'Can I use my theme\'s colors?', 'kmd-docs-pro' ), __( 'Yes — the reader inherits your design tokens, and a brand color override is available in Settings.', 'kmd-docs-pro' ) ),
			array( __( 'Is the search engine included?', 'kmd-docs-pro' ), __( 'The search modal ships now; the indexing engine behind it lands in a later milestone.', 'kmd-docs-pro' ) ),
		);

		$children = array();

		foreach ( $items as $item ) {
			$children[] = $this->builder->paired(
				'kmd-docs-pro/accordion-item',
				array(
					'title' => $item[0],
					'open'  => false,
				),
				$this->paragraph( $item[1] )
			);
		}

		$accordion = $this->builder->paired( 'kmd-docs-pro/accordion', array(), implode( "\n", $children ) );

		return implode(
			"\n",
			array(
				$this->heading( __( 'Frequently Asked Questions', 'kmd-docs-pro' ), 2 ),
				$accordion,
			)
		);
	}

	private function tutorial(): string {
		$cli_tab = $this->builder->paired(
			'kmd-docs-pro/tab',
			array( 'title' => __( 'CLI', 'kmd-docs-pro' ) ),
			implode(
				"\n",
				array(
					$this->paragraph( __( 'Run the scaffold command from your terminal:', 'kmd-docs-pro' ) ),
					$this->code( 'bash', '', 'wp kmd-docs scaffold "My First Doc"' ),
				)
			)
		);
		$ui_tab  = $this->builder->paired(
			'kmd-docs-pro/tab',
			array( 'title' => __( 'Dashboard', 'kmd-docs-pro' ) ),
			implode(
				"\n",
				array(
					$this->paragraph( __( 'Prefer a UI? Go to Documents → Add New and choose the "Getting Started" pattern.', 'kmd-docs-pro' ) ),
				)
			)
		);
		$tabs    = $this->builder->paired( 'kmd-docs-pro/tabs', array(), implode( "\n", array( $cli_tab, $ui_tab ) ) );

		return implode(
			"\n",
			array(
				$this->heading( __( 'Creating Your First Document', 'kmd-docs-pro' ), 2 ),
				$this->paragraph( __( 'There are two ways to create a document — pick whichever fits your workflow.', 'kmd-docs-pro' ) ),
				$tabs,
				$this->callout( 'note', __( 'Tip', 'kmd-docs-pro' ), __( 'Both approaches produce an identical document — the CLI is just faster for bulk content.', 'kmd-docs-pro' ) ),
			)
		);
	}

	private function release_notes(): string {
		$added   = $this->list_block(
			array(
				__( 'Native Gutenberg blocks for every documentation component.', 'kmd-docs-pro' ),
				__( 'A shortcode-to-block migration tool.', 'kmd-docs-pro' ),
			)
		);
		$changed = $this->list_block(
			array(
				__( 'Code blocks now support line highlighting and a wrap toggle.', 'kmd-docs-pro' ),
			)
		);
		$fixed   = $this->list_block(
			array(
				__( 'Corrected callout icon contrast in dark mode.', 'kmd-docs-pro' ),
			)
		);

		return implode(
			"\n",
			array(
				$this->heading( __( 'Version 2.0.0', 'kmd-docs-pro' ), 2 ),
				$this->paragraph_html( $this->badge( 'new', __( 'Major Release', 'kmd-docs-pro' ) ) . ' — ' . esc_html__( 'July 2026', 'kmd-docs-pro' ) ),
				$this->heading( __( 'Added', 'kmd-docs-pro' ), 3 ),
				$added,
				$this->heading( __( 'Changed', 'kmd-docs-pro' ), 3 ),
				$changed,
				$this->heading( __( 'Fixed', 'kmd-docs-pro' ), 3 ),
				$fixed,
			)
		);
	}

	private function troubleshooting(): string {
		$items = array(
			array( __( 'Blocks show "This block contains unexpected or invalid content."', 'kmd-docs-pro' ), __( 'This usually means the plugin was deactivated and reactivated between edits. Use the block recovery option in the editor, or re-save the document.', 'kmd-docs-pro' ) ),
			array( __( 'Syntax highlighting is missing on the frontend.', 'kmd-docs-pro' ), __( 'Clear any page cache and confirm the frontend asset bundle built successfully after your last update.', 'kmd-docs-pro' ) ),
			array( __( 'The sidebar navigation is empty.', 'kmd-docs-pro' ), __( 'Confirm at least one document is published and assigned a position in the navigation settings.', 'kmd-docs-pro' ) ),
		);

		$children = array();

		foreach ( $items as $item ) {
			$children[] = $this->builder->paired(
				'kmd-docs-pro/accordion-item',
				array(
					'title' => $item[0],
					'open'  => false,
				),
				$this->paragraph( $item[1] )
			);
		}

		$accordion = $this->builder->paired( 'kmd-docs-pro/accordion', array(), implode( "\n", $children ) );

		return implode(
			"\n",
			array(
				$this->heading( __( 'Troubleshooting', 'kmd-docs-pro' ), 2 ),
				$this->callout( 'danger', __( 'Site not loading after an update?', 'kmd-docs-pro' ), __( 'Deactivate the plugin via WP-CLI or SFTP (rename its folder) before doing anything else, then check your error log.', 'kmd-docs-pro' ) ),
				$accordion,
			)
		);
	}

	private function changelog(): string {
		$table = $this->table(
			array( __( 'Version', 'kmd-docs-pro' ), __( 'Date', 'kmd-docs-pro' ), __( 'Changes', 'kmd-docs-pro' ) ),
			array(
				array( '<code>2.0.0</code>', '2026-07-01', __( 'Native Gutenberg blocks, shortcode migration tool.', 'kmd-docs-pro' ) ),
				array( '<code>1.1.0</code>', '2026-05-14', __( 'Premium reader frontend, search modal UI.', 'kmd-docs-pro' ) ),
				array( '<code>1.0.0</code>', '2026-03-02', __( 'Initial release: DI container, lifecycle, custom post type.', 'kmd-docs-pro' ) ),
			)
		);

		return implode(
			"\n",
			array(
				$this->heading( __( 'Changelog', 'kmd-docs-pro' ), 2 ),
				$table,
			)
		);
	}

	private function heading( string $text, int $level ): string {
		$tag   = 'h' . $level;
		$attrs = 2 === $level ? array() : array( 'level' => $level );

		return $this->builder->paired(
			'core/heading',
			$attrs,
			sprintf( '<%1$s class="wp-block-heading">%2$s</%1$s>', $tag, esc_html( $text ) )
		);
	}

	private function paragraph( string $text ): string {
		return $this->paragraph_html( esc_html( $text ) );
	}

	private function paragraph_html( string $html ): string {
		return $this->builder->paired( 'core/paragraph', array(), '<p>' . $html . '</p>' );
	}

	/**
	 * @param list<string> $items
	 */
	private function list_block( array $items ): string {
		$item_html = array();

		foreach ( $items as $item ) {
			$item_html[] = $this->builder->paired( 'core/list-item', array(), '<li>' . esc_html( $item ) . '</li>' );
		}

		return $this->builder->paired(
			'core/list',
			array(),
			"<ul class=\"wp-block-list\">\n" . implode( "\n", $item_html ) . "\n</ul>"
		);
	}

	/**
	 * @param list<string>       $headers
	 * @param list<list<string>> $rows Cells may contain trusted inline HTML (e.g. `<code>`).
	 */
	private function table( array $headers, array $rows ): string {
		$head_cells = array_map( static fn ( string $h ): string => '<th>' . esc_html( $h ) . '</th>', $headers );
		$thead      = '<thead><tr>' . implode( '', $head_cells ) . '</tr></thead>';

		$body_rows = array();

		foreach ( $rows as $row ) {
			$body_rows[] = '<tr>' . implode( '', array_map( static fn ( string $cell ): string => '<td>' . $cell . '</td>', $row ) ) . '</tr>';
		}

		$tbody = '<tbody>' . implode( '', $body_rows ) . '</tbody>';

		return $this->builder->paired( 'core/table', array(), '<figure class="wp-block-table"><table>' . $thead . $tbody . '</table></figure>' );
	}

	private function callout( string $type, string $title, string $text ): string {
		return $this->builder->paired(
			'kmd-docs-pro/callout',
			array(
				'type'  => $type,
				'title' => $title,
			),
			$this->paragraph( $text )
		);
	}

	private function badge( string $type, string $label ): string {
		return $this->builder->self_closing(
			'kmd-docs-pro/badge',
			array(
				'type'  => $type,
				'label' => $label,
			)
		);
	}

	private function card( string $title, string $icon, string $url, string $description ): string {
		return $this->builder->paired(
			'kmd-docs-pro/card',
			array(
				'title' => $title,
				'icon'  => $icon,
				'url'   => $url,
			),
			$this->paragraph( $description )
		);
	}

	private function code( string $lang, string $label, string $code ): string {
		return $this->builder->self_closing(
			'kmd-docs-pro/code',
			array(
				'lang'  => $lang,
				'label' => $label,
				'code'  => $code,
			)
		);
	}
}
