import { useMemo, useState } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { store as noticesStore } from '@wordpress/notices';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useNavigate } from '@wordpress/route';
import { DataForm } from '@wordpress/dataviews';
import type { Action, Field, Form } from '@wordpress/dataviews';
import { Button, Stack } from '@wordpress/ui';
import { check, external, pencil, seen, trash } from '@wordpress/icons';
import { POST_TYPE, type Movie } from './constants';

type Rating = { my_rating: number; rated_at: string };

const RATINGS = Array.from( { length: 10 }, ( _, i ) => ( {
	value: 10 - i,
	label: String( 10 - i ),
} ) );

const ratingFields: Field< Rating >[] = [
	{
		id: 'my_rating',
		label: __( 'My rating', 'movies-demo' ),
		type: 'integer',
		elements: RATINGS,
		Edit: 'select',
		isValid: { required: true },
	},
	{
		id: 'rated_at',
		label: __( 'Rated on', 'movies-demo' ),
		type: 'date',
	},
];

const ratingForm: Form = {
	layout: { type: 'regular' },
	fields: [ 'my_rating', 'rated_at' ],
};

/**
 * Modal of the "Mark as watched" action: rate the movie, which moves it from
 * the watchlist to watched movies.
 *
 * @param props            Props.
 * @param props.items      Selected movies.
 * @param props.closeModal Closes the modal.
 */
function MarkAsWatchedModal( {
	items,
	closeModal,
}: {
	items: Movie[];
	closeModal?: () => void;
} ) {
	const [ rating, setRating ] = useState< Rating >( {
		my_rating: 8,
		rated_at: new Date().toISOString().slice( 0, 10 ),
	} );
	const [ isSaving, setIsSaving ] = useState( false );
	const { saveEntityRecord } = useDispatch( coreStore ) as any;
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	const onSave = async () => {
		setIsSaving( true );
		try {
			await Promise.all(
				items.map( ( item ) =>
					saveEntityRecord(
						'postType',
						POST_TYPE,
						{
							id: item.id,
							meta: { ...rating, list: 'watched' },
						},
						{ throwOnError: true }
					)
				)
			);
			createSuccessNotice(
				sprintf(
					/* translators: %d: number of movies. */
					_n(
						'%d movie moved to watched movies.',
						'%d movies moved to watched movies.',
						items.length,
						'movies-demo'
					),
					items.length
				),
				{ type: 'snackbar' }
			);
			closeModal?.();
		} catch ( error: any ) {
			createErrorNotice(
				error?.message ?? __( 'Could not save.', 'movies-demo' ),
				{ type: 'snackbar' }
			);
		} finally {
			setIsSaving( false );
		}
	};

	return (
		<Stack direction="column" gap="lg">
			<DataForm< Rating >
				data={ rating }
				fields={ ratingFields }
				form={ ratingForm }
				onChange={ ( edits ) =>
					setRating( ( current ) => ( { ...current, ...edits } ) )
				}
			/>
			<Stack direction="row" gap="sm" justify="flex-end">
				<Button variant="minimal" onClick={ closeModal }>
					{ __( 'Cancel', 'movies-demo' ) }
				</Button>
				<Button onClick={ onSave } loading={ isSaving }>
					{ __( 'Mark as watched', 'movies-demo' ) }
				</Button>
			</Stack>
		</Stack>
	);
}

/**
 * Actions shared by both movie lists.
 *
 * @param basePath   Route of the list, e.g. `/watched`. Previews open at
 *                   `${ basePath }/${ id }`.
 * @param selectedId ID of the movie in the preview canvas, if any.
 * @return DataViews actions.
 */
export function useMovieActions(
	basePath: string,
	selectedId?: string
): Action< Movie >[] {
	const navigate = useNavigate();
	const { deleteEntityRecord } = useDispatch( coreStore ) as any;
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	return useMemo(
		() => [
			{
				id: 'preview',
				label: __( 'Preview', 'movies-demo' ),
				icon: seen,
				isPrimary: true,
				callback: ( [ item ] ) =>
					navigate( { to: `${ basePath }/${ item.id }` } ),
			},
			{
				id: 'edit',
				label: __( 'Edit', 'movies-demo' ),
				icon: pencil,
				isPrimary: true,
				callback: ( [ item ] ) =>
					navigate( { to: `/movies/${ item.id }/edit` } ),
			},
			{
				id: 'mark-as-watched',
				label: __( 'Mark as watched…', 'movies-demo' ),
				icon: check,
				supportsBulk: true,
				isEligible: ( item ) => item.meta?.list === 'watchlist',
				modalHeader: __( 'Mark as watched', 'movies-demo' ),
				RenderModal: MarkAsWatchedModal,
			},
			{
				id: 'imdb',
				label: __( 'Open on IMDb', 'movies-demo' ),
				icon: external,
				isEligible: ( item ) => !! item.meta?.imdb_id,
				callback: ( [ item ] ) =>
					window.open(
						`https://www.imdb.com/title/${ item.meta.imdb_id }/`,
						'_blank',
						'noopener'
					),
			},
			{
				id: 'trash',
				label: __( 'Move to trash', 'movies-demo' ),
				icon: trash,
				supportsBulk: true,
				callback: async ( items ) => {
					try {
						await Promise.all(
							items.map( ( item ) =>
								deleteEntityRecord(
									'postType',
									POST_TYPE,
									item.id,
									{},
									{ throwOnError: true }
								)
							)
						);
						createSuccessNotice(
							sprintf(
								/* translators: %d: number of movies. */
								_n(
									'%d movie moved to trash.',
									'%d movies moved to trash.',
									items.length,
									'movies-demo'
								),
								items.length
							),
							{ type: 'snackbar' }
						);
						if (
							items.some(
								( item ) => String( item.id ) === selectedId
							)
						) {
							navigate( { to: basePath } );
						}
					} catch ( error: any ) {
						createErrorNotice(
							error?.message ??
								__( 'Could not move to trash.', 'movies-demo' ),
							{ type: 'snackbar' }
						);
					}
				},
			},
		],
		[
			navigate,
			basePath,
			selectedId,
			deleteEntityRecord,
			createSuccessNotice,
			createErrorNotice,
		]
	);
}
