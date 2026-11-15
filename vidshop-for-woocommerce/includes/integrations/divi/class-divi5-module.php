<?php
/**
 * Native Divi 5 module "VidShop video feed" (vsfw/feed).
 *
 * Loaded only from Divi 5's `divi_module_library_modules_dependency_tree` hook, so the Divi 5
 * classes it uses always exist. Its module.json sits in divi-5/ next to this file.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Divi;

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

/**
 * Registers vsfw/feed with Divi 5 and renders it on the front.
 */
class Divi5_Module implements DependencyInterface {

	/**
	 * Register the module once WordPress is initialised.
	 *
	 * @return void
	 */
	public function load() {
		if ( did_action( 'init' ) ) {
			self::register();
			return;
		}

		add_action( 'init', array( self::class, 'register' ) );
	}

	/**
	 * Register module.json with its render callback.
	 *
	 * @return void
	 */
	public static function register() {
		ModuleRegistration::register_module(
			__DIR__ . '/divi-5/',
			array(
				'render_callback' => array( self::class, 'render_callback' ),
			)
		);
	}

	/**
	 * Saved feed value from the module attributes.
	 *
	 * @param array $attrs Module attributes.
	 * @return string
	 */
	public static function value( $attrs ) {
		return isset( $attrs['feed']['innerContent']['desktop']['value'] ) ? (string) $attrs['feed']['innerContent']['desktop']['value'] : '';
	}

	/**
	 * Front-end HTML: the feed inside Divi's module wrapper, or nothing.
	 *
	 * @param array     $attrs    Module attributes.
	 * @param string    $content  Inner content (unused).
	 * @param \WP_Block $block    Block instance.
	 * @param object    $elements Divi ModuleElements instance.
	 * @return string
	 */
	public static function render_callback( $attrs, $content, $block, $elements ) {
		$html = Module_View::render( self::value( $attrs ) );

		if ( '' === $html ) {
			return '';
		}

		return Module::render(
			array(
				'orderIndex'          => $block->parsed_block['orderIndex'],
				'storeInstance'       => $block->parsed_block['storeInstance'],
				'attrs'               => $attrs,
				'elements'            => $elements,
				'id'                  => $block->parsed_block['id'],
				'name'                => $block->block_type->name,
				'moduleCategory'      => $block->block_type->category,
				'stylesComponent'     => array( self::class, 'module_styles' ),
				'scriptDataComponent' => array( self::class, 'module_script_data' ),
				'children'            => array(
					$elements->style_components( array( 'attrName' => 'module' ) ),
					$html,
				),
			)
		);
	}

	/**
	 * Spacing, sizing, visibility and custom CSS styles.
	 *
	 * @param array $args Divi style arguments.
	 * @return void
	 */
	public static function module_styles( $args ) {
		$attrs    = isset( $args['attrs'] ) ? $args['attrs'] : array();
		$settings = isset( $args['settings'] ) ? $args['settings'] : array();

		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array(
					$args['elements']->style(
						array(
							'attrName'   => 'module',
							'styleProps' => array(
								'disabledOn' => array(
									'disabledModuleVisibility' => isset( $settings['disabledModuleVisibility'] ) ? $settings['disabledModuleVisibility'] : null,
								),
							),
						)
					),
					CssStyle::style(
						array(
							'selector' => $args['orderClass'],
							'attr'     => isset( $attrs['css'] ) ? $attrs['css'] : array(),
						)
					),
				),
			)
		);
	}

	/**
	 * Script data for the module element (scroll, sticky and similar options).
	 *
	 * @param array $args Divi script data arguments.
	 * @return void
	 */
	public static function module_script_data( $args ) {
		$args['elements']->script_data( array( 'attrName' => 'module' ) );
	}
}
