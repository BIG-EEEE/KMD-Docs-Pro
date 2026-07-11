<?php
/**
 * Template manifest value object.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Templates;

/**
 * Describes one importable starter content pack — a name, a single category
 * to seed it under, and a flat list of document nodes. Immutable, pure data
 * (no persistence, no WordPress calls) so a future template pack is just
 * another manifest built the same way, never a bespoke importer.
 *
 * Each node's `key` is a stable identifier the manifest author assigns
 * (e.g. `getting-started`) — {@see TemplateImporter} stores it as
 * `_kmd_starter_template_node` post meta and checks for an existing match
 * before creating, which is what makes re-running an import idempotent
 * regardless of how many times the manifest itself changes wording.
 */
final class TemplateManifest {

	private string $id;

	private string $name;

	private string $description;

	private string $category_name;

	private string $category_description;

	/**
	 * @var list<array{key: string, title: string, icon: string, content: string}>
	 */
	private array $nodes;

	/**
	 * @param list<array{key: string, title: string, icon: string, content: string}> $nodes
	 */
	public function __construct(
		string $id,
		string $name,
		string $description,
		string $category_name,
		string $category_description,
		array $nodes
	) {
		$this->id                   = $id;
		$this->name                 = $name;
		$this->description          = $description;
		$this->category_name        = $category_name;
		$this->category_description = $category_description;
		$this->nodes                = $nodes;
	}

	public function id(): string {
		return $this->id;
	}

	public function name(): string {
		return $this->name;
	}

	public function description(): string {
		return $this->description;
	}

	public function category_name(): string {
		return $this->category_name;
	}

	public function category_description(): string {
		return $this->category_description;
	}

	/**
	 * @return list<array{key: string, title: string, icon: string, content: string}>
	 */
	public function nodes(): array {
		return $this->nodes;
	}
}
