<?php
/**
 * Link audit admin page.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Admin;

use KMD\DocsPro\Security\Capabilities;
use KMD\DocsPro\Security\Nonces;
use KMD\DocsPro\Core\Contracts\Bootable;
use KMD\DocsPro\Services\LinkAuditService;
use KMD\DocsPro\Support\IconSprite;

/**
 * "KMD Docs Pro → Link Audit" (ROADMAP.md M8 "Broken Link Detector"): an
 * admin-triggered scan (same "action card" shape as the M6 Tools page)
 * over {@see LinkAuditService}, showing cached results until the next run.
 */
final class LinkAuditPage extends AbstractAdminPage implements Bootable {

	private const CAPABILITY = Capabilities::MANAGE_SETTINGS;

	private const NONCE_ACTION = 'run_link_audit';

	private const SCAN_ACTION = 'kmd_docs_pro_link_audit_scan';

	private LinkAuditService $audit;

	private Nonces $nonces;

	public function __construct( IconSprite $sprite, LinkAuditService $audit, Nonces $nonces ) {
		parent::__construct( $sprite );

		$this->audit  = $audit;
		$this->nonces = $nonces;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_post_' . self::SCAN_ACTION, array( $this, 'handle_scan' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function render_body(): void {
		$this->render_header( 'shield', __( 'Link Audit', 'kmd-docs-pro' ), __( 'Find broken internal links and missing media/download references.', 'kmd-docs-pro' ) );

		$scan_url = $this->nonces->url(
			add_query_arg( 'action', self::SCAN_ACTION, admin_url( 'admin-post.php' ) ),
			self::NONCE_ACTION
		);
		?>
		<div class="kmd-card">
			<a class="kmd-btn kmd-btn--primary" href="<?php echo esc_url( $scan_url ); ?>">
				<?php esc_html_e( 'Run Scan', 'kmd-docs-pro' ); ?>
			</a>
			<p class="description"><?php esc_html_e( 'Checks every published document\'s internal links and Media Framework shortcode attachment references. External links are not checked (see KNOWN_LIMITATIONS.md).', 'kmd-docs-pro' ); ?></p>
		</div>
		<?php

		$results = $this->audit->cached_results();

		if ( null === $results ) {
			echo '<div class="kmd-card"><p>' . esc_html__( 'No scan has run yet.', 'kmd-docs-pro' ) . '</p></div>';
			return;
		}

		$this->render_results( $results );
	}

	/**
	 * @param array<string, mixed> $results Shaped like {@see LinkAuditService::scan()}'s return value.
	 */
	private function render_results( array $results ): void {
		$broken_links       = is_array( $results['broken_links'] ?? null ) ? $results['broken_links'] : array();
		$broken_attachments = is_array( $results['broken_attachments'] ?? null ) ? $results['broken_attachments'] : array();
		?>
		<?php
		$scanned_timestamp = strtotime( (string) ( $results['scanned_at'] ?? '' ) );
		$scanned_display   = false !== $scanned_timestamp ? wp_date( 'Y-m-d H:i', $scanned_timestamp ) : false;
		$scanned_display   = false !== $scanned_display ? $scanned_display : '';
		?>
		<div class="kmd-card">
			<p>
				<?php
				printf(
					/* translators: 1: number of documents checked, 2: scan timestamp. */
					esc_html__( 'Last scan checked %1$d documents on %2$s.', 'kmd-docs-pro' ),
					(int) ( $results['checked'] ?? 0 ),
					esc_html( $scanned_display )
				);
				?>
			</p>

			<?php if ( array() === $broken_links && array() === $broken_attachments ) : ?>
				<p><strong><?php esc_html_e( 'No broken links or missing references found.', 'kmd-docs-pro' ); ?></strong></p>
			<?php endif; ?>

			<?php if ( array() !== $broken_links ) : ?>
				<h3><?php esc_html_e( 'Broken Internal Links', 'kmd-docs-pro' ); ?></h3>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Document', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Broken URL', 'kmd-docs-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $broken_links as $row ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( (string) ( $row['edit_link'] ?? '' ) ); ?>"><?php echo esc_html( (string) ( $row['doc_title'] ?? '' ) ); ?></a></td>
								<td><code><?php echo esc_html( (string) ( $row['url'] ?? '' ) ); ?></code></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<?php if ( array() !== $broken_attachments ) : ?>
				<h3><?php esc_html_e( 'Missing Media / Download References', 'kmd-docs-pro' ); ?></h3>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Document', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Shortcode', 'kmd-docs-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Missing Attachment ID', 'kmd-docs-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $broken_attachments as $row ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( (string) ( $row['edit_link'] ?? '' ) ); ?>"><?php echo esc_html( (string) ( $row['doc_title'] ?? '' ) ); ?></a></td>
								<td><code>[<?php echo esc_html( (string) ( $row['shortcode'] ?? '' ) ); ?>]</code></td>
								<td><?php echo esc_html( (string) ( $row['attachment_id'] ?? '' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @internal `admin_post_{action}` callback.
	 */
	public function handle_scan(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'kmd-docs-pro' ), '', array( 'response' => 403 ) );
		}

		$this->nonces->check_admin( self::NONCE_ACTION );

		$this->audit->scan();

		wp_safe_redirect( Screens::url( Screens::LINK_AUDIT ) );
		exit;
	}
}
