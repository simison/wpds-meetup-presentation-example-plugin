import { SVG, Path } from '@wordpress/primitives';

/**
 * The Movies Demo icon: a film strip, drawn in the outlined style of
 * @wordpress/icons (1.5px stroke, 24px grid). Same shape as the wp-admin menu
 * icon in includes/admin-page.php.
 */
export const movieIcon = (
	<SVG
		xmlns="http://www.w3.org/2000/svg"
		viewBox="0 0 24 24"
		style={ { fill: 'none' } }
		stroke="currentColor"
		strokeWidth="1.5"
	>
		<Path d="M4.75 6C4.75 5.30964 5.30964 4.75 6 4.75H18C18.6904 4.75 19.25 5.30964 19.25 6V18C19.25 18.6904 18.6904 19.25 18 19.25H6C5.30964 19.25 4.75 18.6904 4.75 18V6Z" />
		<Path d="M8.25 4.75V19.25M15.75 4.75V19.25M4.75 8.5H8.25M4.75 12H8.25M4.75 15.5H8.25M15.75 8.5H19.25M15.75 12H19.25M15.75 15.5H19.25" />
	</SVG>
);
