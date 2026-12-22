/**
 * Plugin Check accepts findings by code, file and count, not by address. This
 * pins the addresses behind `.github/plugin-check-exceptions.json`, so one
 * can't be swapped for another without a review.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const accepted = {
	'includes/Admin.php': [
		'https://challenges.cloudflare.com/turnstile/v0/api.js',
		'https://developers.cloudflare.com/turnstile/',
		'https://developers.cloudflare.com/turnstile/get-started/server-side-validation/',
		'https://developers.cloudflare.com/turnstile/troubleshooting/testing/',
	],
	'includes/Turnstile.php': [
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		'https://challenges.cloudflare.com/turnstile/v0/api.js',
	],
};
// Plugin Check doesn't report these plain links.
const unreported =
	/^https:\/\/(jetpack\.com|github\.com\/RocketsAreNostalgic)\//;

for (const [file, addresses] of Object.entries(accepted)) {
	test(`${file} uses only the accepted addresses`, () => {
		const source = readFileSync(
			new URL(`../${file}`, import.meta.url),
			'utf8'
		);
		const found = source.match(/https?:\/\/[^'"\s)<>]+/g) ?? [];

		assert.deepEqual(
			found.filter((address) => !unreported.test(address)),
			addresses
		);
	});
}
