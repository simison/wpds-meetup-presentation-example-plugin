<?php
/**
 * Translates DataViews filters into WP_Query args, so the server can filter
 * the Watchlist page. Used by the `filters` REST param of /wp/v2/movies.
 *
 * Each filter is `{ field, operator, value }` as DataViews sends it.
 *
 * @package MoviesDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Apply DataViews filters to WP_Query args.
 *
 * @param array $args    WP_Query args.
 * @param mixed $filters Decoded filters.
 * @return array
 */
function movies_demo_apply_view_filters( $args, $filters ) {
	if ( ! is_array( $filters ) ) {
		return $args;
	}

	$meta_keys  = array_keys( movies_demo_meta_schema() );
	$numeric    = movies_demo_numeric_meta_keys();
	$meta_query = array();
	$tax_query  = array();

	foreach ( $filters as $filter ) {
		if ( ! is_array( $filter ) || empty( $filter['field'] ) || empty( $filter['operator'] ) ) {
			continue;
		}
		// Watchlist field ids are REST paths, e.g. `meta.year`.
		$field    = preg_replace( '/^meta\./', '', (string) $filter['field'] );
		$operator = (string) $filter['operator'];
		$value    = $filter['value'] ?? null;
		if ( null === $value || '' === $value || array() === $value ) {
			continue;
		}

		if ( 'genres' === $field ) {
			$operators = array(
				'is'     => 'IN',
				'isAny'  => 'IN',
				'isAll'  => 'AND',
				'isNot'  => 'NOT IN',
				'isNone' => 'NOT IN',
			);
			if ( isset( $operators[ $operator ] ) ) {
				$tax_query[] = array(
					'taxonomy' => MOVIES_DEMO_TAXONOMY,
					'field'    => 'term_id',
					'terms'    => array_map( 'intval', (array) $value ),
					'operator' => $operators[ $operator ],
				);
			}
			continue;
		}

		if ( ! in_array( $field, $meta_keys, true ) ) {
			continue;
		}

		$type   = in_array( $field, $numeric, true ) ? 'NUMERIC' : ( in_array( $field, array( 'rated_at', 'release_date' ), true ) ? 'DATE' : 'CHAR' );
		$clause = array(
			'key'  => $field,
			'type' => $type,
		);

		switch ( $operator ) {
			case 'is':
				$clause += array(
					'value'   => $value,
					'compare' => '=',
				);
				break;
			case 'isNot':
				$clause += array(
					'value'   => $value,
					'compare' => '!=',
				);
				break;
			case 'isAny':
				$clause += array(
					'value'   => (array) $value,
					'compare' => 'IN',
				);
				break;
			case 'isNone':
				$clause += array(
					'value'   => (array) $value,
					'compare' => 'NOT IN',
				);
				break;
			case 'lessThan':
			case 'before':
				$clause += array(
					'value'   => $value,
					'compare' => '<',
				);
				break;
			case 'greaterThan':
			case 'after':
				$clause += array(
					'value'   => $value,
					'compare' => '>',
				);
				break;
			case 'lessThanOrEqual':
			case 'beforeInc':
				$clause += array(
					'value'   => $value,
					'compare' => '<=',
				);
				break;
			case 'greaterThanOrEqual':
			case 'afterInc':
				$clause += array(
					'value'   => $value,
					'compare' => '>=',
				);
				break;
			case 'between':
				if ( is_array( $value ) && 2 === count( $value ) ) {
					$clause += array(
						'value'   => array_values( $value ),
						'compare' => 'BETWEEN',
					);
				}
				break;
			case 'contains':
				// Array meta (directors, stars) is serialized: match inside it.
				$clause = array(
					'key'     => $field,
					'value'   => $value,
					'compare' => 'LIKE',
				);
				break;
		}

		if ( isset( $clause['compare'] ) ) {
			$meta_query[] = $clause;

			// 0 means unknown (no runtime, no rating yet): keep those out of
			// upper bounds and ranges.
			if ( 'NUMERIC' === $type && in_array( $operator, array( 'lessThan', 'lessThanOrEqual', 'between' ), true ) ) {
				$meta_query[] = array(
					'key'     => $field,
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				);
			}
		}
	}

	if ( $meta_query ) {
		$args['meta_query'] = array_merge( $args['meta_query'] ?? array(), $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}
	if ( $tax_query ) {
		$args['tax_query'] = array_merge( $args['tax_query'] ?? array(), $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}

	return $args;
}
