<?php
/**
 * "See exactly what is sent" before Allow (opt-in screen) and before Opt in (Plugins screen link): the exact bodies plus every list part.
 *
 * @package WPCreatix\BridgeClient
 */

namespace WPCreatix\BridgeClient\Consent;

use WPCreatix\BridgeClient\Client;
use WPCreatix\BridgeClient\Config;
use WPCreatix\BridgeClient\Identity;
use WPCreatix\BridgeClient\Queue;
use WPCreatix\BridgeClient\Snapshot\Snapshot;
use WPCreatix\BridgeClient\Sync\Bodies;

/**
 * Builds the bodies with the same code that sends them, so the preview is exact (the Allow contact included).
 */
final class Preview {

	/**
	 * The body Allow or Opt in would send, and the list parts that follow it.
	 *
	 * @param Client              $client  Client.
	 * @param array<string,mixed> $product Product.
	 * @param bool                $plain   True for the Opt in link: the plain usage text and no contact.
	 * @return array{body:array<string,mixed>,extensions:array<int,array<string,mixed>>} Bodies.
	 */
	public static function bodies( Client $client, array $product, $plain = false ) {
		$store = $client->store();
		$uid   = (string) $store->get( 'uid' );

		// The uid shown in the preview is the one Allow will register.
		if ( ! Identity::is_uid( $uid ) || $store->get( 'gone' ) ) {
			$uid = Identity::new_uid();
			$store->set( array( 'uid' => $uid ) );
		}

		$state                  = $store->all();
		$proof                  = $plain ? Texts::plain_usage_proof() : Texts::proof( 'usage' );
		$state['usage']         = array(
			'granted'      => true,
			'text_version' => null === $proof ? '' : $proof['text_version'],
			'at'           => $client->now(),
		);
		$state['optin_contact'] = $plain ? null : Contact::current( 'optin_allow' );
		$snapshot               = Snapshot::build( $store, $client->products(), $client->now() );

		// A registered site grants with a report: the queued events, the grant event and the snapshot.
		$body = $plain && $store->registered() && ! $store->get( 'gone' )
			? Bodies::report( $uid, gmdate( 'Y-m-d\TH:i:s\Z', $client->now() ), $snapshot, self::events( $client, $state, $product ) )
			: Bodies::register( $state, $uid, null, 'new', $client->lib(), (string) $product['slug'], Identity::home(), $snapshot );

		return array(
			'body'       => $body,
			'extensions' => $client->syncer()->preview( $uid ),
		);
	}

	/**
	 * Events the Opt in report would carry: what is queued, then the grant (no sequence number is used up).
	 *
	 * @param Client              $client  Client.
	 * @param array<string,mixed> $state   State with the grant applied.
	 * @param array<string,mixed> $product Product.
	 * @return array<int,array<string,mixed>> Events.
	 */
	private static function events( Client $client, array $state, array $product ) {
		$events   = Queue::all();
		$events[] = array(
			'id'      => Queue::new_id(),
			'seq'     => (int) $client->store()->get( 'seq' ) + 1,
			'time'    => gmdate( 'Y-m-d\TH:i:s\Z', $client->now() ),
			'type'    => 'consent.granted',
			'plugin'  => (string) $product['slug'],
			'version' => (string) $product['version'],
			'data'    => Bodies::granted_data( $state ),
		);

		return array_slice( $events, 0, Config::MAX_EVENTS );
	}

	/**
	 * Panel markup (a modal dialog, hidden until opened; the script fills it from the preview op).
	 *
	 * @param array<string,string> $vars Placeholders.
	 * @return string HTML.
	 */
	public static function panel( array $vars ) {
		ob_start();
		?>
		<div class="wcxbc-preview" hidden data-wcxbc-preview role="dialog" aria-modal="true" aria-labelledby="wcxbc-preview-title">
			<div class="wcxbc-preview-box">
				<h3 id="wcxbc-preview-title"><?php echo esc_html( Texts::get( 'what_we_send_panel.title' ) ); ?></h3>
				<p><?php echo esc_html( Texts::get( 'what_we_send_panel.intro_before_save', $vars ) ); ?></p>
				<pre class="wcxbc-json" data-wcxbc-preview-json></pre>
				<div data-wcxbc-preview-ext-wrap hidden>
					<h4><?php echo esc_html( Texts::get( 'what_we_send_panel.plugin_list_heading' ) ); ?></h4>
					<pre class="wcxbc-json" data-wcxbc-preview-ext></pre>
				</div>
				<p><button type="button" class="wcxbc-bt wcxbc-bt-out" data-wcxbc-close-preview><?php echo esc_html( Texts::get( 'what_we_send_panel.button_close' ) ); ?></button></p>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
