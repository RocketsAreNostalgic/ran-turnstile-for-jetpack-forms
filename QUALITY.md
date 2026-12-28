# Quality checks

**RAN Turnstile for Jetpack Forms technical documentation** · Rockets Are Nostalgic

---

Run these checks before you open a pull request. CI runs the same ones.

## What you need

- Node.js 24.21.0 and pnpm 11.13.1.
- PHP 8.0 or newer, and Composer 2.
- WP-CLI 2.12.0, Python 3, and the `zip` and `unzip` commands.

```sh
composer install --no-interaction
pnpm install --frozen-lockfile
```

## Run the checks

```sh
composer validate --strict
composer check
pnpm check
node scripts/make-pot.mjs
sh scripts/build-release.sh
```

- `composer check` covers the shared page header, coding standards, PHP syntax, and PHPStan at level 5. It also tests the checks themselves, such as that every PHP file is included.
- `pnpm check` covers JavaScript, styles, formatting and the release workflows, and that the card styles and the built collapsible card are up to date. It also fails if one of the Cloudflare addresses accepted for Plugin Check changes.
- `pnpm run build:card` builds the collapsible card on the Settings tab. It turns `src/ran-collapsible-card.js` into `assets/ran-collapsible-card.js`, and lists the licenses of the packages inside it in `assets/ran-collapsible-card.licenses.txt`. Run it after changing the source or updating `@wordpress/ui`, and commit both files.
- The card uses WordPress's own React, `wp-compose` and `wp-primitives`, so the plugin doesn't ship second copies of code WordPress already has. It hardly makes the file smaller: 63,364 bytes instead of 63,524, because the card needs only one small function from `wp-compose` and the `SVG` and `Path` components from `wp-primitives`. Nearly all the rest is `@wordpress/ui` and the packages it needs, and WordPress 6.5 doesn't provide those. A new version of `@wordpress/ui` can only use what WordPress 6.5 has in these three scripts, so check the card there after an update.
- Nothing tests the collapsible card's script automatically. After changing or rebuilding it, open **Local testing keys** in a browser, and check that the keys are there and **Set up always pass** still works.
- `node scripts/make-pot.mjs` updates the translation template. CI fails if it's out of date, and it records line numbers, so run it after any PHP change and commit the result.
- `sh scripts/build-release.sh` builds the plugin ZIP in `dist/` and checks its contents and version. It fails if the ZIP has a Markdown or JSON file in it, because WordPress uses neither. It won't replace a ZIP that's already there.

`composer standards:fix` fixes most PHP formatting problems for you.

On macOS, `composer check` stops at the PHP syntax test, because Apple's `xargs` reports failures differently. The ZIP build runs it too, so it also stops. Run the remaining checks separately, and let CI build the ZIP:

```sh
python3 tests/standards-contract.py
python3 tests/phpstan-source-coverage.py
composer analyze
```

Every named function needs a docblock with types. The checks catch a missing one, but not a missing PHP `@return`, so look for that in review. Leave the parameters of hook callbacks without native types, and document them instead, because another plugin can pass something unexpected.

## WordPress tests

These need a MySQL server, and a database you can throw away:

```sh
bash scripts/install-wp-tests.sh wordpress_test root root 127.0.0.1 latest
WP_TESTS_DIR=/tmp/wordpress-tests-lib composer test:integration
```

To run them on a network, add `WP_MULTISITE=1`. They don't load Jetpack or contact Cloudflare, so try form changes on a real page too.

## Checks that run only in CI

- CI installs the ZIP on the oldest and newest supported WordPress, PHP and Jetpack versions, on a single site and then on a network. To run the network check yourself, use `scripts/check-multisite-install.sh` with a WordPress install you can throw away, because the script turns it into a network.
- [Plugin Check](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check) runs on the ZIP, and fails on errors and warnings. `.github/plugin-check-exceptions.json` lists each accepted finding and why it's accepted.

## Where next

- [Overview](README.md): what the plugin does, and how to install and use it.
- [Releases](RELEASE.md): how a version is built and published, and what to try by hand first.
