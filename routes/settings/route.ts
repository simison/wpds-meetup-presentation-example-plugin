import { __ } from '@wordpress/i18n';
import { preloadSettings } from '../../src/settings';

export const route = {
	loader: () => preloadSettings(),
	title: () => __( 'Settings', 'movies-demo' ),
};
