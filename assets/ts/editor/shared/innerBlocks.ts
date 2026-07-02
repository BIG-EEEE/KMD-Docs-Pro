/**
 * Shared save() output for every block whose body is InnerBlocks content
 * (9 of the 12 M5 blocks — everything except Badge, Divider, and Code,
 * which are leaf blocks with no nested content). `InnerBlocks.Content` is
 * the standard WordPress pattern for a dynamic block: it serializes the
 * child blocks' own markup into `post_content` between this block's open/
 * close comments, and does nothing else — {@see Block::render()}'s PHP
 * `$content` parameter receives that same markup already rendered by
 * WordPress core's own block-rendering pipeline.
 */

import { InnerBlocks } from '@wordpress/block-editor';
import { createElement } from '@wordpress/element';
import type { ReactNode } from 'react';

export function saveInnerBlocks(): ReactNode {
	return createElement( InnerBlocks.Content );
}
