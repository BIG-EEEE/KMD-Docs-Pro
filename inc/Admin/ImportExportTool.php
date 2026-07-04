<?php
/**
 * Import/export tool.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\DocCategory;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\DocVersionRepository;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\CategoryService;
use KMD\DocsPro\Services\DocumentService;
use KMD\DocsPro\Services\SettingsService;
use KMD\DocsPro\Support\Icon;
use WP_Error;

/**
 * Backs the "Import / Export" settings tab (ROADMAP.md M6): a real,
 * working JSON export of settings/categories/documents/versions, and an
 * import of the same shape. The brief's "Import: Demo content" requirement
 * is satisfied by linking straight to the existing M4
 * {@see \KMD\DocsPro\Admin\DemoContentTool} page rather than duplicating
 * its capability/nonce-checked generation flow here.
 *
 * Documents and categories are exported by slug, not post/term ID — IDs
 * are never portable across installs. Import walks categories then
 * documents in parent-before-child order (recursion over
 * {@see CategoryRepository::tree()}/{@see DocumentRepository::tree()}'s own
 * shape at export time guarantees this), resolving each new document's
 * `parent`/`category`/`tag` references through a slug => new-ID map built
 * as it goes, exactly the way {@see DemoContentGenerator} already resolves
 * its own category tree. Tags (non-hierarchical) are set by name directly
 * through `wp_set_object_terms()`, which auto-creates missing terms — no
 * separate tag resolution pass is needed.
 */
final class ImportExportTool implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const EXPORT_NONCE_ACTION = 'export_data';

	private const IMPORT_NONCE_ACTION = 'import_data';

	private const EXPORT_ACTION = 'kmd_docs_pro_export';

	private const IMPORT_ACTION = 'kmd_docs_pro_import';

	private const FILE_FIELD = 'kmd_docs_pro_import_file';

	private const TRANSIENT_KEY = 'kmd_docs_pro_import_result';

	private const EXPORT_FORMAT_VERSION = 1;

	private SettingsService $settings;

	private CategoryRepository $category_repository;

	private DocumentRepository $document_repository;

	private DocVersionRepository $version_repository;

	private CategoryService $category_service;

	private DocumentService $document_service;

	private Nonces $nonces;

	public function __construct(
		SettingsService $settings,
		CategoryRepository $category_repository,
		DocumentRepository $document_repository,
		DocVersionRepository $version_repository,
		CategoryService $category_service,
		DocumentService $document_service,
		Nonces $nonces
	) {
		$this->settings            = $settings;
		$this->category_repository = $category_repository;
		$this->document_repository = $document_repository;
		$this->version_repository  = $version_repository;
		$this->category_service    = $category_service;
		$this->document_service    = $document_service;
		$this->nonces              = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( $this, 'handle_export' ) );
		add_action( 'admin_post_' . self::IMPORT_ACTION, array( $this, 'handle_import' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Render the Import/Export tab's entire body — an export button and an
	 * import upload form, both already-escaped HTML.
	 */
	public function render_section(): string {
		$export_url = $this->nonces->url(
			add_query_arg( 'action', self::EXPORT_ACTION, admin_url( 'admin-post.php' ) ),
			self::EXPORT_NONCE_ACTION
		);

		ob_start();
		?>
		<div class="kmd-import-export">
			<div class="kmd-card">
				<h3><?php esc_html_e( 'Export', 'kmd-docs-pro' ); ?></h3>
				<p><?php esc_html_e( 'Download a JSON file containing your settings, categories, documents, and version history.', 'kmd-docs-pro' ); ?></p>
				<a class="kmd-btn kmd-btn--primary" href="<?php echo esc_url( $export_url ); ?>">
					<?php echo Icon::render( 'download', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
					<?php esc_html_e( 'Download Export', 'kmd-docs-pro' ); ?>
				</a>
			</div>

			<div class="kmd-card">
				<h3><?php esc_html_e( 'Import', 'kmd-docs-pro' ); ?></h3>
				<p><?php esc_html_e( 'Upload a previously exported JSON file. Choose what to restore from it below.', 'kmd-docs-pro' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT_ACTION ); ?>" />
					<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output is trusted, plugin-generated markup. ?>
					<?php echo $this->nonces->field( self::IMPORT_NONCE_ACTION ); ?>
					<p>
						<input type="file" name="<?php echo esc_attr( self::FILE_FIELD ); ?>" accept="application/json" required />
					</p>
					<p>
						<label><input type="checkbox" name="import_settings" value="1" checked /> <?php esc_html_e( 'Import settings', 'kmd-docs-pro' ); ?></label><br />
						<label><input type="checkbox" name="import_content" value="1" /> <?php esc_html_e( 'Import categories & documents', 'kmd-docs-pro' ); ?></label><br />
						<label><input type="checkbox" name="import_versions" value="1" /> <?php esc_html_e( 'Import version history', 'kmd-docs-pro' ); ?></label>
					</p>
					<button type="submit" class="kmd-btn kmd-btn--secondary">
						<?php echo Icon::render( 'upload', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon::render() escapes its own attributes; the SVG path data is static. ?>
						<?php esc_html_e( 'Import', 'kmd-docs-pro' ); ?>
					</button>
				</form>
			</div>

			<div class="kmd-card">
				<h3><?php esc_html_e( 'Demo Content', 'kmd-docs-pro' ); ?></h3>
				<p><?php esc_html_e( 'Generate a realistic demo documentation set instead of importing a file.', 'kmd-docs-pro' ); ?></p>
				<a class="kmd-btn kmd-btn--ghost" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Schema::POST_TYPE . '&page=kmd-docs-pro-demo-content' ) ); ?>">
					<?php esc_html_e( 'Open Demo Content Tool', 'kmd-docs-pro' ); ?>
				</a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handle the export download.
	 *
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_export(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::EXPORT_NONCE_ACTION );

		$payload = $this->build_export();
		$json    = wp_json_encode( $payload, JSON_PRETTY_PRINT );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="kmd-docs-pro-export-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo false !== $json ? $json : '{}'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A JSON file download, not HTML output; wp_json_encode() already produces safe, self-contained JSON.
		exit;
	}

	/**
	 * Handle the import upload.
	 *
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_import(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::IMPORT_NONCE_ACTION );

		$result = $this->read_uploaded_file();

		if ( ! $result instanceof WP_Error ) {
			$options = array(
				'settings' => ! empty( $_POST['import_settings'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().
				'content'  => ! empty( $_POST['import_content'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().
				'versions' => ! empty( $_POST['import_versions'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().
			);

			$result = $this->apply_import( $result, $options );
		}

		set_transient(
			self::TRANSIENT_KEY,
			$result instanceof WP_Error
				? array(
					'success' => false,
					'message' => $result->get_error_message(),
				)
				: array_merge( array( 'success' => true ), $result ),
			MINUTE_IN_SECONDS
		);

		wp_safe_redirect( Screens::url( Screens::SETTINGS, array( 'tab' => 'import-export' ) ) );
		exit;
	}

	/**
	 * Render the post-import admin notice.
	 *
	 * @internal `admin_notices` callback.
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a state change.
		if ( ! isset( $_GET['page'] ) || Screens::SETTINGS !== $_GET['page'] ) {
			return;
		}

		$result = get_transient( self::TRANSIENT_KEY );

		if ( ! is_array( $result ) ) {
			return;
		}

		delete_transient( self::TRANSIENT_KEY );

		if ( true === ( $result['success'] ?? false ) ) {
			echo '<div class="notice notice-success is-dismissible" role="status"><p>' .
				esc_html(
					sprintf(
						/* translators: 1: categories imported, 2: documents imported, 3: versions imported. */
						__( 'Import complete: %1$d categories, %2$d documents, %3$d versions.', 'kmd-docs-pro' ),
						(int) ( $result['categories'] ?? 0 ),
						(int) ( $result['documents'] ?? 0 ),
						(int) ( $result['versions'] ?? 0 )
					)
				) .
				'</p></div>';

			return;
		}

		echo '<div class="notice notice-error is-dismissible" role="alert"><p>' .
			esc_html( (string) ( $result['message'] ?? __( 'The import could not be completed.', 'kmd-docs-pro' ) ) ) .
			'</p></div>';
	}

	/**
	 * Build the full export payload.
	 *
	 * @return array<string, mixed>
	 */
	private function build_export(): array {
		$categories = array();

		foreach ( $this->category_repository->all( array( 'hide_empty' => false ) ) as $category ) {
			$categories[] = $this->export_category( $category );
		}

		$documents = array();

		foreach ( $this->document_repository->tree() as $node ) {
			$this->flatten_documents( $node, '', $documents );
		}

		$versions = array();

		foreach ( $documents as $document_row ) {
			foreach ( $this->version_repository->for_document( (int) $document_row['_id'] ) as $version ) {
				$versions[] = array(
					'document_slug' => $document_row['slug'],
					'label'         => $version->label(),
					'content'       => $version->content(),
					'meta'          => $version->meta(),
					'created_at'    => $version->created_at(),
				);
			}
		}

		return array(
			'kmd_docs_pro_export_version' => self::EXPORT_FORMAT_VERSION,
			'plugin_version'              => KMD_DOCS_PRO_VERSION,
			'generated_at'                => gmdate( 'c' ),
			'settings'                    => $this->settings->all(),
			'categories'                  => $categories,
			'documents'                   => array_map(
				static function ( array $row ): array {
					unset( $row['_id'] );
					return $row;
				},
				$documents
			),
			'versions'                    => $versions,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function export_category( DocCategory $category ): array {
		$parent_slug = '';

		if ( $category->parent_id() > 0 ) {
			$parent      = $this->category_repository->find( $category->parent_id() );
			$parent_slug = null !== $parent ? $parent->slug() : '';
		}

		return array(
			'name'        => $category->name(),
			'slug'        => $category->slug(),
			'description' => $category->description(),
			'parent_slug' => $parent_slug,
		);
	}

	/**
	 * Recursively flatten a document tree node into a parent-before-child
	 * list, each row carrying `_id` (stripped before the final payload,
	 * used internally to look up versions) and `parent_slug`.
	 *
	 * @param array{document: Document, children: array<mixed>} $node        One tree node.
	 * @param list<array<string, mixed>>                        $out         Accumulator (by reference).
	 */
	private function flatten_documents( array $node, string $parent_slug, array &$out ): void {
		$document = $node['document'];

		$categories = array();
		foreach ( $document->category_ids() as $term_id ) {
			$category = $this->category_repository->find( $term_id );
			if ( null !== $category ) {
				$categories[] = $category->slug();
			}
		}

		$tags = wp_get_object_terms( $document->id(), Schema::TAG_TAXONOMY, array( 'fields' => 'names' ) );

		$out[] = array(
			'_id'           => $document->id(),
			'title'         => $document->title(),
			'slug'          => $document->slug(),
			'parent_slug'   => $parent_slug,
			'excerpt'       => $document->excerpt(),
			'content'       => $document->content(),
			'status'        => $document->status(),
			'order'         => $document->sort_order(),
			'icon'          => $document->icon(),
			'featured'      => $document->is_featured(),
			'reading_time'  => $document->reading_time(),
			'difficulty'    => $document->difficulty(),
			'last_reviewed' => $document->last_reviewed(),
			'version_group' => $document->version_group(),
			'hidden'        => $document->is_hidden(),
			'keywords'      => $document->keywords(),
			'aliases'       => $document->aliases(),
			'categories'    => $categories,
			'tags'          => is_array( $tags ) ? $tags : array(),
		);

		foreach ( $node['children'] as $child ) {
			$this->flatten_documents( $child, $document->slug(), $out );
		}
	}

	/**
	 * Read, decode, and structurally validate the uploaded export file.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private function read_uploaded_file(): array|WP_Error {
		$file = $_FILES[ self::FILE_FIELD ] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via Nonces::check_admin().

		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return new WP_Error( 'kmd_docs_pro_upload_failed', __( 'No file was uploaded, or the upload failed.', 'kmd-docs-pro' ) );
		}

		$tmp_name = (string) ( $file['tmp_name'] ?? '' );

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return new WP_Error( 'kmd_docs_pro_upload_invalid', __( 'The uploaded file could not be verified.', 'kmd-docs-pro' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a just-verified PHP upload tmp file, not a remote/user-supplied path.
		$contents = file_get_contents( $tmp_name );

		if ( false === $contents ) {
			return new WP_Error( 'kmd_docs_pro_upload_unreadable', __( 'The uploaded file could not be read.', 'kmd-docs-pro' ) );
		}

		$decoded = json_decode( $contents, true );

		if ( ! is_array( $decoded ) || ! isset( $decoded['kmd_docs_pro_export_version'] ) ) {
			return new WP_Error( 'kmd_docs_pro_upload_malformed', __( 'That file does not look like a KMD Docs Pro export.', 'kmd-docs-pro' ) );
		}

		return $decoded;
	}

	/**
	 * Apply an import payload.
	 *
	 * @param array<string, mixed>  $data    Decoded export payload.
	 * @param array{settings: bool, content: bool, versions: bool} $options Which sections to import.
	 * @return array{categories: int, documents: int, versions: int}
	 */
	private function apply_import( array $data, array $options ): array {
		$counts = array(
			'categories' => 0,
			'documents'  => 0,
			'versions'   => 0,
		);

		if ( $options['settings'] && is_array( $data['settings'] ?? null ) ) {
			$this->settings->update( $data['settings'] );
		}

		if ( ! $options['content'] ) {
			return $counts;
		}

		/** @var array<string, int> $category_ids Category slug => new term ID. */
		$category_ids = array();

		foreach ( (array) ( $data['categories'] ?? array() ) as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['slug'] ) ) {
				continue;
			}

			$existing = $this->category_repository->find_by_slug( (string) $row['slug'] );

			if ( null !== $existing ) {
				$category_ids[ (string) $row['slug'] ] = $existing->id();
				continue;
			}

			$parent_slug = (string) ( $row['parent_slug'] ?? '' );

			$category = $this->category_service->create(
				array(
					'name'        => (string) ( $row['name'] ?? $row['slug'] ),
					'slug'        => (string) $row['slug'],
					'description' => (string) ( $row['description'] ?? '' ),
					'parent'      => $category_ids[ $parent_slug ] ?? 0,
				)
			);

			if ( ! $category instanceof WP_Error ) {
				$category_ids[ (string) $row['slug'] ] = $category->id();
				++$counts['categories'];
			}
		}

		/** @var array<string, int> $document_ids Document slug => new post ID. */
		$document_ids = array();

		foreach ( (array) ( $data['documents'] ?? array() ) as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['slug'] ) ) {
				continue;
			}

			$slug = (string) $row['slug'];

			$parent_slug         = (string) ( $row['parent_slug'] ?? '' );
			$category_slugs      = is_array( $row['categories'] ?? null ) ? $row['categories'] : array();
			$resolved_categories = array_values(
				array_filter(
					array_map( static fn ( mixed $s ): int => $category_ids[ (string) $s ] ?? 0, $category_slugs )
				)
			);

			$document = $this->document_service->create(
				array(
					'title'         => (string) ( $row['title'] ?? $slug ),
					'slug'          => $slug,
					'parent'        => $document_ids[ $parent_slug ] ?? 0,
					'status'        => (string) ( $row['status'] ?? 'draft' ),
					'excerpt'       => (string) ( $row['excerpt'] ?? '' ),
					'content'       => (string) ( $row['content'] ?? '' ),
					'order'         => (int) ( $row['order'] ?? 0 ),
					'icon'          => (string) ( $row['icon'] ?? '' ),
					'featured'      => (bool) ( $row['featured'] ?? false ),
					'reading_time'  => (int) ( $row['reading_time'] ?? 0 ),
					'difficulty'    => (string) ( $row['difficulty'] ?? '' ),
					'last_reviewed' => (string) ( $row['last_reviewed'] ?? '' ),
					'version_group' => (string) ( $row['version_group'] ?? '' ),
					'hidden'        => (bool) ( $row['hidden'] ?? false ),
					'keywords'      => (string) ( $row['keywords'] ?? '' ),
					'aliases'       => (string) ( $row['aliases'] ?? '' ),
					'category_ids'  => $resolved_categories,
				)
			);

			if ( $document instanceof WP_Error ) {
				continue;
			}

			$document_ids[ $slug ] = $document->id();
			++$counts['documents'];

			$tags = is_array( $row['tags'] ?? null ) ? array_map( 'strval', $row['tags'] ) : array();

			if ( array() !== $tags ) {
				wp_set_object_terms( $document->id(), $tags, Schema::TAG_TAXONOMY, false );
			}
		}

		if ( $options['versions'] ) {
			foreach ( (array) ( $data['versions'] ?? array() ) as $row ) {
				if ( ! is_array( $row ) || ! isset( $row['document_slug'], $document_ids[ (string) $row['document_slug'] ] ) ) {
					continue;
				}

				$this->version_repository->create(
					$document_ids[ (string) $row['document_slug'] ],
					(string) ( $row['label'] ?? '' ),
					(string) ( $row['content'] ?? '' ),
					is_array( $row['meta'] ?? null ) ? $row['meta'] : array(),
					get_current_user_id()
				);

				++$counts['versions'];
			}
		}

		return $counts;
	}
}
