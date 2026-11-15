<?php
/**
 * "Opt out" / "Opt in" row action on each of our plugins on the Plugins screen (owner decision 2026-11-13).
 *
 * @package WPCreatix\BridgeClient
 */

namespace WPCreatix\BridgeClient\Consent\Sharing;

use WPCreatix\BridgeClient\Client;
use WPCreatix\BridgeClient\Consent\Texts;

/**
 * One quiet link next to Deactivate; it opens the sharing dialog, the choice is shared by all our plugins.
 */
final class Link {

	/**
	 * Key of our entry in the row actions.
	 */
	const KEY = 'wcxbc_sharing';

	/**
	 * Client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Row link for a client.
	 *
	 * @param Client $client Client.
	 */
	public function __construct( Client $client ) {
		$this->client = $client;
	}

	/**
	 * Whether the current user may see the link and the dialog (who may decide, with manage_options).
	 *
	 * @return bool True when allowed.
	 */
	public static function allowed() {
		return Client::can_decide() && current_user_can( 'manage_options' );
	}

	/**
	 * Add the link after Deactivate on our rows (plugin_action_links and network_admin_plugin_action_links).
	 *
	 * @param mixed  $links       Row actions.
	 * @param string $plugin_file Plugin basename.
	 * @return mixed Row actions.
	 */
	public function filter( $links, $plugin_file = '' ) {
		if ( ! is_array( $links ) ) {
			return $links;
		}

		$out = $this->client->safe(
			function () use ( $links, $plugin_file ) {
				return $this->add( $links, (string) $plugin_file );
			}
		);

		return is_array( $out ) ? $out : $links;
	}

	/**
	 * Row actions with our link placed right after Deactivate (or last).
	 *
	 * @param array<string,string> $links       Row actions.
	 * @param string               $plugin_file Plugin basename.
	 * @return array<string,string> Row actions.
	 */
	public function add( array $links, $plugin_file ) {
		$product = $this->client->products()->by_basename( $plugin_file );

		if ( null === $product || ! self::allowed() ) {
			return $links;
		}

		$out   = array();
		$added = false;

		foreach ( $links as $key => $link ) {
			$out[ $key ] = $link;

			if ( 'deactivate' === $key ) {
				$out[ self::KEY ] = $this->html( (string) $product['slug'] );
				$added            = true;
			}
		}

		if ( ! $added ) {
			$out[ self::KEY ] = $this->html( (string) $product['slug'] );
		}

		return $out;
	}

	/**
	 * Link markup for the current state (a button: it opens a dialog, it does not navigate).
	 *
	 * @param string $slug Product slug of the row.
	 * @return string HTML.
	 */
	public function html( $slug ) {
		$label   = self::label( $this->client->store()->usage() );
		$product = $this->client->products()->get( (string) $slug );

		return sprintf(
			'<button type="button" class="button-link wcxbc-sh-link" aria-haspopup="dialog" data-wcxbc-sharing="%1$s" data-via="%2$s" data-name="%3$s" aria-label="%4$s">%5$s</button>',
			esc_attr( $label['state'] ),
			esc_attr( (string) $slug ),
			esc_attr( null === $product ? '' : (string) $product['name'] ),
			esc_attr( $label['aria'] ),
			esc_html( $label['text'] )
		);
	}

	/**
	 * Visible text, accessible name and state for a usage value.
	 *
	 * @param bool $usage Whether usage sharing is on.
	 * @return array{state:string,text:string,aria:string} Label.
	 */
	public static function label( $usage ) {
		return $usage
			? array(
				'state' => 'on',
				'text'  => Texts::get( 'sharing_link.link_opt_out' ),
				'aria'  => Texts::get( 'sharing_link.link_label_opt_out' ),
			)
			: array(
				'state' => 'off',
				'text'  => Texts::get( 'sharing_link.link_opt_in' ),
				'aria'  => Texts::get( 'sharing_link.link_label_opt_in' ),
			);
	}

	/**
	 * Message for a usage change result ('' on success).
	 *
	 * @param string $result Result from Consents::set_usage().
	 * @return string Message.
	 */
	public static function message( $result ) {
		return 'retry' === $result ? Texts::get( 'card.retry_notice' ) : '';
	}
}
