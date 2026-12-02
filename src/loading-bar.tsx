import { __ } from '@wordpress/i18n';
import { Progress } from '@wordpress/ui';
import styles from './loading-bar.module.css';

/**
 * An animated, indeterminate progress bar for a list that is still loading.
 * Passed to DataViews as `empty`, it shows in place of "No results" until
 * the first movies arrive. Centered on the page.
 */
export function LoadingBar() {
	return (
		<div className={ styles.overlay }>
			<Progress.Root
				value={ null }
				aria-label={ __( 'Loading movies', 'movies-demo' ) }
				className={ styles.bar }
			>
				<Progress.Track>
					<Progress.Indicator />
				</Progress.Track>
			</Progress.Root>
		</div>
	);
}
