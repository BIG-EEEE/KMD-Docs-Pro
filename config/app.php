<?php
/**
 * Application configuration.
 *
 * Returned array is namespaced under the `app` key by the configuration
 * manager, so values are read as `app.<key>` (e.g. `app.assets.entries.frontend`).
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

return array(
	'name'        => 'KMD Docs Pro',
	'slug'        => 'kmd-docs-pro',
	'text_domain' => 'kmd-docs-pro',

	/*
	 * Logical asset entries → Vite manifest source keys (see vite.config.js).
	 * The AssetService resolves these to hashed output files at enqueue time.
	 */
	'assets'      => array(
		'entries' => array(
			'frontend'       => 'assets/ts/frontend/main.ts',
			'admin'          => 'assets/ts/admin/main.ts',
			'editor'         => 'assets/ts/editor/main.ts',
			'frontend_style' => 'assets/scss/frontend/index.scss',
			'admin_style'    => 'assets/scss/admin/index.scss',
			'editor_style'   => 'assets/scss/editor/index.scss',
		),
	),

	/*
	 * REST API surface (contract lives in REST_API.md).
	 */
	'rest'        => array(
		'namespace' => 'kmd-docs-pro/v1',
	),
);
