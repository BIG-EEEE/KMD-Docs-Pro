<?php
/**
 * Document list-screen enhancements.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Services\DocumentService;
use WP_Query;

/**
 * `edit.php?post_type=kmd_doc` list-screen enhancements: custom columns,
 * sortable columns, a category filter dropdown, a "Featured" bulk action, and
 * the Quick Edit foundation fields (PRODUCT_REQUIREMENTS Admin section).
 *
 * Quick Edit fields render here but are not yet pre-filled by JavaScript on
 * open (no admin bundle exists yet — see BUILD_PIPELINE.md); that wiring
 * ships with the M6 admin bundle (documented in KNOWN_LIMITATIONS.md). Saving
 * — from either Quick Edit or the full edit screen — is handled centrally by
 * {@see DocumentMetaBox::save()}, which shares field names with this class's
 * Quick Edit box.
 */
final class DocumentColumns implements Bootable {

	private DocumentService $documents;

	public function __construct( DocumentService $documents ) {
		$this->documents = $documents;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_filter( 'manage_edit-' . Schema::POST_TYPE . '_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . Schema::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-' . Schema::POST_TYPE . '_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'restrict_manage_posts', array( $this, 'category_filter_dropdown' ) );
		add_action( 'pre_get_posts', array( $this, 'apply_admin_query_filters' ) );
		add_filter( 'bulk_actions-edit-' . Schema::POST_TYPE, array( $this, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . Schema::POST_TYPE, array( $this, 'handle_bulk_actions' ), 10, 3 );
		add_action( 'quick_edit_custom_box', array( $this, 'quick_edit_fields' ), 10, 2 );
	}

	/**
	 * Add custom columns to the documents list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function columns( array $columns ): array {
		$inserted = array(
			'kmd_icon'          => __( 'Icon', 'kmd-docs-pro' ),
			'kmd_category'      => __( 'Category', 'kmd-docs-pro' ),
			'kmd_order'         => __( 'Order', 'kmd-docs-pro' ),
			'kmd_featured'      => __( 'Featured', 'kmd-docs-pro' ),
			'kmd_difficulty'    => __( 'Difficulty', 'kmd-docs-pro' ),
			'kmd_reading_time'  => __( 'Reading Time', 'kmd-docs-pro' ),
			'kmd_last_reviewed' => __( 'Last Reviewed', 'kmd-docs-pro' ),
		);

		$position = array_key_exists( 'title', $columns ) ? 1 : 0;

		return array_slice( $columns, 0, $position, true )
			+ $inserted
			+ array_slice( $columns, $position, null, true );
	}

	/**
	 * Render a custom column's value for a row.
	 */
	public function render_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'kmd_icon':
				$icon = (string) get_post_meta( $post_id, Schema::META_ICON, true );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $icon is escaped via esc_attr(); the rest is a static string.
				echo '' !== $icon ? '<span class="dashicons ' . esc_attr( $icon ) . '"></span>' : '&#8212;';
				break;

			case 'kmd_category':
				$terms = get_the_terms( $post_id, Schema::CATEGORY_TAXONOMY );
				if ( is_array( $terms ) && array() !== $terms ) {
					echo esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
				} else {
					echo '&#8212;';
				}
				break;

			case 'kmd_order':
				$order = get_post_field( 'menu_order', $post_id );
				echo esc_html( is_scalar( $order ) ? (string) $order : '0' );
				break;

			case 'kmd_featured':
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Both branches are static HTML entities.
				echo get_post_meta( $post_id, Schema::META_FEATURED, true ) ? '&#9733;' : '&#8212;';
				break;

			case 'kmd_difficulty':
				$difficulty = (string) get_post_meta( $post_id, Schema::META_DIFFICULTY, true );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The escaped branch uses esc_html(); the other is a static entity.
				echo '' !== $difficulty ? esc_html( ucfirst( $difficulty ) ) : '&#8212;';
				break;

			case 'kmd_reading_time':
				$minutes = (int) get_post_meta( $post_id, Schema::META_READING_TIME, true );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The escaped branch uses esc_html(); the other is a static entity.
				echo $minutes > 0
					/* translators: %d: number of minutes. */
					? esc_html( sprintf( _n( '%d min', '%d min', $minutes, 'kmd-docs-pro' ), $minutes ) )
					: '&#8212;';
				break;

			case 'kmd_last_reviewed':
				$reviewed = (string) get_post_meta( $post_id, Schema::META_LAST_REVIEWED, true );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The escaped branch uses esc_html(); the other is a static entity.
				echo '' !== $reviewed ? esc_html( $reviewed ) : '&#8212;';
				break;
		}
	}

	/**
	 * Declare which custom columns are sortable.
	 *
	 * @param array<string, string> $columns Existing sortable columns.
	 * @return array<string, string>
	 */
	public function sortable_columns( array $columns ): array {
		$columns['kmd_order']         = 'menu_order';
		$columns['kmd_featured']      = 'kmd_featured';
		$columns['kmd_difficulty']    = 'kmd_difficulty';
		$columns['kmd_reading_time']  = 'kmd_reading_time';
		$columns['kmd_last_reviewed'] = 'kmd_last_reviewed';

		return $columns;
	}

	/**
	 * Render the category filter dropdown above the list table.
	 */
	public function category_filter_dropdown( string $post_type ): void {
		if ( Schema::POST_TYPE !== $post_type ) {
			return;
		}

		wp_dropdown_categories(
			array(
				'taxonomy'        => Schema::CATEGORY_TAXONOMY,
				'name'            => 'kmd_doc_category',
				'show_option_all' => __( 'All Categories', 'kmd-docs-pro' ),
				'hide_empty'      => false,
				'hierarchical'    => true,
				'value_field'     => 'term_id',
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter, not a state change.
				'selected'        => isset( $_GET['kmd_doc_category'] ) ? absint( $_GET['kmd_doc_category'] ) : 0,
			)
		);
	}

	/**
	 * Apply sortable-column and category-filter query vars on the admin list screen.
	 */
	public function apply_admin_query_filters( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || Schema::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$meta_sortable = array( 'kmd_featured', 'kmd_difficulty', 'kmd_reading_time', 'kmd_last_reviewed' );
		$orderby       = $query->get( 'orderby' );

		if ( in_array( $orderby, $meta_sortable, true ) ) {
			$meta_keys = array(
				'kmd_featured'      => Schema::META_FEATURED,
				'kmd_difficulty'    => Schema::META_DIFFICULTY,
				'kmd_reading_time'  => Schema::META_READING_TIME,
				'kmd_last_reviewed' => Schema::META_LAST_REVIEWED,
			);

			$query->set( 'meta_key', $meta_keys[ $orderby ] );
			$query->set( 'orderby', 'kmd_reading_time' === $orderby ? 'meta_value_num' : 'meta_value' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter, not a state change.
		$category = isset( $_GET['kmd_doc_category'] ) ? absint( $_GET['kmd_doc_category'] ) : 0;

		if ( $category > 0 ) {
			$query->set(
				'tax_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded, indexed admin-screen filter.
				array(
					array(
						'taxonomy' => Schema::CATEGORY_TAXONOMY,
						'field'    => 'term_id',
						'terms'    => $category,
					),
				)
			);
		}
	}

	/**
	 * Add the "Feature"/"Unfeature" bulk actions.
	 *
	 * @param array<string, string> $actions Existing bulk actions.
	 * @return array<string, string>
	 */
	public function bulk_actions( array $actions ): array {
		$actions['kmd_feature']   = __( 'Mark as Featured', 'kmd-docs-pro' );
		$actions['kmd_unfeature'] = __( 'Remove Featured', 'kmd-docs-pro' );

		return $actions;
	}

	/**
	 * Handle the "Feature"/"Unfeature" bulk actions.
	 *
	 * WordPress core verifies the bulk-action nonce before this filter runs.
	 *
	 * @param list<int> $post_ids Selected post IDs.
	 */
	public function handle_bulk_actions( string $redirect_to, string $action, array $post_ids ): string {
		if ( ! in_array( $action, array( 'kmd_feature', 'kmd_unfeature' ), true ) ) {
			return $redirect_to;
		}

		if ( ! current_user_can( Capabilities::EDIT_DOCS ) ) {
			return $redirect_to;
		}

		foreach ( $post_ids as $post_id ) {
			$this->documents->save_meta_from_admin( (int) $post_id, array( 'featured' => 'kmd_feature' === $action ) );
		}

		return add_query_arg( 'kmd_docs_pro_featured', count( $post_ids ), $redirect_to );
	}

	/**
	 * Render the Quick Edit box fields (foundation — see class docblock).
	 */
	public function quick_edit_fields( string $column_name, string $post_type ): void {
		if ( Schema::POST_TYPE !== $post_type || 'kmd_icon' !== $column_name ) {
			return;
		}
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label>
					<span class="title"><?php esc_html_e( 'Icon', 'kmd-docs-pro' ); ?></span>
					<span class="input-text-wrap">
						<input type="text" name="kmd_doc_icon" class="widefat" value="" />
					</span>
				</label>
				<label class="alignleft">
					<input type="checkbox" name="kmd_doc_featured" value="1" />
					<span class="checkbox-title"><?php esc_html_e( 'Featured', 'kmd-docs-pro' ); ?></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Difficulty', 'kmd-docs-pro' ); ?></span>
					<select name="kmd_doc_difficulty">
						<option value=""><?php esc_html_e( '—', 'kmd-docs-pro' ); ?></option>
						<?php foreach ( Schema::DIFFICULTY_LEVELS as $level ) : ?>
							<option value="<?php echo esc_attr( $level ); ?>"><?php echo esc_html( ucfirst( $level ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
		</fieldset>
		<?php
	}
}
