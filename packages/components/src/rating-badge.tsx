import { __, sprintf } from '@wordpress/i18n';
import { Badge } from '@wordpress/ui';

/**
 * A rating out of 10 as a badge, colored by how good it is.
 *
 * @param props        Props.
 * @param props.rating Rating 1–10 (IMDb ratings may have decimals).
 */
export function RatingBadge( { rating }: { rating?: number | null } ) {
	if ( ! rating ) {
		return null;
	}
	let intent: 'high' | 'medium' | 'low' | 'stable' = 'low';
	if ( rating >= 8 ) {
		intent = 'stable';
	} else if ( rating >= 6 ) {
		intent = 'medium';
	} else if ( rating >= 4 ) {
		intent = 'low';
	} else {
		intent = 'high';
	}
	return (
		<Badge intent={ intent }>
			{
				/* translators: %s: rating out of 10. */
				sprintf( __( '★ %s', 'movies-demo' ), String( rating ) )
			}
		</Badge>
	);
}
