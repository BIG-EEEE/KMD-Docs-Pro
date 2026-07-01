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

Only compiled output in `dist/` is shipped — never `node_modules/`.

## Policy
- New runtime deps require a decision entry in AI_MEMORY.md (Decisions Log) with justification.
- Prefer WordPress core APIs over adding a library.
- `composer audit` and `npm audit` run in CI (advisory) and are reviewed before release.
