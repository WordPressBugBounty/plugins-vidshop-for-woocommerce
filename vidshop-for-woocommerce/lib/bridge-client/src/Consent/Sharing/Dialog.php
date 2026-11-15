<?php
/**
 * Small Opt out / Opt in dialog on the Plugins screen (WP admin look); the row link opens it.
 *
 * @package WPCreatix\BridgeClient
 */

namespace WPCreatix\BridgeClient\Consent\Sharing;

use WPCreatix\BridgeClient\Client;
use WPCreatix\BridgeClient\Config;
use WPCreatix\BridgeClient\Consent\Texts;

/**
 * Same ajax ops as the old settings panel: usage on or off, preview, erase.
 */
final class Dialog {

	/**
	 * Screens that show our row links.
	 *
	 * @var array<int,string>
	 */
	const SCREENS = array( 'plugins', 'plugins-network' );

	/**
	 * Client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Dialog for a client.
	 *
	 * @param Client $client Client.
	 */
	public function __construct( Client $client ) {
		$this->client = $client;
	}

	/**
	 * Whether this request is the Plugins screen of a user who may decide, with one of our plugins on it.
	 *
	 * @return bool True when the dialog belongs here.
	 */
	public function here() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return null !== $screen && in_array( (string) $screen->id, self::SCREENS, true ) && Link::allowed() && array() !== $this->client->products()->all();
	}

	/**
	 * Enqueue the dialog style and script (the base client script gives the ajax url and nonce).
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->here() ) {
			return;
		}

		wp_enqueue_style( 'wpcreatix-bridge-client-sharing', $this->client->asset_url( 'assets/sharing.css' ), array(), $this->client->lib() );
		wp_enqueue_script( 'wpcreatix-bridge-client-sharing', $this->client->asset_url( 'assets/sharing.js' ), array( 'wpcreatix-bridge-client' ), $this->client->lib(), true );
	}

	/**
	 * Print the dialog (admin_footer).
	 *
	 * @return void
	 */
	public function render() {
		if ( $this->here() ) {
			echo $this->html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes every value.
		}
	}

	/**
	 * Dialog markup: both modes are printed, the script shows the one that matches the link.
	 *
	 * @return string HTML.
	 */
	public function html() {
		$nonce = wp_create_nonce( Config::AJAX );
		$texts = array(
			'done-on'  => Texts::get( 'sharing_link.done_on' ),
			'done-off' => Texts::get( 'sharing_link.done_off' ),
			'error'    => Texts::get( 'sharing_link.error' ),
			'busy'     => Texts::get( 'sharing_link.button_busy' ),
			'close'    => Texts::get( 'sharing_link.button_close' ),
		);
		$attrs = '';

		foreach ( $texts as $key => $text ) {
			$attrs .= ' data-text-' . $key . '="' . esc_attr( $text ) . '"';
		}

		ob_start();
		?>
		<div class="wcxbc-sh" hidden data-wcxbc-sharing-dialog<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed keys, escaped values. ?>>
			<div class="wcxbc-sh-box" role="dialog" aria-modal="true" aria-labelledby="wcxbc-sh-title-out" aria-describedby="wcxbc-sh-desc-out" tabindex="-1" data-wcxbc-sharing-box>
				<button type="button" class="wcxbc-sh-x" aria-label="<?php echo esc_attr( Texts::get( 'sharing_link.button_close' ) ); ?>" data-wcxbc-sharing-close><span aria-hidden="true">&times;</span></button>
				<div data-wcxbc-sharing-step="main">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-wcxbc-sharing-form>
						<input type="hidden" name="action" value="<?php echo esc_attr( Config::AJAX ); ?>" />
						<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>" />
						<input type="hidden" name="op" value="usage" />
						<input type="hidden" name="via" value="" data-wcxbc-sharing-via />
						<input type="hidden" name="usage" value="0" data-wcxbc-sharing-usage />
						<div data-wcxbc-sharing-mode="out">
							<h2 class="wcxbc-sh-title" id="wcxbc-sh-title-out"><?php echo esc_html( Texts::get( 'sharing_link.opt_out_title' ) ); ?></h2>
							<p id="wcxbc-sh-desc-out"><?php echo esc_html( Texts::get( 'sharing_link.opt_out_body' ) ); ?></p>
						</div>
						<div data-wcxbc-sharing-mode="in">
							<h2 class="wcxbc-sh-title" id="wcxbc-sh-title-in"><?php echo esc_html( Texts::get( 'sharing_link.opt_in_title' ) ); ?></h2>
							<?php echo Parts::grant_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Parts escapes every value. ?>
						</div>
						<?php echo $this->links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- links() escapes every value. ?>
						<p class="wcxbc-sh-msg" role="status" aria-live="polite" data-wcxbc-sharing-message></p>
						<div class="wcxbc-sh-foot">
							<div class="wcxbc-sh-btns">
								<button type="submit" class="button" data-wcxbc-sharing-mode="out" data-wcxbc-sharing-submit><?php echo esc_html( Texts::get( 'sharing_link.button_opt_out' ) ); ?></button>
								<button type="submit" class="button button-primary" data-wcxbc-sharing-mode="in" data-wcxbc-sharing-submit><?php echo esc_html( Texts::get( 'sharing_link.button_allow' ) ); ?></button>
								<button type="button" class="button" data-wcxbc-sharing-close data-wcxbc-sharing-cancel><?php echo esc_html( Texts::get( 'sharing_link.button_cancel' ) ); ?></button>
							</div>
							<?php echo Parts::erase( $this->client ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Parts escapes every value. ?>
						</div>
					</form>
				</div>
				<?php echo $this->confirm( $nonce ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- confirm() escapes every value. ?>
			</div>
		</div>
		<p class="screen-reader-text" role="status" aria-live="polite" data-wcxbc-sharing-announce></p>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * "See exactly what is sent" and "Privacy policy", with the panel the first one opens.
	 *
	 * @return string HTML.
	 */
	private function links() {
		ob_start();
		?>
		<p class="wcxbc-sh-links">
			<button type="button" class="button-link" aria-expanded="false" aria-controls="wcxbc-sh-sent" data-wcxbc-sharing-sent><?php echo esc_html( Texts::get( 'sharing_link.preview_link' ) ); ?></button>
			<a href="<?php echo esc_url( Config::PRIVACY_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( Texts::get( 'sharing_link.privacy_link' ) ); ?></a>
		</p>
		<div class="wcxbc-sh-sent" id="wcxbc-sh-sent" hidden data-wcxbc-sharing-sent-panel>
			<div data-wcxbc-sharing-mode="out">
				<?php echo Parts::last( $this->client ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Parts escapes every value. ?>
			</div>
			<div data-wcxbc-sharing-mode="in">
				<p data-wcxbc-sharing-intro data-template="<?php echo esc_attr( Texts::get( 'what_we_send_panel.intro_before_save' ) ); ?>"></p>
				<pre class="wcxbc-json" tabindex="0" data-wcxbc-sharing-preview></pre>
				<div hidden data-wcxbc-sharing-preview-ext-wrap>
					<p class="wcxbc-sh-sub"><?php echo esc_html( Texts::get( 'what_we_send_panel.plugin_list_heading' ) ); ?></p>
					<pre class="wcxbc-json" tabindex="0" data-wcxbc-sharing-preview-ext></pre>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Delete my data confirm step (same texts as the old confirm box).
	 *
	 * @param string $nonce Ajax nonce.
	 * @return string HTML.
	 */
	private function confirm( $nonce ) {
		ob_start();
		?>
		<div hidden data-wcxbc-sharing-step="delete">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-wcxbc-sharing-form>
				<input type="hidden" name="action" value="<?php echo esc_attr( Config::AJAX ); ?>" />
				<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>" />
				<input type="hidden" name="op" value="erase" />
				<input type="hidden" name="via" value="" data-wcxbc-sharing-via />
				<h2 class="wcxbc-sh-title" id="wcxbc-sh-title-delete"><?php echo esc_html( Texts::get( 'sharing_link.delete_dialog.title' ) ); ?></h2>
				<p id="wcxbc-sh-desc-delete"><?php echo esc_html( Texts::get( 'sharing_link.delete_dialog.body' ) ); ?></p>
				<p class="wcxbc-sh-msg" role="status" aria-live="polite" data-wcxbc-sharing-message></p>
				<div class="wcxbc-sh-btns">
					<button type="submit" class="button wcxbc-sh-del" data-wcxbc-sharing-submit><?php echo esc_html( Texts::get( 'sharing_link.delete_dialog.button_confirm' ) ); ?></button>
					<button type="button" class="button" data-wcxbc-sharing-back data-wcxbc-sharing-cancel><?php echo esc_html( Texts::get( 'sharing_link.delete_dialog.button_cancel' ) ); ?></button>
				</div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
