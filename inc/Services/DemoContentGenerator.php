<?php
/**
 * Demo content generator.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\DocCategory;
use WP_Error;

/**
 * Generates a realistic, deeply-nested documentation set for local testing
 * ("KMD Docs Pro → Documentation → Generate Demo Content", {@see
 * \KMD\DocsPro\Admin\DemoContentTool}): 10 categories, each a 3-4-level-deep
 * document tree with hand-authored (not lorem-ipsum) content exercising every
 * M3 content component — headings, code blocks, callouts, tabs, accordions,
 * lists, tables, and API reference blocks — so the M4 search engine, the M3
 * TOC/sidebar/scroll behavior, and rendering performance all have real,
 * varied content to be tested against.
 *
 * Writes go through {@see CategoryService}/{@see DocumentService} — the same
 * sanitized, capability-agnostic service layer the REST API and admin screens
 * use — never a repository directly (ARCHITECTURE.md §1). The caller
 * ({@see \KMD\DocsPro\Admin\DemoContentTool}) is responsible for the
 * capability/nonce check; this class assumes it has already been authorized.
 */
final class DemoContentGenerator {

	private CategoryService $categories;

	private DocumentService $documents;

	private SearchIndexer $indexer;

	public function __construct( CategoryService $categories, DocumentService $documents, SearchIndexer $indexer ) {
		$this->categories = $categories;
		$this->documents  = $documents;
		$this->indexer    = $indexer;
	}

	/**
	 * Generate the full demo set and immediately reindex it, so search works
	 * without any further manual step (ROADMAP.md M4: "Indexing Integration").
	 *
	 * @return array{categories: int, documents: int, duration: float, indexed_rows: int}
	 */
	public function generate(): array {
		$started = microtime( true );

		$categories_created = 0;
		$documents_created  = 0;

		foreach ( $this->structure() as $definition ) {
			$category = $this->find_or_create_category( (string) $definition['category'], (string) $definition['description'] );

			if ( null === $category ) {
				continue;
			}

			++$categories_created;
			$documents_created += $this->create_tree( (array) $definition['tree'], 0, $category->id() );
		}

		$reindex = $this->indexer->reindex_all();

		return array(
			'categories'   => $categories_created,
			'documents'    => $documents_created,
			'duration'     => round( microtime( true ) - $started, 3 ),
			'indexed_rows' => $reindex['rows'],
		);
	}

	/**
	 * Reuse an existing category with this name (running the generator twice
	 * should extend the tree, not fail on a duplicate-term error) or create it.
	 */
	private function find_or_create_category( string $name, string $description ): ?DocCategory {
		foreach ( $this->categories->list() as $existing ) {
			if ( 0 === strcasecmp( $existing->name(), $name ) ) {
				return $existing;
			}
		}

		$result = $this->categories->create(
			array(
				'name'        => $name,
				'description' => $description,
			)
		);

		return $result instanceof WP_Error ? null : $result;
	}

	/**
	 * Recursively create a node tree under a parent document.
	 *
	 * @param list<array<string, mixed>> $nodes Node definitions at this level.
	 */
	private function create_tree( array $nodes, int $parent_id, int $category_id ): int {
		$count = 0;

		foreach ( $nodes as $order => $node ) {
			$title     = (string) $node['title'];
			$archetype = (string) $node['archetype'];

			$result = $this->documents->create(
				array(
					'title'        => $title,
					'content'      => $this->body( $archetype, $title ),
					'excerpt'      => $this->excerpt( $archetype, $title ),
					'status'       => 'publish',
					'parent'       => $parent_id,
					'order'        => $order,
					'category_ids' => array( $category_id ),
					'difficulty'   => $this->difficulty( $archetype ),
					'keywords'     => $this->keywords( $archetype, $title ),
				)
			);

			if ( $result instanceof WP_Error ) {
				continue;
			}

			++$count;

			if ( isset( $node['children'] ) && is_array( $node['children'] ) && array() !== $node['children'] ) {
				$count += $this->create_tree( $node['children'], $result->id(), $category_id );
			}
		}

		return $count;
	}

	/**
	 * The full demo tree: 10 categories mirroring a real product's
	 * documentation set (ROADMAP.md M4), each 3-4 levels deep.
	 *
	 * @return list<array{category: string, description: string, tree: list<array<string, mixed>>}>
	 */
	private function structure(): array {
		return array(
			array(
				'category'    => 'Getting Started',
				'description' => 'Everything you need to make your first successful call and understand the core concepts.',
				'tree'        => array(
					$this->node(
						'Getting Started with KMD Docs Pro',
						'overview',
						array(
							$this->node(
								'Quick Start Guide',
								'guide',
								array(
									$this->node( 'Your First API Call', 'api', array( $this->node( 'Handling the Response', 'api' ) ) ),
									$this->node( 'Understanding the Dashboard', 'guide' ),
									$this->node( 'Creating Your First Document', 'guide' ),
								)
							),
							$this->node(
								'Core Concepts',
								'guide',
								array(
									$this->node( 'Documents vs Categories', 'guide' ),
									$this->node( 'Understanding Versions', 'guide' ),
									$this->node( 'How Search Indexing Works', 'guide' ),
								)
							),
							$this->node( 'Next Steps', 'guide' ),
						)
					),
				),
			),
			array(
				'category'    => 'Installation',
				'description' => 'System requirements and step-by-step installation for every supported environment.',
				'tree'        => array(
					$this->node(
						'Installation Guide',
						'guide',
						array(
							$this->node( 'System Requirements', 'guide' ),
							$this->node( 'Installing via Composer', 'guide', array( $this->node( 'Verifying Your Installation', 'guide' ) ) ),
							$this->node( 'Installing via WordPress Admin', 'guide' ),
							$this->node( 'Upgrading from a Previous Version', 'guide' ),
							$this->node( 'Uninstalling Safely', 'guide' ),
						)
					),
				),
			),
			array(
				'category'    => 'API Reference',
				'description' => 'Complete REST API reference: documents, categories, and search.',
				'tree'        => array(
					$this->node(
						'API Reference Overview',
						'api',
						array(
							$this->node( 'Authentication & Requests', 'api' ),
							$this->node(
								'Documents API',
								'api',
								array(
									$this->node( 'List Documents', 'api' ),
									$this->node( 'Get a Document', 'api' ),
									$this->node( 'Create a Document', 'api', array( $this->node( 'Required Fields', 'api' ), $this->node( 'Validation Errors', 'api' ) ) ),
									$this->node( 'Update a Document', 'api' ),
									$this->node( 'Delete a Document', 'api' ),
								)
							),
							$this->node(
								'Categories API',
								'api',
								array(
									$this->node( 'List Categories', 'api' ),
									$this->node( 'Create a Category', 'api' ),
								)
							),
							$this->node(
								'Search API',
								'api',
								array(
									$this->node( 'Search Endpoint', 'api' ),
									$this->node( 'Search Suggestions', 'api' ),
								)
							),
							$this->node( 'Rate Limits & Errors', 'api' ),
						)
					),
				),
			),
			array(
				'category'    => 'Authentication',
				'description' => 'API keys, OAuth 2.0, single sign-on, and the permission model.',
				'tree'        => array(
					$this->node(
						'Authentication Overview',
						'auth',
						array(
							$this->node( 'API Keys', 'auth', array( $this->node( 'Generating an API Key', 'auth' ), $this->node( 'Rotating API Keys', 'auth' ) ) ),
							$this->node(
								'OAuth 2.0',
								'auth',
								array(
									$this->node( 'Authorization Code Flow', 'auth', array( $this->node( 'Handling the Redirect', 'auth' ) ) ),
									$this->node( 'Refreshing Access Tokens', 'auth' ),
								)
							),
							$this->node( 'Single Sign-On (SSO)', 'auth' ),
							$this->node( 'Permissions & Scopes', 'auth' ),
						)
					),
				),
			),
			array(
				'category'    => 'Webhooks',
				'description' => 'Subscribe to document lifecycle events and verify delivery.',
				'tree'        => array(
					$this->node(
						'Webhooks Overview',
						'webhook',
						array(
							$this->node( 'Creating a Webhook', 'webhook' ),
							$this->node(
								'Webhook Events',
								'webhook',
								array(
									$this->node( 'document.created', 'webhook', array( $this->node( 'Payload Reference', 'webhook' ) ) ),
									$this->node( 'document.updated', 'webhook' ),
									$this->node( 'document.deleted', 'webhook' ),
								)
							),
							$this->node( 'Verifying Webhook Signatures', 'webhook' ),
							$this->node( 'Retry Behavior & Failures', 'webhook' ),
						)
					),
				),
			),
			array(
				'category'    => 'Troubleshooting',
				'description' => 'Diagnose and resolve the most common installation and rendering issues.',
				'tree'        => array(
					$this->node(
						'Troubleshooting Overview',
						'troubleshoot',
						array(
							$this->node(
								'Common Installation Issues',
								'troubleshoot',
								array(
									$this->node( 'Blank White Screen', 'troubleshoot', array( $this->node( 'Enabling Debug Mode', 'troubleshoot' ) ) ),
									$this->node( 'Permission Denied Errors', 'troubleshoot' ),
								)
							),
							$this->node( 'Search Not Returning Results', 'troubleshoot' ),
							$this->node( 'Rendering & Layout Issues', 'troubleshoot' ),
							$this->node( 'Getting Support', 'troubleshoot' ),
						)
					),
				),
			),
			array(
				'category'    => 'FAQs',
				'description' => 'Quick answers to the questions we hear most often.',
				'tree'        => array(
					$this->node(
						'Frequently Asked Questions',
						'faq',
						array(
							$this->node( 'General Questions', 'faq' ),
							$this->node( 'Billing & Licensing', 'faq' ),
							$this->node( 'Technical Questions', 'faq', array( $this->node( 'Can I use a headless setup?', 'faq' ), $this->node( 'Does it support multisite?', 'faq' ) ) ),
							$this->node( 'Security Questions', 'faq' ),
							$this->node( 'Migration Questions', 'faq' ),
						)
					),
				),
			),
			array(
				'category'    => 'Release Notes',
				'description' => 'What shipped in every release, including breaking changes.',
				'tree'        => array(
					$this->node(
						'Release Notes',
						'release',
						array(
							$this->node( 'Version 3.0', 'release', array( $this->node( 'Breaking Changes', 'release' ) ) ),
							$this->node( 'Version 2.5', 'release' ),
							$this->node( 'Version 2.0', 'release' ),
							$this->node( 'Version 1.5', 'release' ),
							$this->node( 'Version 1.0', 'release' ),
						)
					),
				),
			),
			array(
				'category'    => 'Configuration',
				'description' => 'Every setting, config flag, and environment variable, explained.',
				'tree'        => array(
					$this->node(
						'Configuration Overview',
						'config',
						array(
							$this->node( 'General Settings', 'config' ),
							$this->node( 'Theme & Branding', 'config' ),
							$this->node( 'Search Configuration', 'config', array( $this->node( 'Tuning Field Weights', 'config' ) ) ),
							$this->node( 'Advanced Configuration Flags', 'config' ),
							$this->node( 'Environment Variables', 'config' ),
							$this->node( 'Multi-language Settings', 'config' ),
						)
					),
				),
			),
			array(
				'category'    => 'Advanced Usage',
				'description' => 'Hooks, custom integrations, and performance tuning for power users.',
				'tree'        => array(
					$this->node(
						'Advanced Usage Overview',
						'advanced',
						array(
							$this->node(
								'Custom Hooks & Filters',
								'advanced',
								array( $this->node( 'Extending the Rendering Pipeline', 'advanced', array( $this->node( 'Overriding a Template Partial', 'advanced' ) ) ) )
							),
							$this->node( 'Building Custom Integrations', 'advanced' ),
							$this->node( 'Performance Tuning', 'advanced' ),
							$this->node( 'Multisite Considerations', 'advanced' ),
						)
					),
				),
			),
		);
	}

	/**
	 * Shorthand node-array constructor for {@see self::structure()}.
	 *
	 * @param list<array<string, mixed>> $children Child nodes, if any.
	 * @return array<string, mixed>
	 */
	private function node( string $title, string $archetype, array $children = array() ): array {
		return array(
			'title'     => $title,
			'archetype' => $archetype,
			'children'  => $children,
		);
	}

	// ---------------------------------------------------------------------
	// Content assembly
	// ---------------------------------------------------------------------

	private function excerpt( string $archetype, string $title ): string {
		$excerpts = array(
			'overview'     => 'A tour of %s: what it covers, and where to go next.',
			'guide'        => 'A practical, step-by-step walkthrough of %s.',
			'api'          => 'Endpoint reference, parameters, and examples for %s.',
			'auth'         => 'How authentication and authorization work for %s.',
			'webhook'      => 'Everything you need to receive and verify %s events.',
			'troubleshoot' => 'Diagnose and resolve issues related to %s.',
			'faq'          => 'Answers to common questions about %s.',
			'release'      => 'What changed in %s.',
			'config'       => 'Configuration options and defaults for %s.',
			'advanced'     => 'Advanced techniques for %s, for experienced users.',
		);

		$template = $excerpts[ $archetype ] ?? 'Documentation for %s.';

		return sprintf( $template, $title );
	}

	private function difficulty( string $archetype ): string {
		$map = array(
			'overview'     => 'beginner',
			'guide'        => 'beginner',
			'faq'          => 'beginner',
			'release'      => 'beginner',
			'troubleshoot' => 'intermediate',
			'config'       => 'intermediate',
			'api'          => 'intermediate',
			'auth'         => 'intermediate',
			'webhook'      => 'advanced',
			'advanced'     => 'advanced',
		);

		return $map[ $archetype ] ?? 'beginner';
	}

	private function keywords( string $archetype, string $title ): string {
		$extra = array(
			'auth'    => 'login, sso, oauth, api key',
			'webhook' => 'events, callback, notification',
			'api'     => 'rest, endpoint, json',
			'config'  => 'settings, options, environment',
		);

		$slug_words = str_replace( array( '-', '_', '.' ), ' ', sanitize_title( $title ) );

		return trim( $slug_words . ( isset( $extra[ $archetype ] ) ? ', ' . $extra[ $archetype ] : '' ), ', ' );
	}

	/**
	 * Dispatch to the archetype-specific body builder.
	 */
	private function body( string $archetype, string $title ): string {
		$method = 'body_' . $archetype;

		if ( ! method_exists( $this, $method ) ) {
			return $this->body_guide( $title );
		}

		return (string) $this->{$method}( $title );
	}

	private function pick( string ...$variants ): string {
		return $variants[ wp_rand( 0, count( $variants ) - 1 ) ];
	}

	private function body_overview( string $title ): string {
		$intro = $this->pick(
			"<p>This section is the starting point for {$title}. It's organized so you can read it start to finish, or jump straight to the page you need from the sidebar.</p>",
			"<p>Welcome to {$title}. The pages below walk through everything from first principles to the details you'll want once you're comfortable with the basics.</p>"
		);

		return $intro
			. $this->callout( 'info', 'What you\'ll find here', '<p>Each page in this section is self-contained — you can read them in order, or search for exactly what you need using the search bar (Ctrl/Cmd+K).</p>' )
			. '<h2>In this section</h2>'
			. '<ul><li>Step-by-step guides written for real workflows, not toy examples.</li><li>Copy-pasteable code samples in PHP and JavaScript.</li><li>Cross-links to related API reference pages.</li></ul>'
			. '<h2>Before you begin</h2>'
			. $this->callout( 'warning', 'Prerequisites', '<p>You will need an active KMD Docs Pro installation and, for API examples, a valid API key. See the Authentication section if you don\'t have one yet.</p>' );
	}

	private function body_guide( string $title ): string {
		$intro = $this->pick(
			"<p>This guide walks through {$title} from start to finish. It assumes you have a working installation and administrator access.</p>",
			"<p>Follow these steps to complete {$title}. Each step builds on the last, so it's best to work through them in order the first time.</p>"
		);

		return $intro
			. '<h2>Overview</h2>'
			. "<p>{$title} typically takes a few minutes. You don't need to change anything else in your setup first — the steps below are self-contained.</p>"
			. '<h2>Steps</h2>'
			. $this->steps(
				array(
					array(
						'title' => 'Open the relevant screen',
						'body'  => 'Navigate to the Documentation menu in your WordPress admin sidebar.',
					),
					array(
						'title' => 'Make your change',
						'body'  => 'Update the fields described below, saving your progress as you go.',
					),
					array(
						'title' => 'Verify the result',
						'body'  => 'Reload the reader frontend and confirm the change is visible.',
					),
				)
			)
			. $this->callout( 'success', 'Tip', '<p>You can always come back and adjust these settings later — nothing here is permanent.</p>' )
			. '<h3>Quick reference</h3>'
			. $this->table(
				array( 'Setting', 'Default', 'Notes' ),
				array(
					array( 'Enabled', 'Yes', 'Can be toggled per environment.' ),
					array( 'Scope', 'Site-wide', 'Applies to every document.' ),
				)
			);
	}

	private function body_api( string $title ): string {
		$path   = '/' . sanitize_title( str_replace( array( 'API', 'a ', 'A ' ), '', $title ) );
		$method = str_contains( strtolower( $title ), 'create' ) ? 'POST'
			: ( str_contains( strtolower( $title ), 'update' ) ? 'PUT'
			: ( str_contains( strtolower( $title ), 'delete' ) ? 'DELETE' : 'GET' ) );

		return "<p>{$title} is part of the <code>kmd-docs-pro/v1</code> REST namespace. All requests must include a valid bearer token unless the resource is explicitly public.</p>"
			. $this->api_block( $method, $path, 'Bearer token', '<p>Returns a JSON object describing the result of the operation.</p>' )
			. '<h3>Request parameters</h3>'
			. $this->table(
				array( 'Parameter', 'Type', 'Required', 'Description' ),
				array(
					array( '<code>id</code>', 'integer', 'Depends on route', 'Unique identifier for the resource.' ),
					array( '<code>page</code>', 'integer', 'No', 'Page number for paginated results (default 1).' ),
					array( '<code>per_page</code>', 'integer', 'No', 'Results per page, maximum 100 (default 20).' ),
				)
			)
			. '<h3>Example request</h3>'
			. $this->codegroup(
				array(
					array(
						'lang'  => 'php',
						'label' => 'PHP',
						'code'  => $this->php_request_snippet( $path, $method ),
					),
					array(
						'lang'  => 'js',
						'label' => 'JavaScript',
						'code'  => $this->js_request_snippet( $path, $method ),
					),
				)
			)
			. '<h3>Example response</h3>'
			. $this->code( 'json', '200 OK', $this->json_response_snippet() )
			. $this->callout( 'warning', 'Rate limits', '<p>This endpoint is subject to the standard rate limit described in Rate Limits &amp; Errors. Exceeding it returns a <code>429</code> response.</p>' );
	}

	private function body_auth( string $title ): string {
		return "<p>{$title} controls how a client proves its identity before calling the API. Read this page fully before wiring up a production integration.</p>"
			. $this->callout( 'danger', 'Keep credentials secret', '<p>Never expose an API key or client secret in frontend JavaScript, a public repository, or a support ticket.</p>' )
			. '<h2>How it works</h2>'
			. '<p>Every authenticated request must include an <code>Authorization</code> header. The server validates the credential, resolves it to a WordPress user, and applies that user\'s capabilities to the request — the same permission model documented in REST_API.md.</p>'
			. '<h3>Example</h3>'
			. $this->codegroup(
				array(
					array(
						'lang'  => 'php',
						'label' => 'PHP',
						'code'  => $this->php_auth_snippet(),
					),
					array(
						'lang'  => 'js',
						'label' => 'JavaScript',
						'code'  => $this->js_auth_snippet(),
					),
				)
			)
			. '<h3>Scopes</h3>'
			. $this->table(
				array( 'Scope', 'Grants' ),
				array(
					array( '<code>docs:read</code>', 'List and read published documents.' ),
					array( '<code>docs:write</code>', 'Create, update, and delete documents.' ),
					array( '<code>docs:admin</code>', 'Manage categories, settings, and reindexing.' ),
				)
			)
			. $this->accordion(
				array(
					array(
						'title' => 'What happens if my token expires mid-request?',
						'body'  => '<p>The API returns a <code>401</code> response with an error code you can check for and use to trigger a refresh.</p>',
					),
					array(
						'title' => 'Can I use the same key from multiple servers?',
						'body'  => '<p>Yes — a key is not bound to an IP address, but we recommend one key per integration so you can revoke access independently.</p>',
					),
				)
			);
	}

	private function body_webhook( string $title ): string {
		return "<p>{$title} lets your application react to changes in KMD Docs Pro in real time instead of polling the API.</p>"
			. $this->api_block( 'POST', '/your-endpoint', 'Signed request', '<p>KMD Docs Pro sends a signed <code>POST</code> request to the URL you configure whenever a subscribed event occurs.</p>' )
			. '<h3>Payload example</h3>'
			. $this->code( 'json', 'Payload', $this->json_webhook_snippet() )
			. '<h2>Verifying signatures</h2>'
			. '<p>Every webhook request includes an <code>X-KMD-Signature</code> header. Always verify it before trusting the payload.</p>'
			. $this->codegroup(
				array(
					array(
						'lang'  => 'php',
						'label' => 'PHP',
						'code'  => $this->php_webhook_verify_snippet(),
					),
					array(
						'lang'  => 'js',
						'label' => 'JavaScript',
						'code'  => $this->js_webhook_verify_snippet(),
					),
				)
			)
			. $this->callout( 'info', 'Retries', '<p>A failed delivery (any non-2xx response) is retried with exponential backoff up to 5 times before being marked as failed.</p>' );
	}

	private function body_troubleshoot( string $title ): string {
		return $this->callout( 'warning', 'Symptom', "<p>You're seeing an issue related to: {$title}.</p>" )
			. '<h2>Possible causes</h2>'
			. '<ul><li>An outdated PHP or WordPress version.</li><li>A caching layer serving a stale page.</li><li>A conflicting plugin or theme override.</li></ul>'
			. '<h2>Solutions</h2>'
			. $this->accordion(
				array(
					array(
						'title' => 'Clear all caches',
						'body'  => '<p>Clear any object cache, page cache, and CDN cache, then reload the page in a private browsing window.</p>',
					),
					array(
						'title' => 'Disable other plugins temporarily',
						'body'  => '<p>Deactivate other plugins one at a time to isolate a conflict, then reactivate them once the cause is confirmed.</p>',
					),
					array(
						'title' => 'Check the debug log',
						'body'  => '<p>Enable <code>WP_DEBUG_LOG</code> and reproduce the issue, then inspect <code>wp-content/debug.log</code> for a stack trace.</p>',
					),
				)
			)
			. $this->callout( 'success', 'Still stuck?', '<p>See Getting Support for how to open a ticket with the information our team needs to help quickly.</p>' );
	}

	private function body_faq( string $title ): string {
		return "<p>Short, direct answers related to {$title}. Use search (Ctrl/Cmd+K) if you don't see your question below.</p>"
			. $this->accordion(
				array(
					array(
						'title' => "Is this covered under {$title}?",
						'body'  => '<p>In most cases, yes — see the specific pages linked from this section for exact details.</p>',
					),
					array(
						'title' => 'Where can I get more help?',
						'body'  => '<p>Check Troubleshooting first; if that doesn\'t resolve it, use the support channel linked in Getting Support.</p>',
					),
					array(
						'title' => 'Does this apply to older versions?',
						'body'  => '<p>Behavior described here applies to the current release. Check Release Notes for version-specific changes.</p>',
					),
				)
			);
	}

	private function body_release( string $title ): string {
		$is_overview = ! str_starts_with( $title, 'Version' ) && 'Breaking Changes' !== $title;

		if ( $is_overview ) {
			return '<p>A running log of what changed in every release, newest first. Subscribe to the Webhooks section if you\'d like to be notified programmatically.</p>'
				. $this->timeline(
					array(
						array(
							'date'  => '2026-06-01',
							'title' => 'Version 3.0',
							'body'  => '<p>Major release: intelligent search engine and the demo content importer.</p>',
						),
						array(
							'date'  => '2026-02-14',
							'title' => 'Version 2.5',
							'body'  => '<p>Reader frontend redesign with a three-column layout and dark mode.</p>',
						),
						array(
							'date'  => '2025-10-03',
							'title' => 'Version 2.0',
							'body'  => '<p>Documentation Engine: custom post type, taxonomies, and the REST API.</p>',
						),
					)
				);
		}

		return $this->badge( 'new', 'Latest' )
			. "<p>Release notes for {$title}.</p>"
			. '<h2>New features</h2>'
			. '<ul><li>Instant search with keyboard navigation and result highlighting.</li><li>One-click demo content generation for local testing.</li></ul>'
			. '<h2>Improvements</h2>'
			. '<ul><li>Faster document tree caching.</li><li>Better contrast in dark mode code blocks.</li></ul>'
			. '<h2>Bug fixes</h2>'
			. '<ul><li>Fixed an issue where the table of contents could show a stale heading after an edit.</li></ul>'
			. $this->callout( 'warning', 'Breaking changes', '<p>See the Breaking Changes page linked below before upgrading a production site.</p>' );
	}

	private function body_config( string $title ): string {
		return "<p>{$title} covers the options available and their default values. Most sites never need to change these.</p>"
			. $this->table(
				array( 'Key', 'Default', 'Description' ),
				array(
					array( '<code>brand_color</code>', '<em>(theme accent)</em>', 'Overrides the reader\'s accent color.' ),
					array( '<code>delete_data_on_uninstall</code>', '<code>false</code>', 'Whether uninstalling removes stored data.' ),
				)
			)
			. '<h3>Example</h3>'
			. $this->tabs(
				array(
					array(
						'title' => 'Development',
						'body'  => $this->code( 'php', 'wp-config.php', $this->php_config_snippet( 'true' ) ),
					),
					array(
						'title' => 'Production',
						'body'  => $this->code( 'php', 'wp-config.php', $this->php_config_snippet( 'false' ) ),
					),
				)
			)
			. $this->callout( 'info', 'Tip', '<p>Configuration set this way overrides the admin UI value, which is useful for keeping environments in sync.</p>' );
	}

	private function body_advanced( string $title ): string {
		return $this->callout( 'warning', 'Advanced topic', "<p>{$title} assumes familiarity with the plugin's architecture (see ARCHITECTURE.md) and comfort editing PHP.</p>" )
			. '<h2>Example</h2>'
			. $this->code( 'php', 'functions.php', $this->php_hook_snippet() )
			. '<h3>Usage levels</h3>'
			. $this->tabs(
				array(
					array(
						'title' => 'Basic',
						'body'  => '<p>Use the documented filters and actions listed in HOOKS_REFERENCE.md — no core files need to change.</p>',
					),
					array(
						'title' => 'Advanced',
						'body'  => '<p>Extend a service via the DI container for full control — see the Container cheat-sheet in AI_MEMORY.md.</p>',
					),
				)
			)
			. $this->table(
				array( 'Approach', 'Risk', 'Upgrade safety' ),
				array(
					array( 'Hooks/filters', 'Low', 'High — hooks are a stable public contract.' ),
					array( 'Container overrides', 'Medium', 'High, if you bind against the documented interface.' ),
				)
			);
	}

	// ---------------------------------------------------------------------
	// Shortcode / markup builders
	// ---------------------------------------------------------------------

	private function callout( string $type, string $title, string $body ): string {
		return sprintf( '[kmd_callout type="%s" title="%s"]%s[/kmd_callout]', $type, esc_attr( $title ), $body );
	}

	private function code( string $lang, string $label, string $code ): string {
		return sprintf( "[kmd_code lang=\"%s\" label=\"%s\"]\n%s\n[/kmd_code]", $lang, esc_attr( $label ), $code );
	}

	/**
	 * @param list<array{lang: string, label: string, code: string}> $blocks Code blocks, one per tab.
	 */
	private function codegroup( array $blocks ): string {
		$inner = '';

		foreach ( $blocks as $block ) {
			$inner .= $this->code( $block['lang'], $block['label'], $block['code'] );
		}

		return '[kmd_codegroup]' . $inner . '[/kmd_codegroup]';
	}

	private function api_block( string $method, string $path, string $auth, string $body ): string {
		return sprintf( '[kmd_api method="%s" path="%s" auth="%s"]%s[/kmd_api]', $method, esc_attr( $path ), esc_attr( $auth ), $body );
	}

	/**
	 * @param list<array{title: string, body: string}> $items Step definitions.
	 */
	private function steps( array $items ): string {
		$inner = '';

		foreach ( $items as $item ) {
			$inner .= sprintf( '[kmd_step title="%s"]<p>%s</p>[/kmd_step]', esc_attr( $item['title'] ), $item['body'] );
		}

		return '[kmd_steps]' . $inner . '[/kmd_steps]';
	}

	/**
	 * @param list<array{title: string, body: string}> $items Question/answer pairs.
	 */
	private function accordion( array $items ): string {
		$inner = '';

		foreach ( $items as $item ) {
			$inner .= sprintf( '[kmd_accordion_item title="%s"]%s[/kmd_accordion_item]', esc_attr( $item['title'] ), $item['body'] );
		}

		return '[kmd_accordion]' . $inner . '[/kmd_accordion]';
	}

	/**
	 * @param list<array{date: string, title: string, body: string}> $items Timeline entries.
	 */
	private function timeline( array $items ): string {
		$inner = '';

		foreach ( $items as $item ) {
			$inner .= sprintf( '[kmd_timeline_item date="%s" title="%s"]%s[/kmd_timeline_item]', esc_attr( $item['date'] ), esc_attr( $item['title'] ), $item['body'] );
		}

		return '[kmd_timeline]' . $inner . '[/kmd_timeline]';
	}

	/**
	 * @param list<array{title: string, body: string}> $items Tab definitions.
	 */
	private function tabs( array $items ): string {
		$inner = '';

		foreach ( $items as $item ) {
			$inner .= sprintf( '[kmd_tab title="%s"]%s[/kmd_tab]', esc_attr( $item['title'] ), $item['body'] );
		}

		return '[kmd_tabs]' . $inner . '[/kmd_tabs]';
	}

	private function badge( string $type, string $label ): string {
		return sprintf( '[kmd_badge type="%s"]%s[/kmd_badge]', $type, esc_html( $label ) );
	}

	/**
	 * @param list<string>       $headers Column headers.
	 * @param list<list<string>> $rows    Row cells (already-safe HTML).
	 */
	private function table( array $headers, array $rows ): string {
		$head = '<tr>' . implode( '', array_map( static fn ( string $header ): string => '<th>' . esc_html( $header ) . '</th>', $headers ) ) . '</tr>';
		$body = '';

		foreach ( $rows as $row ) {
			$body .= '<tr>' . implode( '', array_map( static fn ( string $cell ): string => '<td>' . $cell . '</td>', $row ) ) . '</tr>';
		}

		return "<table><thead>{$head}</thead><tbody>{$body}</tbody></table>";
	}

	// ---------------------------------------------------------------------
	// Code snippets
	// ---------------------------------------------------------------------

	private function php_request_snippet( string $path, string $method ): string {
		$template = <<<'PHP'
<?php
$response = wp_remote_request(
	'https://example.com/wp-json/kmd-docs-pro/v1{{PATH}}',
	array(
		'method'  => '{{METHOD}}',
		'headers' => array(
			'Authorization' => 'Bearer ' . KMD_API_TOKEN,
			'Content-Type'  => 'application/json',
		),
	)
);

if ( is_wp_error( $response ) ) {
	error_log( $response->get_error_message() );
} else {
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
}
PHP;

		return strtr(
			$template,
			array(
				'{{PATH}}'   => $path,
				'{{METHOD}}' => $method,
			)
		);
	}

	private function js_request_snippet( string $path, string $method ): string {
		$template = <<<'JS'
const response = await fetch('https://example.com/wp-json/kmd-docs-pro/v1{{PATH}}', {
	method: '{{METHOD}}',
	headers: {
		Authorization: `Bearer ${apiToken}`,
		'Content-Type': 'application/json',
	},
});

if (!response.ok) {
	throw new Error(`Request failed: ${response.status}`);
}

const data = await response.json();
JS;

		return strtr(
			$template,
			array(
				'{{PATH}}'   => $path,
				'{{METHOD}}' => $method,
			)
		);
	}

	private function json_response_snippet(): string {
		return <<<'JSON'
{
	"id": 482,
	"title": "Example Document",
	"status": "publish",
	"permalink": "https://example.com/docs/example-document/",
	"reading_time": 4
}
JSON;
	}

	private function json_webhook_snippet(): string {
		return <<<'JSON'
{
	"event": "document.updated",
	"doc_id": 482,
	"timestamp": "2026-06-01T12:00:00Z",
	"changes": ["content", "category"]
}
JSON;
	}

	private function php_auth_snippet(): string {
		return <<<'PHP'
<?php
$headers = array(
	'Authorization' => 'Bearer ' . get_option( 'kmd_api_token' ),
);

$response = wp_remote_get(
	'https://example.com/wp-json/kmd-docs-pro/v1/documents',
	array( 'headers' => $headers )
);
PHP;
	}

	private function js_auth_snippet(): string {
		return <<<'JS'
const client = new KmdDocsClient({
	apiKey: process.env.KMD_API_KEY,
});

const documents = await client.documents.list({ perPage: 20 });
JS;
	}

	private function php_webhook_verify_snippet(): string {
		return <<<'PHP'
<?php
$payload   = file_get_contents( 'php://input' );
$signature = $_SERVER['HTTP_X_KMD_SIGNATURE'] ?? '';
$expected  = hash_hmac( 'sha256', $payload, KMD_WEBHOOK_SECRET );

if ( ! hash_equals( $expected, $signature ) ) {
	http_response_code( 401 );
	exit;
}
PHP;
	}

	private function js_webhook_verify_snippet(): string {
		return <<<'JS'
import { createHmac, timingSafeEqual } from 'node:crypto';

function isValidSignature(payload, signature, secret) {
	const expected = createHmac('sha256', secret).update(payload).digest('hex');
	return timingSafeEqual(Buffer.from(expected), Buffer.from(signature));
}
JS;
	}

	private function php_config_snippet( string $enabled ): string {
		$template = <<<'PHP'
<?php
define( 'KMD_DOCS_PRO_DEBUG', {{ENABLED}} );
PHP;

		return strtr( $template, array( '{{ENABLED}}' => $enabled ) );
	}

	private function php_hook_snippet(): string {
		return <<<'PHP'
<?php
add_filter(
	'kmd_docs_pro/render/single-kmd-doc',
	static function ( string $html, array $view_model ): string {
		// Inspect or adjust the rendered HTML before it is echoed.
		return $html;
	},
	10,
	2
);
PHP;
	}
}
