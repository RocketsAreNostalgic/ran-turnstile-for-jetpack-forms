# Releases

Release Please prepares each version from the commits on `main`. The shared [release workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/release/RELEASE_PROFILE_B.md) then publishes the exact ZIP that CI tested. Don't create tags or upload files by hand.

## Publish a version

1. Merge reviewed pull requests. After `Quality` passes on `main`, Release Please opens or updates a release pull request.
2. Work through [Before you merge a release](#before-you-merge-a-release), then merge the release pull request.
3. After `Quality` passes on `main` again, the ZIP and its checksum from that run are published on GitHub.
4. Check that the release has both files, and that its tag points to the merged commit. It can't be changed afterwards.

If a release is wrong, fix the cause and publish a new version. Never replace or rebuild an old one.

A release on GitHub doesn't update any website. To update one, upload the ZIP there.

## Before you merge a release

- [ ] `Quality` passed on the release pull request.
- [ ] The version and `CHANGELOG.md` are right, and `readme.txt` has an entry for the version.
- [ ] Every entry in `.github/plugin-check-exceptions.json` still applies.
- [ ] No real keys or tokens are in the code, screenshots or translation template.
- [ ] What `README.md` and `readme.txt` say about Cloudflare and Jetpack is still true.
- [ ] `wordpress-org/deployment.json` still has `enabled` set to `false`, unless you're turning on WordPress.org publishing on purpose.

Then try the plugin on a test site with Jetpack, using Cloudflare's test keys:

- [ ] With protection off, forms work as usual and have no Turnstile box.
- [ ] With protection on and the always-pass keys, a message is sent, and Jetpack saves it and sends its notification.
- [ ] With the always-fail keys, the message is refused, and the visitor is asked to try again.
- [ ] With Cloudflare unreachable, the message is refused, and the visitor is asked to try again.
- [ ] With two forms on one page, each has its own widget. After one is refused, only that form resets.
- [ ] **Always show the Turnstile widget** changes the forms, but not the health check.
- [ ] **Run health check** passes after **Set up always pass**, and fails after **Set up always fail**. Neither saves a response.
- [ ] With Akismet on, a message that passes Turnstile is still checked for spam.
- [ ] With another Turnstile plugin on the same form, there's no second box, and the form refuses messages.
- [ ] On a site that WordPress treats as live, forms refuse every message if either key is a test key, and there are no buttons to set up test keys.

## Changelogs

Release Please writes `CHANGELOG.md` from commit titles, for developers. People who use the plugin read the changelog in `readme.txt`, and we write that by hand. On the release pull request, `Quality` fails if the first entry there isn't for the version being released. Nothing checks that the entry covers every change.

Update the `readme.txt` entry in the same pull request as a change users will notice, under the next version number. If a later change raises that number, update the heading. Only the latest version is listed there, with a link to the full history.

## Version numbers

`fix:` prepares a patch release, `feat:` a minor one, and `!` or a `BREAKING CHANGE` footer a major one. `chore:` also prepares a patch release. On their own, `docs:`, `style:`, `refactor:`, `test:`, `build:` and `ci:` don't prepare one.

Release Please keeps the version the same in the plugin header, the version constant, `readme.txt` and the translation template. It finds the place to change by the `x-release-please` markers.

Keep the colons in the `readme.txt` markers. Without them, WordPress stops reading the headers there and misses the stable tag and license.

## Check the ZIP locally

```sh
sh scripts/build-release.sh
```

This writes the ZIP to `dist/`, with only the files listed in `release-contents.txt`. To check that two builds are identical, run `sh scripts/verify-release.sh`.

## WordPress.org

Publishing to WordPress.org is turned off. [WordPress.org deployment](wordpress-org/DEPLOYMENT.md) explains what turns it on.
