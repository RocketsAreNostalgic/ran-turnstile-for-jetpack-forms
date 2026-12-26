import ranWordPress from '@rocketsarenostalgic/quality-config/eslint/wordpress';

export default [
	{ ignores: ['dist/', 'vendor/'] },
	...ranWordPress,
	{
		rules: {
			'jsdoc/require-jsdoc': [
				'error',
				{
					enableFixer: false,
					contexts: [
						'VariableDeclarator > ArrowFunctionExpression',
						'VariableDeclarator > FunctionExpression',
						'ExportDefaultDeclaration > ArrowFunctionExpression',
						'Property[method=true] > FunctionExpression',
					],
					require: { FunctionDeclaration: true },
				},
			],
		},
	},
	{
		files: ['assets/**/*.js'],
		languageOptions: {
			globals: {
				document: 'readonly',
				MutationObserver: 'readonly',
				window: 'readonly',
			},
		},
	},
	{
		files: ['scripts/**/*.mjs'],
		languageOptions: {
			globals: {
				console: 'readonly',
				process: 'readonly',
			},
		},
		rules: {
			// These files are command-line programs; stdout/stderr are their interface.
			'no-console': 'off',
		},
	},
];
