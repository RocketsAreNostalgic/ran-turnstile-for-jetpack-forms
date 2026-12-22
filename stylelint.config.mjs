export default {
	extends: ['@rocketsarenostalgic/quality-config/stylelint/wordpress'],
	// Generated from the immutable Admin Shell dependency; checked by Composer parity.
	ignoreFiles: ['assets/ran-admin-shell.css'],
	rules: {
		// The shipped class names use BEM elements (block__element), which the
		// WordPress pattern rejects. Renaming them would change the admin markup.
		'selector-class-pattern':
			'^([a-z][a-z0-9]*)(-[a-z0-9]+)*(?:__[a-z0-9]+(?:-[a-z0-9]+)*)?$',
	},
};
