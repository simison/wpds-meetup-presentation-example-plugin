import { useDispatch } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import { __ } from '@wordpress/i18n';
import { Page } from '@wordpress/admin-ui';
import { DataForm } from '@wordpress/dataviews';
import type { Field, Form } from '@wordpress/dataviews';
import { Button, Card, Icon } from '@wordpress/ui';
import { movieIcon } from '@movies-demo/components';
import { LAYOUTS } from '../../src/constants';
import { useMoviesSettings, type MoviesSettings } from '../../src/settings';
import styles from './style.module.css';

const RATINGS = Array.from( { length: 10 }, ( _, i ) => ( {
	value: i + 1,
	label: String( i + 1 ),
} ) );

const fields: Field< MoviesSettings >[] = [
	{
		id: 'default_layout',
		label: __( 'Default layout', 'movies-demo' ),
		description: __(
			'Both lists open in this layout. The Watchlist reads it in PHP, through its view config.',
			'movies-demo'
		),
		type: 'text',
		elements: LAYOUTS,
		Edit: 'radio',
	},
	{
		id: 'per_page',
		label: __( 'Movies per page', 'movies-demo' ),
		type: 'integer',
		isValid: { required: true, min: 6, max: 100 },
	},
	{
		id: 'show_plot',
		label: __( 'Show plots in the lists', 'movies-demo' ),
		type: 'boolean',
		Edit: 'toggle',
	},
	{
		id: 'min_rating',
		label: __( 'Minimum rating shown in Watched movies', 'movies-demo' ),
		description: __(
			'Starts the Watched movies list with a "My rating" filter. 1 shows everything.',
			'movies-demo'
		),
		type: 'integer',
		elements: RATINGS,
		Edit: 'select',
	},
];

const form: Form = {
	layout: { type: 'regular' },
	fields: [ 'default_layout', 'per_page', 'show_plot', 'min_rating' ],
};

function Settings() {
	const { settings, hasEdits, isSaving, edit, save } = useMoviesSettings();
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	const onSave = async () => {
		try {
			await save();
			createSuccessNotice( __( 'Settings saved.', 'movies-demo' ), {
				type: 'snackbar',
			} );
		} catch ( error: any ) {
			createErrorNotice(
				error?.message ??
					__( 'Could not save settings.', 'movies-demo' ),
				{ type: 'snackbar' }
			);
		}
	};

	return (
		<Page
			title={ __( 'Settings', 'movies-demo' ) }
			subTitle={ __(
				'How the movie lists look when they open.',
				'movies-demo'
			) }
			visual={ <Icon icon={ movieIcon } /> }
			actions={
				<Button
					onClick={ onSave }
					disabled={ ! hasEdits }
					loading={ isSaving }
				>
					{ __( 'Save', 'movies-demo' ) }
				</Button>
			}
			hasPadding={ false }
		>
			<div className={ styles.content }>
				<Card.Root>
					<Card.Header>
						<Card.Title>
							{ __( 'Movie lists', 'movies-demo' ) }
						</Card.Title>
					</Card.Header>
					<Card.Content>
						<DataForm< MoviesSettings >
							data={ settings }
							fields={ fields }
							form={ form }
							onChange={ edit }
						/>
					</Card.Content>
				</Card.Root>
			</div>
		</Page>
	);
}

export const stage = Settings;
