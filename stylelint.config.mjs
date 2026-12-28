export default {
	extends: ['@rocketsarenostalgic/quality-config/stylelint/wordpress'],
	// Both are generated. `composer check` checks the first, and `pnpm check` the second.
	ignoreFiles: ['assets/ran-admin-shell*.css', 'assets/ran-turnstile-ui.css'],
	rules: {
		// The shipped class names use BEM elements (block__element), which the
		// WordPress pattern rejects. Renaming them would change the admin markup.
		'selector-class-pattern':
			'^([a-z][a-z0-9]*)(-[a-z0-9]+)*(?:__[a-z0-9]+(?:-[a-z0-9]+)*)?$',
	},
};
