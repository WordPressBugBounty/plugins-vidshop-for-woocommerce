<?php
/**
 * Parts of the sharing dialog that change after Opt out, Opt in or Delete (the ajax reply carries them again).
 *
 * @package WPCreatix\BridgeClient
 */

namespace WPCreatix\BridgeClient\Consent\Sharing;

use WPCreatix\BridgeClient\Client;
use WPCreatix\BridgeClient\Consent\Texts;

/**
 * The state holder, the last request sent and the Delete my data entry.
 */
final class Parts {

	/**
	 * The live parts in one holder; the script copies the state to every row link and swaps the blocks.
	 *
	 * @param Client $client Client.
	 * @return string HTML.
	 */
	public static function live( Client $client ) {
		$label = Link::label( $client->store()->usage() );

		return sprintf(
			'<div data-wcxbc-sharing-live data-state="%1$s" data-text="%2$s" data-aria="%3$s">%4$s%5$s</div>',
			esc_attr( $label['state'] ),
			esc_attr( $label['text'] ),
			esc_attr( $label['aria'] ),
			self::last( $client ),
			self::erase( $client )
		);
	}

	/**
	 * The exact last request sent (what Opt out mode shows under "See exactly what is sent").
	 *
	 * @param Client $client Client.
	 * @return string HTML.
	 */
	public static function last( Client $client ) {
		$store = $client->store();
		$last  = (string) $store->get( 'last_payload' );
		$at    = (int) $store->get( 'last_payload_at' );
		$date  = $at ? wp_date( (string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' ), $at ) : '';

		ob_start();
		?>
		<div data-wcxbc-sharing-last>
			<?php if ( '' === $last ) : ?>
				<p><?php echo esc_html( Texts::get( 'what_we_send_panel.empty' ) ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html( Texts::get( 'what_we_send_panel.intro_after_save', array( 'date' => (string) $date ) ) ); ?></p>
				<pre class="wcxbc-json" tabindex="0"><?php echo esc_html( self::pretty( $last ) ); ?></pre>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Delete my data: the quiet button, the "will try again" note while an erase waits, or nothing.
	 *
	 * @param Client $client Client.
	 * @return string HTML.
	 */
	public static function erase( Client $client ) {
		$store   = $client->store();
		$pending = (bool) $store->get( 'erase_pending' );

		ob_start();
		?>
		<div class="wcxbc-sh-erase" data-wcxbc-sharing-erase>
			<?php if ( $pending ) : ?>
				<p class="wcxbc-sh-note"><?php echo esc_html( Texts::get( 'sharing_link.delete_dialog.failed' ) ); ?></p>
			<?php elseif ( $store->registered() ) : ?>
				<button type="button" class="button-link wcxbc-sh-quiet" data-wcxbc-sharing-delete><?php echo esc_html( Texts::get( 'sharing_link.button_delete_data' ) ); ?></button>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Opt in mode text: line 1 of the plain usage text and its bullets, exactly as hashed.
	 *
	 * @return string HTML.
	 */
	public static function grant_text() {
		$lines   = Texts::plain_usage_lines();
		$bullets = Texts::usage_bullets( $lines );

		ob_start();
		?>
		<p class="wcxbc-sh-lead" id="wcxbc-sh-desc-in"><?php echo esc_html( isset( $lines[0] ) ? $lines[0] : '' ); ?><?php echo is_multisite() ? ' ' . esc_html( Texts::get( 'card.multisite_note' ) ) : ''; ?></p>
		<details class="wcxbc-sh-details">
			<summary><?php echo esc_html( Texts::get( 'sharing_link.details_label' ) ); ?></summary>
			<ul>
				<?php foreach ( $bullets as $bullet ) : ?>
					<li><?php echo esc_html( $bullet ); ?></li>
				<?php endforeach; ?>
			</ul>
		</details>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Pretty JSON of an encoded body for display.
	 *
	 * @param string $json Encoded body.
	 * @return string Pretty JSON.
	 */
	public static function pretty( $json ) {
		$data = json_decode( (string) $json );

		return null === $data ? '' : (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
}
