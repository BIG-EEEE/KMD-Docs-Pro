/**
 * Editor entry point (ROADMAP.md M5). Every block module below calls
 * `registerBlockType()` at import time (the standard Gutenberg convention —
 * unlike `assets/ts/frontend/main.ts`'s `init()` aggregator, there is no
 * later "run" step; importing a block module IS registering it), so this
 * file is a pure side-effect aggregator. Order matters only in that a
 * container block referencing a child via `allowedBlocks` (Card Grid →
 * Card, Accordion → Accordion Item, Tabs → Tab, Code Group → Code) should
 * ideally have that child already registered — WordPress does not actually
 * require this (blocks referenced by name in `allowedBlocks` resolve lazily
 * against the registry, not at the moment `registerBlockType()` runs), but
 * the import order below still lists every leaf/child block before the
 * parent that restricts InnerBlocks to it, for readability.
 */

import './blocks/callout';
import './blocks/badge';
import './blocks/divider';
import './blocks/card';
import './blocks/card-grid';
import './blocks/accordion-item';
import './blocks/accordion';
import './blocks/tab';
import './blocks/tabs';
import './blocks/code';
import './blocks/code-group';
import './blocks/api-endpoint';
import './blocks/table-cell';
import './blocks/table-row';
import './blocks/table';
import './blocks/button';
