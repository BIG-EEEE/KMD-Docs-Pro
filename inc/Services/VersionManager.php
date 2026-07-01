<?php
/**
 * Version manager (foundation).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Services;

use KMD\DocsPro\Models\DocVersion;
use KMD\DocsPro\Repositories\DocumentRepository;
use KMD\DocsPro\Repositories\DocVersionRepository;

/**
 * M2 "version-ready architecture" foundation (ROADMAP.md): captures an
 * immutable snapshot of a document's content and metadata into
 * `{prefix}kmd_docs_versions` and lists snapshots for a document.
 *
 * Restoring a snapshot, diffing versions, and the version-switcher UI are the
 * full Version Engine (ROADMAP.md M7) and are intentionally out of scope
 * here — this class only ever appends, matching
 * {@see DocVersionRepository}'s create/read-only contract.
 */
final class VersionManager {

	private DocVersionRepository $versions;

	private DocumentRepository $documents;

	public function __construct( DocVersionRepository $versions, DocumentRepository $documents ) {
		$this->versions  = $versions;
		$this->documents = $documents;
	}

	/**
	 * Snapshot a document's current state as a new version.
	 *
	 * @param int    $doc_id     Document to snapshot.
	 * @param string $label      Human-readable label (e.g. "v2.0"); '' is allowed.
	 * @param int    $created_by User ID performing the snapshot (0 for system/CLI).
	 */
	public function snapshot( int $doc_id, string $label = '', int $created_by = 0 ): ?DocVersion {
		$document = $this->documents->find( $doc_id );

		if ( null === $document ) {
			return null;
		}

		$meta = array(
			'title'         => $document->title(),
			'excerpt'       => $document->excerpt(),
			'icon'          => $document->icon(),
			'featured'      => $document->is_featured(),
			'difficulty'    => $document->difficulty(),
			'reading_time'  => $document->reading_time(),
			'last_reviewed' => $document->last_reviewed(),
			'version_group' => $document->version_group(),
		);

		$id = $this->versions->create( $doc_id, $label, $document->content(), $meta, $created_by );

		$version = $this->versions->find( $id );

		/**
		 * Fires after a document version snapshot has been created.
		 *
		 * @param int             $doc_id  Document post ID.
		 * @param DocVersion|null $version The created version snapshot.
		 */
		do_action( 'kmd_docs_pro/version/created', $doc_id, $version );

		return $version;
	}

	/**
	 * All version snapshots for a document, newest first.
	 *
	 * @return list<DocVersion>
	 */
	public function list_for( int $doc_id ): array {
		return $this->versions->for_document( $doc_id );
	}
}
