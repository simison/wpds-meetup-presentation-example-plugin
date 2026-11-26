import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import wordpress from '@wordpress/eslint-plugin';

const rootDir = dirname( fileURLToPath( import.meta.url ) );

export default [
	{
		ignores: [
			'build/**',
			'**/build-module/**',
			'vendor/**',
			'**/.content-entry.js',
		],
	},
	...wordpress.configs.recommended,
	{
		// Route folders have a package.json for wp-build's route config only;
		// their npm dependencies live in the root package.json.
		files: [ 'routes/**', 'src/**' ],
		rules: {
			'import/no-extraneous-dependencies': [
				'error',
				{ packageDir: rootDir },
			],
		},
	},
];
