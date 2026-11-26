import { Icon } from '@wordpress/ui';
import { movieIcon } from './icon';
import styles from './cover.module.css';

type WithCover = {
	cover?: { url: string; width: number; height: number } | null;
	title?: { raw?: string; rendered?: string };
};

/**
 * The cover URL of a movie from the `cover` REST field.
 *
 * @param item Movie REST record.
 * @return The URL, or undefined.
 */
export function getCoverUrl( item: WithCover ) {
	return item.cover?.url;
}

/**
 * A movie cover, for the media field of DataViews.
 *
 * @param props      Props.
 * @param props.item Movie REST record.
 */
export function Cover( { item }: { item: WithCover } ) {
	const url = getCoverUrl( item );
	if ( ! url ) {
		return (
			<span className={ styles.placeholder }>
				<Icon icon={ movieIcon } size={ 48 } />
			</span>
		);
	}
	return (
		<img
			className={ styles.cover }
			src={ url }
			alt=""
			loading="lazy"
			width={ item.cover?.width }
			height={ item.cover?.height }
		/>
	);
}
