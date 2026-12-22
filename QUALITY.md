# PHP quality coverage

Issue #30 audit baseline: `66f555aaf866e43cb6fea116bf7729203a30cb03`.

PHPCS and PHPCBF share `phpcs.xml.dist`: every PHP file outside `vendor/` and
`node_modules/` uses the same RAN WordPress rules, PHP 8.0+ compatibility target, text domain and
global prefixes. The generated Admin Shell copy is checked by
its separate immutable-content contract; this slice changes neither its
locked package reference nor its generated content. No PHP-CS-Fixer is configured.

`composer check` runs standards, PHP syntax, `test:quality` and `analyze`. The syntax
runner discovers PHP recursively while pruning root `vendor/`, `node_modules/`
and `.git/`. It retains source, test and tool coverage. Its regression script
uses temporary fixtures and the real PHP parser to prove malformed-PHP failure,
safe handling of filenames with whitespace and shell metacharacters, exclusion
of dependency/Git files and rejection of an empty source selection. Injected
`find` and PHP failures prove that discovery and process errors reach the caller.
These fixtures never modify the repository source.

The PHPUnit bootstrap requires the WordPress test library and database.
`composer test` and `composer test:integration` are aliases for that same suite;
the required WordPress/Jetpack compatibility lane executes it on a single site and,
with `WP_MULTISITE=1`, on a network for each matrix entry. Neither alias belongs in the database-free `composer check` aggregate.
The new syntax regression suite is independently runnable with Bash and PHP.

The existing frontend checks, Node parser checks, POT convergence,
archive verification, fresh-ZIP installation and activation, WordPress/Jetpack
compatibility and Plugin Check remain required.

CI runs Plugin Check on the release ZIP through the shared
[Plugin Check workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check),
and fails on errors and warnings. `.github/plugin-check-exceptions.json` lists
the accepted Cloudflare findings and why each one is needed. `pnpm check` also
fails if one of those addresses changes.

## Static analysis and remaining acceptance

`composer analyze` is blocking PHPStan level 5 with an explicit PHP 8.0 target
and 512 MB limit. Its direct roots cover the plugin entrypoint, `uninstall.php`,
all PHP in `includes/`, including the shipped generated Admin Shell copy, and all PHP in
`tests/`, including the test configuration template. The immutable
Admin Shell parity gate remains separately required.
The required source-coverage test expands the actual release allowlist, lists
the maintained PHP in the repository, and requires every file to fall under a direct PHPStan path. Its
disposable negative fixture adds a root PHP file and
proves that the file is rejected until the analysis scope is updated. A new
file inside `includes/` or `tests/` is already covered by the recursive roots.

The locked WordPress 6.5-generation stubs supply symbols only. Analysis bootstrap
constants model the runtime-derived plugin paths and WordPress duration constant
without executing plugin hooks. The narrowly scoped `next_tag` stub restores the
`array|string|null` parameter documented and implemented by WordPress 6.5:
https://github.com/WordPress/wordpress-develop/blob/6.5/src/wp-includes/html-api/class-wp-html-tag-processor.php
The upstream generated stub omits the string shorthand used by this plugin. No
runtime workaround, ignored error or blanket baseline is introduced. Analyzer
bootstrap/stubs live only under tests and are excluded by the release allowlist.

Native integration, installed ZIP, frontend, generated POT and Plugin Check
remain required before acceptance. Static analysis does not replace WordPress
execution or the deferred owner-held interactive UI verification. Final exact-head
review/CI and formatter/exception evidence are recorded in issue #30.

## Formatter and exception acceptance

Class files are named after their class. The shared RANWordPress profile excludes
the two WordPress filename rules for the whole ruleset, so this repository adds
no filename exceptions of its own.

`PrefixAllGlobals` has these exceptions, all for names this plugin doesn't choose:

- `includes/generated/ran-admin-shell.php`: variables, because the generated view keeps its own prefix.
- `tests/bootstrap.php`, `tests/phpstan/bootstrap.php` and `tests/wp-tests-config.php.template`:
  constants that WordPress or its test library requires.

The ordinary `test:quality` gate also runs Python 3 controls against the actual
configured PHPCS/PHPCBF binaries: representative files from each first-party location reject formatting
defects, the canonical fixer repairs them and repeated passes are byte-stable.
No production source is mutated by these disposable-fixture tests. There is no
parallel PHP formatter to retire; WordPress/database tests remain native gates.

Maintained `tests/wp-tests-config.php.template` is explicitly included in syntax
and PHP-tokenized PHPCS/PHPCBF selection. Actual-command regressions introduce
malformed PHP and formatting defects in this template, and snapshot repeatability
includes its bytes. Its `$table_prefix` assignment has one narrow exception because
WordPress requires that configuration global; other template checks remain active.
