<?php
/**
 * Template repository.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Templates;

/**
 * Holds every registered {@see TemplateManifest} — one built-in manifest
 * today ("KMD Docs Pro → Onboarding" registers `StarterDocumentationManifest`
 * in {@see \KMD\DocsPro\Core\Providers\OnboardingProvider}), but the shape
 * supports more: a future template pack is just another `register()` call,
 * with no remote marketplace or download step (M12 brief: "local starter
 * templates only, architecture must support future expansion").
 */
final class TemplateRepository {

	/**
	 * @var array<string, TemplateManifest>
	 */
	private array $manifests = array();

	public function register( TemplateManifest $manifest ): void {
		$this->manifests[ $manifest->id() ] = $manifest;
	}

	/**
	 * @return list<TemplateManifest>
	 */
	public function all(): array {
		return array_values( $this->manifests );
	}

	public function find( string $id ): ?TemplateManifest {
		return $this->manifests[ $id ] ?? null;
	}
}
