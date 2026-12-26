# AGENTS.md

## Critical: nothing from a local machine goes public

Treat everything on GitHub as public: PR and issue titles and bodies, comments, reviews, commit
messages, branch names, release notes, source, and docs. Editing a post doesn't remove the old text.

- **Never include** a real path from your machine (`/Users/...`, `/home/<name>/...`, `C:\...`,
  `file://...`, a worktree, or a temporary folder), a computer or login name (GitHub usernames are
  fine), a local site's name or URL (plain `localhost` is fine), or a link that only opens on one
  machine (`t3-thread://...`). This includes pasted commands, test output, and screenshots.
- **Write instead** a path inside the repository, or `/path/to/ran-turnstile-for-jetpack-forms` if it has to be absolute.
  To link to a file, use its full `https://github.com/...` address at a commit.
- **Check before you commit or post.** Search the exact text for your home folder, login name, and
  local site names, then run this on it:

    ```sh
    grep -nE '/Users/|/home/|file://|t3-thread:|Local( |%20)Sites|/private/tmp|/var/folders|[A-Za-z]:\\|\.local([^[:alnum:]_-]|$)'
    ```

    Don't go ahead until every match is gone or is a made-up example. Reviewers check the PR's title,
    body, comments, and commit messages as well as the diff.

- **If something is already public,** edit the post, or fix the file in a new commit. Never rewrite
  pushed history. Then tell the owner. Pass this rule on to every agent you brief.

## Project contract

This directory is the standalone **RAN Turnstile for Jetpack Forms** WordPress
plugin. Work within this plugin unless a task explicitly expands the scope. The
supported baseline is WordPress 6.5+ and PHP 8.0+.

The public upstream repository is:

`https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms`

Release Please runs on pushes to `main` and maintains a release PR from
Conventional Commits. Merging that PR creates the version tag and GitHub
Release only. It does not publish to WordPress.org or deploy the plugin to a
site. Read `RELEASE.md` and use the global `$release-please` skill before
changing or operating the release workflow.

## Workflow

Use local Dex state for non-trivial implementation plans when this directory is
initialized as its own repository. Keep `.dex` private and uncommitted.

Run the focused quality gates before handoff:

```sh
composer install --no-interaction
composer validate --strict
composer check
pnpm install --frozen-lockfile
pnpm check
node --check assets/turnstile.js
node --check scripts/make-pot.mjs
node scripts/make-pot.mjs
WP_TESTS_DIR=/path/to/wordpress-tests-lib composer run test:integration
sh scripts/build-release.sh
```

Do not commit `vendor/`, `node_modules/`, PHPUnit caches, `.dex`, editor files,
or other generated runtime state. Keep the tracked POT current when translatable
source changes.

The card styles in `assets/ran-turnstile-ui.css`, and the `.json` file beside it,
come from `@wordpress/ui`. Don't edit them. Run `pnpm run build:ui` and commit
both files. The ZIP leaves out the `.json` file.

The **Local testing keys** card is the real `CollapsibleCard` from `@wordpress/ui`.
Edit `src/ran-collapsible-card.js`, run `pnpm run build:card`, and commit the
`.js` and `.licenses.txt` files it writes to `assets/`. Don't edit those two.
`assets/ran-collapsible-card.css` is written by hand, for the `<details>` people get
if the script doesn't run. Other RAN plugins can copy these files, so keep this
plugin's names out of them.

`scripts/build-release.sh` builds from `release-contents.txt`,
validates the archive, refuses to overwrite an existing archive, and writes to
`dist/` unless an output directory is supplied.

## Quality profile and ownership

This repository uses the RAN `wordpress-plugin` quality profile.

- `rocketsarenostalgic/coding-standards` owns the organisation-wide PHP, WordPress Coding
  Standards, and PHPCompatibility ancestry. This repository continues to own
  its WordPress 6.5+ / PHP 8.0+ support range, source paths, text domain, global
  prefixes, and justified exceptions.
- `@rocketsarenostalgic/quality-config` owns shared WordPress ESLint, Prettier
  and CSS Stylelint ancestry. This repository owns lint and format exclusions,
  browser and Node globals, and the BEM element class-name exception used by
  its admin CSS. Generated `assets/ran-admin-shell.css` is excluded from frontend
  lint/format checks and remains protected by the immutable Composer parity gate.
  Generated `assets/ran-turnstile-ui.*` and the built collapsible card are excluded
  too, and `pnpm check` covers them.
  ESLint and Prettier cover the whole repository apart from the paths in
  `eslint.config.mjs` and `.prettierignore`; Stylelint covers CSS under `assets/`.
- `composer check` is the deterministic standards, PHP syntax, syntax-regression and static-analysis contract consumed
  by the shared baseline. WordPress integration PHPUnit remains repository-owned.
- `pnpm check` is the deterministic package-managed JavaScript/formatting quality
  contract consumed by the shared baseline. Node syntax checks, POT convergence,
  and Plugin Check remain specialist gates. Plugin Check runs through the shared
  `plugin-check.yml` at its `directory` level.
- Canonical release-archive creation and identity proof, the WordPress/Jetpack
  compatibility matrix, fresh-ZIP install/activation, and the accepted
  Cloudflare findings in `.github/plugin-check-exceptions.json` remain
  repository-owned and must not be removed or weakened by shared-quality work.

See [QUALITY.md](QUALITY.md) for what each check covers and how to set up the WordPress tests.

## Commits and releases

Use Conventional Commits with one coherent change per commit. `fix:` produces
a patch release, `feat:` produces a minor release, and `!` or a
`BREAKING CHANGE` footer produces a major release. Use types such as `docs:`,
`test:`, `build:`, `ci:`, or `chore:` when they accurately describe the work,
but do not assume they will suppress a release PR. Review Release Please's
generated version and changelog before merging.

The plugin header and runtime version constant in
`ran-turnstile-for-jetpack-forms.php`, the `readme.txt` stable tag, the POT
project version, and `CHANGELOG.md` must agree in a release. Release Please owns
those version updates through its tracked annotations; do not edit a generated
release PR's version files independently. Review the first and every subsequent
release PR against the checklist in `RELEASE.md` before merging it.

## External AI agent prohibition

Do not invoke, delegate work to, tag, enable, or otherwise use Blacksmith [code]smith,
`@codesmith-bot`, Blacksmith Autofix, Blacksmith CI Tuning, Blacksmith Testbox agents,
or any other Blacksmith AI/agent feature.

Blacksmith may be used only as infrastructure for ordinary GitHub Actions runners where
the repository workflow explicitly specifies a Blacksmith runner.

Do not click or trigger "Enable autofix", do not ask [code]smith to investigate or repair
CI, and do not call Blacksmith agent/MCP/CLI/API features that perform AI inference.

If CI fails, inspect GitHub Actions logs directly and diagnose/fix the failure yourself.

This prohibition is a cost-control requirement and must not be overridden by convenience,
CI failure, review comments, or suggestions from GitHub/Blacksmith UI.
