<?php
/**
 * Belongs To Many Relationship (Many-to-Many)
 *
 * @package VidShop
 */

namespace VSFW\Utils\Relations;

use VSFW\Abstracts\Model;
use VSFW\Abstracts\Relationship;

/**
 * Belongs To Many Relationship (Many-to-Many)
 */
class Belongs_To_Many extends Relationship {

	/**
	 * Pivot table name
	 *
	 * @var string
	 */
	protected $pivot_table;

	/**
	 * Foreign key in pivot table for parent
	 *
	 * @var string
	 */
	protected $foreign_pivot_key;

	/**
	 * Related key in pivot table for related model
	 *
	 * @var string
	 */
	protected $related_pivot_key;

	/**
	 * Parent key
	 *
	 * @var string
	 */
	protected $parent_key;

	/**
	 * Related key
	 *
	 * @var string
	 */
	protected $related_key;

	/**
	 * Constructor
	 *
	 * @param Model  $parent
	 * @param string $related
	 * @param string $pivot_table
	 * @param string $foreign_pivot_key
	 * @param string $related_pivot_key
	 * @param string $parent_key
	 * @param string $related_key
	 */
	public function __construct( $parent, $related, $pivot_table = null, $foreign_pivot_key = null, $related_pivot_key = null, $parent_key = 'id', $related_key = 'id' ) {
		parent::__construct( $parent, $related );

		global $wpdb;
		$this->pivot_table       = $wpdb->prefix . $pivot_table;
		$this->foreign_pivot_key = $foreign_pivot_key;
		$this->related_pivot_key = $related_pivot_key;
		$this->parent_key        = $parent_key;
		$this->related_key       = $related_key;
	}

	/**
	 * Select specific columns
	 *
	 * @param array|string $columns Columns to select
	 * @return $this
	 */
	public function select( $columns ) {
		$this->columns = is_array( $columns ) ? $columns : func_get_args();
		return $this;
	}

	/**
	 * Get the related models
	 *
	 * @return array
	 */
	public function get() {
		global $wpdb;

		$parent_id = $this->parent->get_attribute( $this->parent_key );
		if ( ! $parent_id ) {
			return array();
		}

		if ( $this->related === 'wp_post' ) {
			// Get WordPress posts
			$sql = $wpdb->prepare(
				"SELECT p.* FROM {$wpdb->posts} p
				INNER JOIN {$this->pivot_table} pv ON p.ID = pv.{$this->related_pivot_key}
				WHERE pv.{$this->foreign_pivot_key} = %d AND p.post_status = 'publish'",
				$parent_id
			);

			$results = $wpdb->get_results( $sql );
			return array_map(
				function ( $post ) {
					return get_post( $post->ID );
				},
				$results
			);
		} else {
			// Get custom model records
			$sql = $wpdb->prepare(
				"SELECT {$this->related_pivot_key} FROM {$this->pivot_table} WHERE {$this->foreign_pivot_key} = %d",
				$parent_id
			);

			$ids = $wpdb->get_col( $sql );
			if ( empty( $ids ) ) {
				return array();
			}

			$query = $this->related::where_in( $this->related_key, $ids );

			// Apply column selection if specific columns are requested
			if ( $this->columns !== array( '*' ) ) {
				$query->select( $this->columns );
			}

			return $query->get();
		}
	}

	/**
	 * Load the related models of many parents with one pivot query and one related query.
	 *
	 * Each parent gets the same models, in the same order, that get() returns for it.
	 *
	 * @param Model[] $parents Parent models.
	 * @return array<int, array>|null Related models per parent index, or null when it cannot batch.
	 */
	public function get_for_parents( array $parents ) {
		global $wpdb;

		// Rows are matched back by primary key, so only batch when the related key is that key.
		if ( 'wp_post' === $this->related || 0 !== strcasecmp( $this->related_key, ( new $this->related() )->get_key_name() ) ) {
			return null;
		}

		$grouped    = array();
		$parent_ids = array();

		foreach ( $parents as $index => $parent ) {
			$grouped[ $index ] = array();
			$parent_id         = $parent->get_attribute( $this->parent_key );

			if ( $parent_id ) {
				$parent_ids[ $index ] = (int) $parent_id;
			}
		}

		if ( empty( $parent_ids ) ) {
			return $grouped;
		}

		$unique_ids   = array_values( array_unique( $parent_ids ) );
		$placeholders = implode( ',', array_fill( 0, count( $unique_ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery -- Table and column names come from the relation definition.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$this->foreign_pivot_key} AS parent_id, {$this->related_pivot_key} AS related_id
				 FROM {$this->pivot_table}
				 WHERE {$this->foreign_pivot_key} IN ({$placeholders})",
				$unique_ids
			)
		);
		// phpcs:enable

		$related_ids = array();

		foreach ( (array) $rows as $row ) {
			$related_ids[ (string) $row->parent_id ][ (string) $row->related_id ] = true;
		}

		// Parent indexes per related id, in parent order.
		$owners = array();

		foreach ( $parent_ids as $index => $parent_id ) {
			if ( isset( $related_ids[ (string) $parent_id ] ) ) {
				foreach ( array_keys( $related_ids[ (string) $parent_id ] ) as $related_id ) {
					$owners[ (string) $related_id ][] = $index;
				}
			}
		}

		if ( empty( $owners ) ) {
			return $grouped;
		}

		$query = $this->related::where_in( $this->related_key, array_map( 'strval', array_keys( $owners ) ) );

		if ( $this->columns !== array( '*' ) ) {
			$query->select( $this->columns );
		}

		$models = $query->get();

		foreach ( $models as $model ) {
			$key = $model->get_key();

			// The key column was not selected, so rows cannot be matched back.
			if ( null === $key ) {
				return null;
			}

			if ( empty( $owners[ (string) $key ] ) ) {
				continue;
			}

			foreach ( $owners[ (string) $key ] as $position => $index ) {
				$grouped[ $index ][] = 0 === $position ? $model : clone $model;
			}
		}

		return $grouped;
	}

	/**
	 * Get related IDs only
	 *
	 * @return array
	 */
	public function pluck() {
		global $wpdb;

		$parent_id = $this->parent->get_attribute( $this->parent_key );
		if ( ! $parent_id ) {
			return array();
		}

		$sql = $wpdb->prepare(
			"SELECT {$this->related_pivot_key} FROM {$this->pivot_table} WHERE {$this->foreign_pivot_key} = %d",
			$parent_id
		);

		return array_map( 'intval', $wpdb->get_col( $sql ) );
	}

	/**
	 * Attach related models
	 *
	 * @param array|int $ids
	 * @return bool
	 */
	public function attach( $ids ) {
		global $wpdb;

		$parent_id = $this->parent->get_attribute( $this->parent_key );
		if ( ! $parent_id ) {
			return false;
		}

		$ids     = is_array( $ids ) ? $ids : array( $ids );
		$success = true;

		foreach ( $ids as $id ) {
			// Check if relationship already exists
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$this->pivot_table} 
				WHERE {$this->foreign_pivot_key} = %d AND {$this->related_pivot_key} = %d",
					$parent_id,
					$id
				)
			);

			if ( ! $exists ) {
				$result = $wpdb->insert(
					$this->pivot_table,
					array(
						$this->foreign_pivot_key => $parent_id,
						$this->related_pivot_key => $id,
					),
					array( '%d', '%d' )
				);

				if ( $result === false ) {
					$success = false;
				}
			}
		}

		return $success;
	}

	/**
	 * Detach related models
	 *
	 * @param array|int|null $ids If null, detach all
	 * @return bool
	 */
	public function detach( $ids = null ) {
		global $wpdb;

		$parent_id = $this->parent->get_attribute( $this->parent_key );
		if ( ! $parent_id ) {
			return false;
		}

		if ( $ids === null ) {
			// Detach all
			return $wpdb->delete(
				$this->pivot_table,
				array( $this->foreign_pivot_key => $parent_id ),
				array( '%d' )
			) !== false;
		}

		$ids     = is_array( $ids ) ? $ids : array( $ids );
		$success = true;

		foreach ( $ids as $id ) {
			$result = $wpdb->delete(
				$this->pivot_table,
				array(
					$this->foreign_pivot_key => $parent_id,
					$this->related_pivot_key => $id,
				),
				array( '%d', '%d' )
			);

			if ( $result === false ) {
				$success = false;
			}
		}

		return $success;
	}

	/**
	 * Sync related models (replace all with new ones)
	 *
	 * @param array $ids
	 * @return bool
	 */
	public function sync( array $ids ) {
		// First detach all
		$this->detach();

		// Then attach new ones
		return empty( $ids ) ? true : $this->attach( $ids );
	}

	/**
	 * Check if related model exists
	 *
	 * @param int $id
	 * @return bool
	 */
	public function exists( $id ) {
		global $wpdb;

		$parent_id = $this->parent->get_attribute( $this->parent_key );
		if ( ! $parent_id ) {
			return false;
		}

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$this->pivot_table} 
			WHERE {$this->foreign_pivot_key} = %d AND {$this->related_pivot_key} = %d",
				$parent_id,
				$id
			)
		);

		return $count > 0;
	}

	/**
	 * Count related models
	 *
	 * @return int
	 */
	public function count() {
		global $wpdb;

		$parent_id = $this->parent->get_attribute( $this->parent_key );
		if ( ! $parent_id ) {
			return 0;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$this->pivot_table} WHERE {$this->foreign_pivot_key} = %d",
				$parent_id
			)
		);
	}
}
