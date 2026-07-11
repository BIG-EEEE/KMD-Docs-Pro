<?php
/**
 * Dashboard admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Core\Environment;
use KMD\DocsPro\Database\Schema;
use KMD\DocsPro\Models\Document;
use KMD\DocsPro\Repositories\CategoryRepository;
use KMD\DocsPro\Repositories\DocVersionRepository;
use KMD\DocsPro\Services\Analytics;
use KMD\DocsPro\Services\DocumentService;
use KMD\DocsPro\Services\Health;
use KMD\DocsPro\Services\SearchService;
use KMD\DocsPro\Support\ChangelogReader;

/**
 * "KMD Docs Pro" top-level Dashboard (ROADMAP.md M6): welcome panel, quick
 * actions, and real-data widgets — documentation/search/category/version
 * statistics, health status, system/environment/version information. Every
 * number here is a live read from an existing repository/service; nothing
 * is hardcoded or sample data.
 */
final class DashboardPage extends AbstractAdminPage {

	private DocumentService $documents;

	private CategoryRepository $categories;

	private DocVersionRepository $versions;

	private SearchService $search;

	private Health $health;

	private Analytics $analytics;

	private Environment $environment;

	private ChangelogReader $changelog;

	public function __construct(
		DocumentService $documents,
		CategoryRepository $categories,
		DocVersionRepository $versions,
		SearchService $search,
		Health $health,
		Analytics $analytics,
		Environment $environment,
		ChangelogReader $changelog
	) {
		$this->documents   = $documents;
		$this->categories  = $categories;
		$this->versions    = $versions;
		$this->search      = $search;
		$this->health      = $health;
		$this->analytics   = $analytics;
		$this->environment = $environment;
		$this->changelog   = $changelog;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header(
			'dashboard',
			__( 'KMD Docs Pro', 'kmd-docs-pro' ),
			__( 'An overview of your documentation, search, and system status.', 'kmd-docs-pro' )
		);

		$this->render_welcome_panel();
		$this->render_quick_actions();

		echo '<div class="kmd-grid kmd-grid--dashboard">';
		$this->render_documentation_stats();
		$this->render_search_stats();
		$this->render_category_overview();
		$this->render_version_overview();
		$this->render_health_status();
		$this->render_system_info();
		$this->render_useful_resources();
		echo '</div>';
	}

	private function render_welcome_panel(): void {
		$counts          = (array) wp_count_posts( Schema::POST_TYPE );
		$published_count = (int) ( $counts['publish'] ?? 0 );
		?>
		<div class="kmd-card kmd-card--welcome">
			<h2><?php esc_html_e( 'Welcome back', 'kmd-docs-pro' ); ?></h2>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of published documents. */
						_n( 'Your documentation site currently has %d published document.', 'Your documentation site currently has %d published documents.', $published_count, 'kmd-docs-pro' ),
						$published_count
					)
				);
				?>
			</p>
		</div>
		<?php
	}

	private function render_quick_actions(): void {
		$archive_link = get_post_type_archive_link( Schema::POST_TYPE );
		$archive_url  = is_string( $archive_link ) && '' !== $archive_link ? $archive_link : home_url( '/' );

		$actions = array(
			array(
				'label' => __( 'New Document', 'kmd-docs-pro' ),
				'icon'  => 'plus',
				'url'   => admin_url( 'post-new.php?post_type=' . Schema::POST_TYPE ),
			),
			array(
				'label' => __( 'Manage Categories', 'kmd-docs-pro' ),
				'icon'  => 'grid',
				'url'   => admin_url( 'edit-tags.php?taxonomy=' . Schema::CATEGORY_TAXONOMY . '&post_type=' . Schema::POST_TYPE ),
			),
			array(
				'label' => __( 'Settings', 'kmd-docs-pro' ),
				'icon'  => 'settings',
				'url'   => Screens::url( Screens::SETTINGS ),
			),
			array(
				'label' => __( 'Tools', 'kmd-docs-pro' ),
				'icon'  => 'tool',
				'url'   => Screens::url( Screens::TOOLS ),
			),
			array(
				'label' => __( 'System Health', 'kmd-docs-pro' ),
				'icon'  => 'activity',
				'url'   => Screens::url( Screens::HEALTH ),
			),
			array(
				'label' => __( 'Import Starter Content', 'kmd-docs-pro' ),
				'icon'  => 'download',
				'url'   => Screens::url( Screens::SETUP_WIZARD, array( 'step' => 'import' ) ),
			),
			array(
				'label' => __( 'View Frontend', 'kmd-docs-pro' ),
				'icon'  => 'external-link',
				'url'   => $archive_url,
			),
		);
		?>
		<div class="kmd-quick-actions">
			<?php foreach ( $actions as $action ) : ?>
				<a class="kmd-quick-action" href="<?php echo esc_url( (string) $action['url'] ); ?>">
					<?php echo $this->icon( (string) $action['icon'], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?>
					<span><?php echo esc_html( (string) $action['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function render_documentation_stats(): void {
		$counts     = (array) wp_count_posts( Schema::POST_TYPE );
		$published  = (int) ( $counts['publish'] ?? 0 );
		$drafts     = (int) ( $counts['draft'] ?? 0 );
		$categories = count( $this->categories->all( array( 'hide_empty' => false ) ) );
		$tags       = wp_count_terms(
			array(
				'taxonomy'   => Schema::TAG_TAXONOMY,
				'hide_empty' => false,
			)
		);

		$recent = $this->documents->list(
			array(
				'per_page' => 5,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		)['items'];

		$updated = $this->documents->list(
			array(
				'per_page' => 5,
				'orderby'  => 'modified',
				'order'    => 'DESC',
			)
		)['items'];
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'file-text' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Documentation', 'kmd-docs-pro' ); ?></h3>
			<ul class="kmd-stat-list">
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $published ); ?></span><span><?php esc_html_e( 'Published', 'kmd-docs-pro' ); ?></span></li>
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $drafts ); ?></span><span><?php esc_html_e( 'Drafts', 'kmd-docs-pro' ); ?></span></li>
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $categories ); ?></span><span><?php esc_html_e( 'Categories', 'kmd-docs-pro' ); ?></span></li>
				<li><span class="kmd-stat-list__value"><?php echo esc_html( is_int( $tags ) ? (string) $tags : '0' ); ?></span><span><?php esc_html_e( 'Tags', 'kmd-docs-pro' ); ?></span></li>
			</ul>
			<h4><?php esc_html_e( 'Recent documents', 'kmd-docs-pro' ); ?></h4>
			<?php $this->render_document_list( $recent ); ?>
			<h4><?php esc_html_e( 'Recently updated', 'kmd-docs-pro' ); ?></h4>
			<?php $this->render_document_list( $updated ); ?>
		</section>
		<?php
	}

	/**
	 * @param list<Document> $documents
	 */
	private function render_document_list( array $documents ): void {
		if ( array() === $documents ) {
			echo '<p class="kmd-empty-state kmd-empty-state--inline">' . esc_html__( 'No documents yet.', 'kmd-docs-pro' ) . '</p>';
			return;
		}

		echo '<ul class="kmd-mini-list">';
		foreach ( $documents as $document ) {
			printf(
				'<li><a href="%1$s">%2$s</a></li>',
				esc_url( (string) get_edit_post_link( $document->id(), '' ) ),
				esc_html( $document->title() )
			);
		}
		echo '</ul>';
	}

	private function render_search_stats(): void {
		$status         = $this->search->status();
		$searches_today = $this->analytics->searches_today();
		$failed_today   = $this->analytics->failed_searches_today();
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Search', 'kmd-docs-pro' ); ?></h3>
			<ul class="kmd-stat-list">
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $status['indexed_documents'] ); ?></span><span><?php esc_html_e( 'Indexed documents', 'kmd-docs-pro' ); ?></span></li>
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $status['indexed_rows'] ); ?></span><span><?php esc_html_e( 'Indexed terms', 'kmd-docs-pro' ); ?></span></li>
				<?php if ( null !== $searches_today ) : ?>
					<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $searches_today ); ?></span><span><?php esc_html_e( 'Searches today', 'kmd-docs-pro' ); ?></span></li>
				<?php endif; ?>
				<?php if ( null !== $failed_today ) : ?>
					<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $failed_today ); ?></span><span><?php esc_html_e( 'Failed searches today', 'kmd-docs-pro' ); ?></span></li>
				<?php endif; ?>
			</ul>
			<?php if ( ! $this->analytics->has_search_tracking() ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'Search-volume tracking is not connected yet. Hook kmd_docs_pro/analytics/searches_today to report it here.', 'kmd-docs-pro' ); ?></p>
			<?php endif; ?>
			<p>
				<?php if ( $status['up_to_date'] ) : ?>
					<span class="kmd-badge kmd-badge--success"><?php esc_html_e( 'Index up to date', 'kmd-docs-pro' ); ?></span>
				<?php else : ?>
					<span class="kmd-badge kmd-badge--warning"><?php esc_html_e( 'Index needs a rebuild', 'kmd-docs-pro' ); ?></span>
				<?php endif; ?>
			</p>
		</section>
		<?php
	}

	private function render_category_overview(): void {
		$popular = $this->analytics->popular_categories( 5 );
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Category Overview', 'kmd-docs-pro' ); ?></h3>
			<?php if ( array() === $popular ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'No categories with published documents yet.', 'kmd-docs-pro' ); ?></p>
			<?php else : ?>
				<ul class="kmd-mini-list kmd-mini-list--counts">
					<?php foreach ( $popular as $category ) : ?>
						<li>
							<span><?php echo esc_html( $category->name() ); ?></span>
							<span class="kmd-mini-list__count"><?php echo esc_html( (string) $category->count() ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_version_overview(): void {
		$total     = $this->versions->count_all();
		$versioned = $this->versions->count_versioned_documents();
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'layout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Version Overview', 'kmd-docs-pro' ); ?></h3>
			<ul class="kmd-stat-list">
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $total ); ?></span><span><?php esc_html_e( 'Snapshots', 'kmd-docs-pro' ); ?></span></li>
				<li><span class="kmd-stat-list__value"><?php echo esc_html( (string) $versioned ); ?></span><span><?php esc_html_e( 'Versioned documents', 'kmd-docs-pro' ); ?></span></li>
			</ul>
			<?php if ( 0 === $total ) : ?>
				<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'No version snapshots yet — the full version-restore UI arrives in a future milestone.', 'kmd-docs-pro' ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_health_status(): void {
		$results = $this->health->run();
		$overall = $this->health->overall_status();
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'activity' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Health Status', 'kmd-docs-pro' ); ?></h3>
			<p>
				<span class="kmd-badge kmd-badge--<?php echo esc_attr( Health::GOOD === $overall ? 'success' : ( Health::CRITICAL === $overall ? 'danger' : 'warning' ) ); ?>">
					<?php echo esc_html( ucfirst( $overall ) ); ?>
				</span>
			</p>
			<ul class="kmd-mini-list">
				<?php foreach ( $results as $result ) : ?>
					<li>
						<span class="kmd-badge kmd-badge--<?php echo esc_attr( Health::GOOD === $result['status'] ? 'success' : ( Health::CRITICAL === $result['status'] ? 'danger' : 'warning' ) ); ?>"><?php echo esc_html( ucfirst( $result['status'] ) ); ?></span>
						<span><?php echo esc_html( $result['label'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p><a href="<?php echo esc_url( Screens::url( Screens::HEALTH ) ); ?>"><?php esc_html_e( 'View full diagnostics', 'kmd-docs-pro' ); ?></a></p>
		</section>
		<?php
	}

	private function render_system_info(): void {
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'server' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'System Information', 'kmd-docs-pro' ); ?></h3>
			<ul class="kmd-mini-list kmd-mini-list--counts">
				<li><span><?php esc_html_e( 'Plugin version', 'kmd-docs-pro' ); ?></span><span class="kmd-mini-list__count"><?php echo esc_html( KMD_DOCS_PRO_VERSION ); ?></span></li>
				<li><span><?php esc_html_e( 'PHP version', 'kmd-docs-pro' ); ?></span><span class="kmd-mini-list__count"><?php echo esc_html( PHP_VERSION ); ?></span></li>
				<li><span><?php esc_html_e( 'WordPress version', 'kmd-docs-pro' ); ?></span><span class="kmd-mini-list__count"><?php echo esc_html( get_bloginfo( 'version' ) ); ?></span></li>
				<li><span><?php esc_html_e( 'Memory limit', 'kmd-docs-pro' ); ?></span><span class="kmd-mini-list__count"><?php echo esc_html( (string) ini_get( 'memory_limit' ) ); ?></span></li>
				<li><span><?php esc_html_e( 'Environment', 'kmd-docs-pro' ); ?></span><span class="kmd-mini-list__count"><?php echo esc_html( ucfirst( $this->environment->name() ) ); ?></span></li>
				<li><span><?php esc_html_e( 'Debug mode', 'kmd-docs-pro' ); ?></span><span class="kmd-mini-list__count"><?php echo esc_html( $this->environment->is_debug() ? __( 'On', 'kmd-docs-pro' ) : __( 'Off', 'kmd-docs-pro' ) ); ?></span></li>
			</ul>
		</section>
		<?php
	}

	/**
	 * Documentation links, the real "What's New" changelog excerpt, and two
	 * honest empty-state placeholders (Community, Roadmap) for content this
	 * plugin genuinely doesn't have yet (M12) — the same "real data or a
	 * clearly-labeled placeholder, never fake data" rule the Search/Analytics
	 * widgets above already follow.
	 */
	private function render_useful_resources(): void {
		$entry        = $this->changelog->latest();
		$archive_link = get_post_type_archive_link( Schema::POST_TYPE );
		$archive_url  = is_string( $archive_link ) && '' !== $archive_link ? $archive_link : home_url( '/' );
		?>
		<section class="kmd-card kmd-card--stat">
			<h3><?php echo $this->icon( 'external-link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::icon() escapes its own attribute. ?> <?php esc_html_e( 'Useful Resources', 'kmd-docs-pro' ); ?></h3>
			<ul class="kmd-mini-list">
				<li><a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'View your documentation site', 'kmd-docs-pro' ); ?></a></li>
				<li><a href="https://kwesimooredigital.com/kmd-docs-pro" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'KMD Docs Pro homepage', 'kmd-docs-pro' ); ?></a></li>
			</ul>
			<h4><?php esc_html_e( 'Latest Version', 'kmd-docs-pro' ); ?></h4>
			<p>
				<?php
				printf(
					/* translators: %s: plugin version. */
					esc_html__( 'You are running version %s.', 'kmd-docs-pro' ),
					esc_html( KMD_DOCS_PRO_VERSION )
				);
				?>
			</p>
			<?php if ( null !== $entry ) : ?>
				<h4><?php esc_html_e( 'Release Notes', 'kmd-docs-pro' ); ?></h4>
				<p><strong><?php echo esc_html( $entry['heading'] ); ?></strong><br /><?php echo esc_html( $entry['excerpt'] ); ?></p>
			<?php endif; ?>
			<h4><?php esc_html_e( 'Community', 'kmd-docs-pro' ); ?></h4>
			<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'A community space is not set up yet.', 'kmd-docs-pro' ); ?></p>
			<h4><?php esc_html_e( 'Roadmap', 'kmd-docs-pro' ); ?></h4>
			<p class="kmd-empty-state kmd-empty-state--inline"><?php esc_html_e( 'A public roadmap is not published yet.', 'kmd-docs-pro' ); ?></p>
		</section>
		<?php
	}
}
