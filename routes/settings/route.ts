import { resolveSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { __ } from '@wordpress/i18n';
import { notFound } from '@wordpress/route';
import { preloadSettings } from '../../src/settings';

export const route = {
	// Settings need manage_options; the menu item is only shown to admins,
	// and the REST API refuses anyone else, so don't open the screen either.
	beforeLoad: async () => {
		const canManage = await resolveSelect( coreStore ).canUser( 'update', {
			kind: 'root',
			name: 'site',
		} );
		if ( ! canManage ) {
			throw notFound();
		}
	},
	loader: () => preloadSettings(),
	title: () => __( 'Settings', 'movies-demo' ),
};
