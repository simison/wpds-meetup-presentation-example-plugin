import { __ } from '@wordpress/i18n';
import { preloadSettings } from '../../src/settings';

export const route = {
	// Settings decide the initial layout, page size and filters.
	loader: () => preloadSettings(),
	title: () => __( 'Watched movies', 'movies-demo' ),
};
