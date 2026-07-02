# DEPENDENCIES.md

Philosophy: **minimal runtime dependencies.** Ship as little third-party code as possible; keep the plugin light and auditable.

## Runtime (PHP) — shipped in the zip
| Package | Why | Notes |
|---|---|---|
| `psr/container` | PSR-11 interface for the DI container | interface only, tiny |

That's it for runtime. Everything else is our own code or WordPress core APIs.

## Dev (PHP)
| Package | Purpose |
|---|---|
| `wp-coding-standards/wpcs` | WordPress sniffs |
| `phpcompatibility/phpcompatibility-wp` | PHP version compat sniffs |
| `dealerdirect/phpcodesniffer-composer-installer` | wires PHPCS standards |
| `phpstan/phpstan` + `szepeviktor/phpstan-wordpress` | static analysis w/ WP stubs |
| `phpunit/phpunit` + `yoast/phpunit-polyfills` | testing |
| `brain/monkey` | unit-test WP function mocking |

## Frontend bundled dependency (compiled into `dist/`, shipped)
| Package | Why | Notes |
|---|---|---|
| `prismjs` | Syntax highlighting for `[kmd_code]`/`[kmd_codegroup]` blocks (M3) | WordPress core has no highlighting capability of its own; self-hosted via the Vite bundle (`assets/ts/frontend/highlight.ts`), never loaded from a CDN. See AI_MEMORY.md D-024. Only the languages actually used by the theme are imported, not the full language set. |

## Frontend (build-time only, NOT shipped as node_modules)
| Package | Purpose |
|---|---|
| `vite` | build/bundling |
| `typescript` | typed JS |
| `sass` | SCSS compilation |
| `postcss` + `autoprefixer` | vendor prefixing |
| `eslint` (+ TS plugin, import, prettier config) | JS/TS lint |
| `stylelint` (+ scss config, order) | CSS lint |
| `@wordpress/*` (blocks/eslint) | Gutenberg block build |
| `husky`, `lint-staged`, `commitlint` | git hooks / commit rules |
| `@types/prismjs` | type declarations for `prismjs` (dev-only, not shipped) |

Only compiled output in `dist/` is shipped — never `node_modules/`. `prismjs`
is a `package.json` `dependencies` entry (not `devDependencies`) because its
code is imported into and compiled as part of the shipped `dist/js/frontend.*.js`
bundle, unlike the build-time-only tools above.

## Policy
- New runtime deps require a decision entry in AI_MEMORY.md (Decisions Log) with justification.
- Prefer WordPress core APIs over adding a library.
- `composer audit` and `npm audit` run in CI (advisory) and are reviewed before release.
