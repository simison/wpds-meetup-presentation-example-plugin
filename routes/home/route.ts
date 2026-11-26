import { redirect } from '@wordpress/route';
import { __ } from '@wordpress/i18n';

/**
 * `/` has no screen of its own: send visitors to watched movies.
 */
export const route = {
	beforeLoad: () => {
		throw redirect( { to: '/watched' } );
	},
	title: () => __( 'Movies', 'movies-demo' ),
};
