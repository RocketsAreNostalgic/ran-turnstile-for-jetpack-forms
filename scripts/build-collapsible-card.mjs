/**
 * Builds `assets/ran-collapsible-card.js` from `src/`, with the collapsible card from
 * `@wordpress/ui` inside it, and lists the licenses of the packages it contains.
 *
 * React, `@wordpress/compose` and `@wordpress/primitives` come from WordPress, so the page
 * has to load `wp-element`, `wp-compose` and `wp-primitives` first. The file makes its own
 * `react/jsx-runtime`, because WordPress 6.5 doesn't have one.
 *
 * With `--check`, compares the files with a fresh build and writes nothing.
 */
import { existsSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { build } from 'esbuild';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const source = 'src/ran-collapsible-card.js';
const output = 'assets/ran-collapsible-card.js';
const licenses = 'assets/ran-collapsible-card.licenses.txt';
const maximumBytes = 150_000;

const hostModules = {
	react: 'module.exports = window.React;',
	'react-dom': 'module.exports = window.ReactDOM;',
	'@wordpress/compose': 'module.exports = window.wp.compose;',
	'@wordpress/element': 'module.exports = window.wp.element;',
	'@wordpress/primitives': 'module.exports = window.wp.primitives;',
	'react/jsx-runtime': `
		const { createElement, Fragment } = window.React;
		const withKey = ( props, key ) => key === undefined ? props : { ...props, key };
		exports.Fragment = Fragment;
		exports.jsx = ( type, props, key ) => createElement( type, withKey( props, key ) );
		exports.jsxs = ( type, { children, ...props }, key ) => createElement( type, withKey( props, key ), ...children );`,
};

/**
 * Point the modules WordPress provides at the copies it loads.
 *
 * @param {import('esbuild').PluginBuild} pluginBuild Current build.
 * @return {void}
 */
function useHostModules(pluginBuild) {
	pluginBuild.onResolve({ filter: /^[^.]/ }, ({ path }) =>
		Object.hasOwn(hostModules, path)
			? { path, namespace: 'host' }
			: undefined
	);
	pluginBuild.onLoad({ filter: /.*/, namespace: 'host' }, ({ path }) => ({
		contents: hostModules[path],
	}));
}

/**
 * List the bundled packages, with the license text of each that isn't GPL.
 *
 * The plugin's own `LICENSE` has the GPL text.
 *
 * @param {string[]} inputs Files in the bundle.
 * @return {string} Contents of the license file.
 */
function describeLicenses(inputs) {
	const directories = new Set(
		inputs.flatMap(
			(path) =>
				path.match(/^.*node_modules\/(?:@[^/]+\/)?[^/]+/)?.[0] ?? []
		)
	);
	const packages = [...directories].map((directory) => {
		const { name, version, license } = JSON.parse(
			readFileSync(resolve(root, directory, 'package.json'), 'utf8')
		);
		const heading = `${name} ${version} (${license})`;

		if (license.startsWith('GPL')) {
			return heading;
		}

		const file = readdirSync(resolve(root, directory)).find((entry) =>
			/^licen[cs]e/i.test(entry)
		);

		if (!file) {
			throw new Error(`${name} has no license file.`);
		}

		const text = readFileSync(resolve(root, directory, file), 'utf8');
		return `${heading}\n\n${text.trim()}`;
	});

	return `Packages in ran-collapsible-card.js. The GPL text is in this plugin's LICENSE file.\n\n${packages
		.sort()
		.join('\n\n---\n\n')}\n`;
}

const require = createRequire(import.meta.url);
const { version } = JSON.parse(
	readFileSync(
		resolve(dirname(require.resolve('@wordpress/ui')), '../package.json'),
		'utf8'
	)
);
const result = await build({
	absWorkingDir: root,
	entryPoints: [source],
	banner: {
		js: `/* Generated from ${source} and @wordpress/ui ${version}. Do not edit. */`,
	},
	bundle: true,
	define: { 'process.env.NODE_ENV': '"production"' },
	format: 'iife',
	legalComments: 'none',
	metafile: true,
	minify: true,
	plugins: [{ name: 'host-modules', setup: useHostModules }],
	target: 'es2020',
	write: false,
});
const script = result.outputFiles[0].text;
const [bundle] = Object.values(result.metafile.outputs);
const inputs = Object.entries(bundle.inputs)
	.filter(([, { bytesInOutput }]) => bytesInOutput > 0)
	.map(([path]) => path);
const files = { [output]: script, [licenses]: describeLicenses(inputs) };

if (Buffer.byteLength(script) > maximumBytes) {
	throw new Error(`${output} is larger than ${maximumBytes} bytes.`);
}

for (const [path, contents] of Object.entries(files)) {
	const target = resolve(root, path);

	if (!process.argv.includes('--check')) {
		writeFileSync(target, contents);
	} else if (
		!existsSync(target) ||
		readFileSync(target, 'utf8') !== contents
	) {
		console.error(`${path} is out of date. Run pnpm run build:card.`);
		process.exitCode = 1;
	}
}

console.log(`${output}: ${Buffer.byteLength(script)} bytes.`);
