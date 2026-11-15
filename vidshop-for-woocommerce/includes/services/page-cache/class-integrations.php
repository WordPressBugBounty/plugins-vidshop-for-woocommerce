<?php
/**
 * Page cache plugins and hosts VidShop can clear.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Services\Page_Cache;

/**
 * Detect and clear the full page cache of known cache plugins and hosts.
 */
class Integrations {

	/**
	 * Every known integration: key => label, detect and purge callables.
	 *
	 * @return array<string, array{label:string, detect:callable, purge:callable}>
	 */
	public static function all() {
		$self = __CLASS__;

		return array(
			'wp_rocket'         => array(
				'label'  => 'WP Rocket',
				'detect' => self::has_function( 'rocket_clean_domain' ),
				'purge'  => self::call_function( 'rocket_clean_domain' ),
			),
			'litespeed'         => array(
				'label'  => 'LiteSpeed Cache',
				'detect' => self::has_listener( 'litespeed_purge_all' ),
				'purge'  => self::fire( 'litespeed_purge_all', 'VidShop' ),
			),
			'wp_optimize'       => array(
				'label'  => 'WP-Optimize',
				'detect' => array( $self, 'has_wp_optimize' ),
				'purge'  => array( $self, 'purge_wp_optimize' ),
			),
			'w3_total_cache'    => array(
				'label'  => 'W3 Total Cache',
				'detect' => self::has_function( 'w3tc_flush_all' ),
				'purge'  => self::call_function( 'w3tc_flush_all' ),
			),
			'wp_super_cache'    => array(
				'label'  => 'WP Super Cache',
				'detect' => self::has_function( 'wp_cache_clear_cache' ),
				'purge'  => array( $self, 'purge_wp_super_cache' ),
			),
			'siteground'        => array(
				'label'  => 'SiteGround Speed Optimizer',
				'detect' => self::has_function( 'sg_cachepress_purge_cache' ),
				'purge'  => self::call_function( 'sg_cachepress_purge_cache' ),
			),
			'wp_fastest_cache'  => array(
				'label'  => 'WP Fastest Cache',
				'detect' => self::has_listener( 'wpfc_clear_all_cache' ),
				'purge'  => self::fire( 'wpfc_clear_all_cache' ),
			),
			'cache_enabler'     => array(
				'label'  => 'Cache Enabler',
				'detect' => self::has_listener( 'cache_enabler_clear_complete_cache' ),
				'purge'  => self::fire( 'cache_enabler_clear_complete_cache' ),
			),
			'breeze'            => array(
				'label'  => 'Breeze',
				'detect' => self::has_listener( 'breeze_clear_all_cache' ),
				'purge'  => self::fire( 'breeze_clear_all_cache' ),
			),
			'hummingbird'       => array(
				'label'  => 'Hummingbird',
				'detect' => self::has_listener( 'wphb_clear_page_cache' ),
				'purge'  => self::fire( 'wphb_clear_page_cache' ),
			),
			'nginx_helper'      => array(
				'label'  => 'Nginx Helper',
				'detect' => self::has_listener( 'rt_nginx_helper_purge_all' ),
				'purge'  => self::fire( 'rt_nginx_helper_purge_all' ),
			),
			'proxy_cache_purge' => array(
				'label'  => 'Proxy Cache Purge',
				'detect' => array( $self, 'has_proxy_cache_purge' ),
				'purge'  => array( $self, 'purge_proxy_cache_purge' ),
			),
			'wp_engine'         => array(
				'label'  => 'WP Engine',
				'detect' => array( $self, 'has_wp_engine' ),
				'purge'  => array( $self, 'purge_wp_engine' ),
			),
			'kinsta'            => array(
				'label'  => 'Kinsta',
				'detect' => array( $self, 'has_kinsta' ),
				'purge'  => array( $self, 'purge_kinsta' ),
			),
		);
	}

	/**
	 * Detector: a global function exists.
	 *
	 * @param string $name Function name.
	 * @return callable
	 */
	public static function has_function( $name ) {
		return static function () use ( $name ) {
			return function_exists( $name );
		};
	}

	/**
	 * Purger: call a global function with no arguments.
	 *
	 * @param string $name Function name.
	 * @return callable
	 */
	public static function call_function( $name ) {
		return static function () use ( $name ) {
			call_user_func( $name );
		};
	}

	/**
	 * Detector: an action has a listener.
	 *
	 * @param string $hook Action name.
	 * @return callable
	 */
	public static function has_listener( $hook ) {
		return static function () use ( $hook ) {
			return false !== has_action( $hook );
		};
	}

	/**
	 * Purger: fire an action.
	 *
	 * @param string $hook Action name.
	 * @param mixed  ...$args Action arguments.
	 * @return callable
	 */
	public static function fire( $hook, ...$args ) {
		return static function () use ( $hook, $args ) {
			do_action( $hook, ...$args );
		};
	}

	/**
	 * WP-Optimize is active with its page cache on.
	 *
	 * @return bool
	 */
	public static function has_wp_optimize() {
		if ( ! function_exists( 'WP_Optimize' ) || ! class_exists( 'WPO_Page_Cache' ) ) {
			return function_exists( 'wpo_cache_flush' );
		}

		$cache = WP_Optimize()->get_page_cache();

		return ! method_exists( $cache, 'is_enabled' ) || $cache->is_enabled();
	}

	/**
	 * Clear the WP-Optimize page cache.
	 *
	 * @return void
	 */
	public static function purge_wp_optimize() {
		if ( function_exists( 'WP_Optimize' ) && method_exists( WP_Optimize(), 'get_page_cache' ) ) {
			WP_Optimize()->get_page_cache()->purge();
			return;
		}

		wpo_cache_flush();
	}

	/**
	 * Clear WP Super Cache for this site.
	 *
	 * @return void
	 */
	public static function purge_wp_super_cache() {
		wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
	}

	/**
	 * Proxy Cache Purge (Varnish HTTP Purge) is loaded.
	 *
	 * @return bool
	 */
	public static function has_proxy_cache_purge() {
		return isset( $GLOBALS['purger'] ) && is_a( $GLOBALS['purger'], 'VarnishPurger' ) && method_exists( $GLOBALS['purger'], 'execute_purge_no_id' );
	}

	/**
	 * Queue a full purge; Proxy Cache Purge sends it on shutdown.
	 *
	 * @return void
	 */
	public static function purge_proxy_cache_purge() {
		$GLOBALS['purger']->execute_purge_no_id( 0 );
	}

	/**
	 * Running on WP Engine.
	 *
	 * @return bool
	 */
	public static function has_wp_engine() {
		return class_exists( 'WpeCommon' ) && method_exists( 'WpeCommon', 'purge_varnish_cache' );
	}

	/**
	 * Clear the WP Engine page cache (not the object cache).
	 *
	 * @return void
	 */
	public static function purge_wp_engine() {
		call_user_func( array( 'WpeCommon', 'purge_varnish_cache' ) );
	}

	/**
	 * Running on Kinsta with its cache plugin.
	 *
	 * @return bool
	 */
	public static function has_kinsta() {
		global $kinsta_cache;

		return is_object( $kinsta_cache ) && ! empty( $kinsta_cache->kinsta_cache_purge ) && method_exists( $kinsta_cache->kinsta_cache_purge, 'purge_complete_caches' );
	}

	/**
	 * Clear the Kinsta full page cache.
	 *
	 * @return void
	 */
	public static function purge_kinsta() {
		global $kinsta_cache;

		$kinsta_cache->kinsta_cache_purge->purge_complete_caches();
	}
}
