<?php
/**
 * Belongs To Relationship (One-to-One inverse)
 *
 * @package VidShop
 */

namespace VSFW\Utils\Relations;

use VSFW\Abstracts\Model;
use VSFW\Abstracts\Relationship;

/**
 * Belongs To Relationship (One-to-One inverse)
 */
class Belongs_To extends Relationship {

	/**
	 * Foreign key in parent table
	 *
	 * @var string
	 */
	protected $foreign_key;

	/**
	 * Owner key in related table
	 *
	 * @var string
	 */
	protected $owner_key;

	/**
	 * Constructor
	 *
	 * @param Model  $parent
	 * @param string $related
	 * @param string $foreign_key
	 * @param string $owner_key
	 */
	public function __construct( $parent, $related, $foreign_key = null, $owner_key = 'id' ) {
		parent::__construct( $parent, $related );

		// Auto-generate foreign key if not provided
		if ( ! $foreign_key ) {
			$class_name  = basename( str_replace( '\\', '/', $related ) );
			$foreign_key = strtolower( $class_name ) . '_id';
		}

		$this->foreign_key = $foreign_key;
		$this->owner_key   = $owner_key;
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
	 * Get the related model
	 *
	 * @return Model|null
	 */
	public function get() {
		$foreign_key_value = $this->parent->get_attribute( $this->foreign_key );

		if ( ! $foreign_key_value ) {
			return null;
		}

		// Handle WordPress posts
		if ( $this->related === 'wp_post' ) {
			return get_post( $foreign_key_value );
		}

		// Create query builder
		$query = $this->related::where( $this->owner_key, '=', $foreign_key_value );

		// Apply column selection if specific columns are requested
		if ( $this->columns !== array( '*' ) ) {
			$query->select( $this->columns );
		}

		return $query->first();
	}

	/**
	 * Load the related model of many parents with one query.
	 *
	 * Each parent gets the same model, or null, that get() returns for it.
	 *
	 * @param Model[] $parents Parent models.
	 * @return array<int, Model|null>|null Related model per parent index, or null when it cannot batch.
	 */
	public function get_for_parents( array $parents ) {
		// Rows are matched back by primary key, so only batch when the owner key is that key.
		if ( 'wp_post' === $this->related || 0 !== strcasecmp( $this->owner_key, ( new $this->related() )->get_key_name() ) ) {
			return null;
		}

		$grouped = array();
		$owners  = array();

		foreach ( $parents as $index => $parent ) {
			$grouped[ $index ] = null;
			$foreign_value     = $parent->get_attribute( $this->foreign_key );

			if ( $foreign_value ) {
				$owners[ (string) $foreign_value ][] = $index;
			}
		}

		if ( empty( $owners ) ) {
			return $grouped;
		}

		$query = $this->related::where_in( $this->owner_key, array_map( 'strval', array_keys( $owners ) ) );

		if ( $this->columns !== array( '*' ) ) {
			$query->select( $this->columns );
		}

		foreach ( $query->get() as $model ) {
			$key = $model->get_key();

			// The key column was not selected, so rows cannot be matched back.
			if ( null === $key ) {
				return null;
			}

			if ( empty( $owners[ (string) $key ] ) ) {
				continue;
			}

			// Each parent gets its own instance, as get() would give.
			foreach ( $owners[ (string) $key ] as $position => $index ) {
				$grouped[ $index ] = 0 === $position ? $model : clone $model;
			}
		}

		return $grouped;
	}
}
