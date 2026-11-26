import { dispatch } from '@wordpress/data';
import { store as bootStore } from '@wordpress/boot';
import { cog, seen, starEmpty } from '@wordpress/icons';

/**
 * Runs once when the movies page boots: after PHP-registered menu items and
 * routes are in the boot store, before the app renders.
 */
export async function init() {
	const actions = dispatch( bootStore ) as any;

	// PHP can't pass React icons, so menu item icons are set here.
	actions.updateMenuItem( 'watched', { icon: seen } );
	actions.updateMenuItem( 'watchlist', { icon: starEmpty } );
	actions.updateMenuItem( 'settings', { icon: cog } );

	// Tell the boot canvas where movies are listed and edited: clicking the
	// preview canvas opens the editor, and trashing from the editor returns
	// to the list.
	actions.registerEntityLinks?.( 'movie', {
		list: '/watched',
		edit: '/movies/{id}/edit',
	} );
}
