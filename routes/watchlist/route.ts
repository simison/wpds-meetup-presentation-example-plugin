import { __ } from '@wordpress/i18n';
import { POST_TYPE } from '../../src/constants';
import { loadEntityView } from '../../src/entity-view';

export const route = {
	// Start loading the PHP-defined fields and view config before rendering.
	loader: () => {
		loadEntityView( 'postType', POST_TYPE );
	},
	title: () => __( 'Watchlist', 'movies-demo' ),
};
