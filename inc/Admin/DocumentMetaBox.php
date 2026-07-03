<?php
/**
 * Document metadata meta box.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Services\DocumentService;
use WP_Post;

/**
 * Renders the "Documentation Details" meta box on the `kmd_doc` edit screen
 * and is the single save handler for every documentation metadata field
 * (Support: Icon, Featured, Reading Time, Estimated Difficulty, Last
 * Reviewed, Related Documents, Version, Visibility — PRODUCT_REQUIREMENTS).
 *
 * Field names here are shared with {@see DocumentColumns}' Quick Edit box, so
 * this one `save_post_kmd_doc` handler persists values submitted from either
 * surface — WordPress's inline-edit AJAX handler updates the same post and
 * fires the same hook as a full save (no second handler needed).
 *
 * This never calls {@see DocumentService::update()} (which would re-trigger
 * `wp_update_post()` and recurse back into `save_post`); it only ever writes
 * metadata via {@see DocumentService::save_meta_from_admin()}. Sort order and
 * hierarchy are already covered by WordPress core's built-in Page Attributes
 * box (the CPT supports `page-attributes`).
 */
final class DocumentMetaBox implements Bootable {

	private const NONCE_ACTION = 'document_meta';

	private const NONCE_FIELD = '_kmd_doc_meta_nonce';

	private DocumentService $documents;

	private DocumentRepository $repository;

	private Nonces $nonces;

	public function __construct( DocumentService $documents, DocumentRepository $repository, Nonces $nonces ) {
		$this->documents  = $documents;
		$this->repository = $repository;
		$this->nonces     = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'add_meta_boxes_' . Schema::POST_TYPE, array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . Schema::POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register the meta box.
	 *
	 * @internal `add_meta_boxes_{$post_type}` callback.
	 */
	public function add_meta_boxes(): void {
		add_meta_box(
			'kmd-doc-details',
			__( 'Documentation Details', 'kmd-docs-pro' ),
			array( $this, 'render' ),
			Schema::POST_TYPE,
			'side',
			'default'
		);
	}

	/**
	 * Render the meta box fields.
	 *
	 * @internal `add_meta_box()` render callback.
	 */
	public function render( WP_Post $post ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nonce_field() output is trusted, plugin-generated markup.
		echo $this->nonces->field( self::NONCE_ACTION, self::NONCE_FIELD );

		$icon          = (string) get_post_meta( $post->ID, Schema::META_ICON, true );
		$featured      = (bool) get_post_meta( $post->ID, Schema::META_FEATURED, true );
		$difficulty    = (string) get_post_meta( $post->ID, Schema::META_DIFFICULTY, true );
		$reading_time  = (int) get_post_meta( $post->ID, Schema::META_READING_TIME, true );
		$last_reviewed = (string) get_post_meta( $post->ID, Schema::META_LAST_REVIEWED, true );
		$related       = array_map( 'intval', (array) get_post_meta( $post->ID, Schema::META_RELATED, true ) );
		$version_group = (string) get_post_meta( $post->ID, Schema::META_VERSION_GROUP, true );
		$hidden        = (bool) get_post_meta( $post->ID, Schema::META_HIDDEN, true );
		$keywords      = (string) get_post_meta( $post->ID, Schema::META_KEYWORDS, true );
		$aliases       = (string) get_post_meta( $post->ID, Schema::META_ALIASES, true );

		?>
		<p>
			<label for="kmd_doc_icon"><?php esc_html_e( 'Icon', 'kmd-docs-pro' ); ?></label>
			<input type="text" id="kmd_doc_icon" name="kmd_doc_icon" class="widefat" value="<?php echo esc_attr( $icon ); ?>" />
			<span class="description"><?php esc_html_e( 'A sprite icon name shown next to this document in cards and navigation, e.g. "book", "code", "terminal", "server".', 'kmd-docs-pro' ); ?></span>
		</p>
		<p>
			<label>
				<input type="checkbox" name="kmd_doc_featured" value="1" <?php checked( $featured ); ?> />
				<?php esc_html_e( 'Featured', 'kmd-docs-pro' ); ?>
			</label>
		</p>
		<p>
			<label>
				<input type="checkbox" name="kmd_doc_hidden" value="1" <?php checked( $hidden ); ?> />
				<?php esc_html_e( 'Hide from navigation', 'kmd-docs-pro' ); ?>
			</label>
		</p>
		<p>
			<label for="kmd_doc_difficulty"><?php esc_html_e( 'Difficulty', 'kmd-docs-pro' ); ?></label>
			<select id="kmd_doc_difficulty" name="kmd_doc_difficulty" class="widefat">
				<option value=""><?php esc_html_e( '—', 'kmd-docs-pro' ); ?></option>
				<?php foreach ( Schema::DIFFICULTY_LEVELS as $level ) : ?>
					<option value="<?php echo esc_attr( $level ); ?>" <?php selected( $difficulty, $level ); ?>>
						<?php echo esc_html( ucfirst( $level ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="kmd_doc_reading_time"><?php esc_html_e( 'Reading time (minutes)', 'kmd-docs-pro' ); ?></label>
			<input type="number" min="0" id="kmd_doc_reading_time" name="kmd_doc_reading_time" class="widefat" value="<?php echo esc_attr( (string) $reading_time ); ?>" />
		</p>
		<p>
			<label for="kmd_doc_last_reviewed"><?php esc_html_e( 'Last reviewed', 'kmd-docs-pro' ); ?></label>
			<input type="date" id="kmd_doc_last_reviewed" name="kmd_doc_last_reviewed" class="widefat" value="<?php echo esc_attr( $last_reviewed ); ?>" />
		</p>
		<p>
			<label for="kmd_doc_version_group"><?php esc_html_e( 'Version group', 'kmd-docs-pro' ); ?></label>
			<input type="text" id="kmd_doc_version_group" name="kmd_doc_version_group" class="widefat" value="<?php echo esc_attr( $version_group ); ?>" />
		</p>
		<p>
			<label for="kmd_doc_keywords"><?php esc_html_e( 'Search keywords', 'kmd-docs-pro' ); ?></label>
			<input type="text" id="kmd_doc_keywords" name="kmd_doc_keywords" class="widefat" value="<?php echo esc_attr( $keywords ); ?>" placeholder="<?php esc_attr_e( 'comma, separated, terms', 'kmd-docs-pro' ); ?>" />
			<span class="description"><?php esc_html_e( 'Extra search terms not in the title or body (indexed at high weight).', 'kmd-docs-pro' ); ?></span>
		</p>
		<p>
			<label for="kmd_doc_aliases"><?php esc_html_e( 'Alternate titles', 'kmd-docs-pro' ); ?></label>
			<input type="text" id="kmd_doc_aliases" name="kmd_doc_aliases" class="widefat" value="<?php echo esc_attr( $aliases ); ?>" placeholder="<?php esc_attr_e( 'e.g. SSO, single sign-on', 'kmd-docs-pro' ); ?>" />
			<span class="description"><?php esc_html_e( 'Names this document might also be searched for.', 'kmd-docs-pro' ); ?></span>
		</p>
		<p>
			<label for="kmd_doc_related"><?php esc_html_e( 'Related documents', 'kmd-docs-pro' ); ?></label>
			<select id="kmd_doc_related" name="kmd_doc_related[]" class="widefat" multiple="multiple" size="5">
				<?php foreach ( $this->related_candidates( $post->ID ) as $candidate ) : ?>
					<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Both ternary branches are static strings. ?>
					<option value="<?php echo esc_attr( (string) $candidate->id() ); ?>" <?php echo in_array( $candidate->id(), $related, true ) ? 'selected="selected"' : ''; ?>>
						<?php echo esc_html( $candidate->title() ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Persist submitted metadata fields.
	 *
	 * @internal `save_post_{$post_type}` callback.
	 */
	public function save( int $post_id, WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( Schema::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified explicitly below via Nonces::verify().
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';

		if ( ! $this->nonces->verify( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		$raw = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above; fields sanitized by DocumentService.
		$post_data = wp_unslash( $_POST );

		foreach ( array( 'icon', 'difficulty', 'last_reviewed', 'version_group', 'keywords', 'aliases' ) as $field ) {
			$key = 'kmd_doc_' . $field;
			if ( isset( $post_data[ $key ] ) ) {
				$raw[ $field ] = $post_data[ $key ];
			}
		}

		$raw['featured'] = ! empty( $post_data['kmd_doc_featured'] );
		$raw['hidden']   = ! empty( $post_data['kmd_doc_hidden'] );

		if ( isset( $post_data['kmd_doc_reading_time'] ) ) {
			$raw['reading_time'] = $post_data['kmd_doc_reading_time'];
		}

		if ( isset( $post_data['kmd_doc_related'] ) ) {
			$raw['related_documents'] = (array) $post_data['kmd_doc_related'];
		}

		$this->documents->save_meta_from_admin( $post_id, $raw );
	}

	/**
	 * Other published documents eligible as "related", excluding the document itself.
	 *
	 * @return list<\KMD\DocsPro\Models\Document>
	 */
	private function related_candidates( int $exclude_id ): array {
		$result = $this->repository->query(
			array(
				'status'   => array( 'publish', 'draft', 'pending', 'private' ),
				'per_page' => 100,
				'orderby'  => 'title',
				'order'    => 'ASC',
			)
		);

		return array_values(
			array_filter(
				$result['items'],
				static fn ( $document ): bool => $document->id() !== $exclude_id
			)
		);
	}
}
