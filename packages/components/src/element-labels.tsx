type Element = { value: unknown; label: string };

/**
 * Render of array fields: the labels of the field's elements for the values,
 * e.g. genre names for genre IDs. DataViews' array type shows raw values.
 *
 * @param props                Props.
 * @param props.item           The item.
 * @param props.field          The normalized DataViews field.
 * @param props.field.getValue
 * @param props.field.elements
 */
export function ElementLabels( {
	item,
	field,
}: {
	item: any;
	field: {
		getValue: ( args: { item: any } ) => unknown;
		elements?: Element[];
	};
} ) {
	const values = field.getValue( { item } );
	if ( ! Array.isArray( values ) ) {
		return null;
	}
	return (
		<>
			{ values
				.map(
					( value ) =>
						field.elements?.find(
							( element ) => element.value === value
						)?.label ?? String( value )
				)
				.join( ', ' ) }
		</>
	);
}
