import type { MouseEvent, ReactNode } from 'react';
import { useDispatch } from '@wordpress/data';
import { useEffect, useId, useRef, useState } from '@wordpress/element';
import { store as noticesStore } from '@wordpress/notices';
import { __ } from '@wordpress/i18n';
import { Page } from '@wordpress/admin-ui';
import { DataForm, useFormValidity } from '@wordpress/dataviews';
import type { Field, Form } from '@wordpress/dataviews';
import { Button, Card, Icon, Notice, Stack, Text } from '@wordpress/ui';
import { movieIcon } from '@movies-demo/components';
import { LAYOUTS } from '../../src/constants';
import { useMoviesSettings, type MoviesSettings } from '../../src/settings';
import styles from './style.module.css';

/*
 * Follows the Settings Page pattern of the WordPress Design System
 * (Gutenberg storybook, Design System / Patterns / Settings Page): related
 * fields grouped in cards, and the manual save model, with one "Save
 * changes" in the page header that submits the form.
 */

const RATINGS = Array.from( { length: 10 }, ( _, i ) => ( {
	value: i + 1,
	label: String( i + 1 ),
} ) );

const listFields: Field< MoviesSettings >[] = [
	{
		id: 'default_layout',
		label: __( 'Default layout', 'movies-demo' ),
		type: 'text',
		elements: LAYOUTS,
		Edit: 'radio',
	},
	{
		id: 'per_page',
		label: __( 'Movies per page', 'movies-demo' ),
		description: __( 'Between 6 and 100.', 'movies-demo' ),
		type: 'integer',
		isValid: { required: true, min: 6, max: 100 },
	},
	{
		id: 'show_plot',
		label: __( 'Show the plot under each title', 'movies-demo' ),
		type: 'boolean',
		// Checkboxes, not switches: nothing applies until Save is clicked.
		Edit: 'checkbox',
	},
];

const watchedFields: Field< MoviesSettings >[] = [
	{
		id: 'min_rating',
		label: __( 'Minimum rating', 'movies-demo' ),
		description: __(
			'Watched movies opens filtered to my ratings from this one up. 1 shows everything.',
			'movies-demo'
		),
		type: 'integer',
		elements: RATINGS,
		Edit: 'select',
	},
];

/**
 * A card holding one group of related settings, titled with an `h2`.
 *
 * @param props
 * @param props.title       Card title, named after its group of fields.
 * @param props.description What the settings affect, when the title doesn't say.
 * @param props.children    The fields.
 */
function SettingsCard( {
	title,
	description,
	children,
}: {
	title: string;
	description?: string;
	children: ReactNode;
} ) {
	return (
		<Card.Root>
			<Card.Header>
				<Stack direction="column" gap="xs">
					<Card.Title render={ <h2 /> }>{ title }</Card.Title>
					{ description && (
						<Text
							variant="body-md"
							className={ styles.description }
						>
							{ description }
						</Text>
					) }
				</Stack>
			</Card.Header>
			<Card.Content>{ children }</Card.Content>
		</Card.Root>
	);
}

/**
 * A `DataForm` in the regular layout, showing validation errors.
 *
 * @param props
 * @param props.data     Settings draft.
 * @param props.fields   Fields of this group.
 * @param props.onChange Edits the draft.
 */
function SettingsForm( {
	data,
	fields,
	onChange,
}: {
	data: MoviesSettings;
	fields: Field< MoviesSettings >[];
	onChange: ( edits: Partial< MoviesSettings > ) => void;
} ) {
	const form: Form = {
		layout: { type: 'regular' },
		fields: fields.map( ( field ) => field.id ),
	};
	const { validity } = useFormValidity( data, fields, form );
	return (
		<DataForm< MoviesSettings >
			data={ data }
			fields={ fields }
			form={ form }
			validity={ validity }
			onChange={ onChange }
		/>
	);
}

/**
 * Shows the browser's own warning when leaving the page with unsaved edits.
 *
 * @param isDirty Whether there are unsaved edits.
 */
function useWarnBeforeUnload( isDirty: boolean ) {
	useEffect( () => {
		if ( ! isDirty ) {
			return;
		}
		const warn = ( event: BeforeUnloadEvent ) => {
			event.preventDefault();
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ isDirty ] );
}

function Settings() {
	const { settings, hasEdits, isSaving, edit, save } = useMoviesSettings();
	const { createSuccessNotice } = useDispatch( noticesStore );
	const [ hasFailed, setHasFailed ] = useState( false );
	const formId = useId();
	const formRef = useRef< HTMLFormElement >( null );
	const saveButtonRef = useRef< HTMLButtonElement >( null );

	useWarnBeforeUnload( hasEdits );

	// Once the draft matches what's saved, there's nothing left to retry.
	if ( hasFailed && ! hasEdits ) {
		setHasFailed( false );
	}

	const onSubmit = async () => {
		if ( ! hasEdits || isSaving ) {
			return;
		}
		setHasFailed( false );
		try {
			await save();
			createSuccessNotice( __( 'Settings saved.', 'movies-demo' ), {
				type: 'snackbar',
			} );
		} catch {
			// The draft is kept, so nothing entered is lost.
			setHasFailed( true );
		}
	};

	// Retrying submits the form, so validation runs first. A retry that
	// goes through removes the notice and its button, so focus moves to
	// Save first.
	const retry = ( event: MouseEvent< HTMLButtonElement > ) => {
		const retryButton = event.currentTarget;
		formRef.current?.requestSubmit();
		const { activeElement, body } = retryButton.ownerDocument;
		if (
			! activeElement ||
			activeElement === retryButton ||
			activeElement === body
		) {
			saveButtonRef.current?.focus();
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
					ref={ saveButtonRef }
					type="submit"
					form={ formId }
					size="compact"
					disabled={ ! hasEdits || isSaving }
					loading={ isSaving }
					loadingAnnouncement={ __(
						'Saving changes',
						'movies-demo'
					) }
				>
					{ __( 'Save changes', 'movies-demo' ) }
				</Button>
			}
			hasPadding
		>
			<form
				id={ formId }
				ref={ formRef }
				onSubmit={ ( event ) => {
					event.preventDefault();
					onSubmit();
				} }
			>
				<Stack direction="column" gap="xl" className={ styles.content }>
					{ /* Stays mounted so a failed save is announced. */ }
					<Notice.List className={ styles.notices }>
						{ hasFailed && (
							<Notice.Root intent="error">
								<Notice.Title>
									{ __(
										'Your changes couldn’t be saved.',
										'movies-demo'
									) }
								</Notice.Title>
								<Notice.Description>
									{ __(
										'They’re still here. Check your connection, then try again.',
										'movies-demo'
									) }
								</Notice.Description>
								<Notice.Actions>
									<Notice.ActionButton onClick={ retry }>
										{ __( 'Try again', 'movies-demo' ) }
									</Notice.ActionButton>
								</Notice.Actions>
							</Notice.Root>
						) }
					</Notice.List>
					<SettingsCard
						title={ __( 'Movie lists', 'movies-demo' ) }
						description={ __(
							'How Watched movies and the Watchlist open.',
							'movies-demo'
						) }
					>
						<SettingsForm
							data={ settings }
							fields={ listFields }
							onChange={ edit }
						/>
					</SettingsCard>
					<SettingsCard
						title={ __( 'Watched movies', 'movies-demo' ) }
					>
						<SettingsForm
							data={ settings }
							fields={ watchedFields }
							onChange={ edit }
						/>
					</SettingsCard>
				</Stack>
			</form>
		</Page>
	);
}

export const stage = Settings;
