<?php
/**
 * Video Tracking Controller
 *
 * @package VidShop
 */

namespace VSFW\REST_API\V1;

use VSFW\Models\Video_Model;
use VSFW\Models\Video_Session_Model;
use VSFW\Models\Video_Event_Model;
use VSFW\Models\Video_View_Time_Model;
use VSFW\Services\Settings;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Video Tracking Controller
 */
class Video_Tracking_Controller extends REST_Controller {

	/**
	 * Base route
	 *
	 * @var string
	 */
	protected $rest_base = 'videos';

	/**
	 * Most video keys read from one batch.
	 */
	const MAX_VIDEOS_PER_BATCH = 50;

	/**
	 * Most watch seconds counted per video in one batch.
	 */
	const MAX_WATCHING_TIME = 3600;

	/**
	 * Longest visitor id kept, the column size.
	 */
	const MAX_VISITOR_ID_LENGTH = 64;

	/**
	 * Register routes
	 */
	public function register_routes() {
		// Track batch video events and view time
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/track',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'track_videos_batch' ),
					'permission_callback' => array( $this, 'check_public_permission' ),
					'args'                => array(
						'videos'  => array(
							'required'    => true,
							'type'        => 'object',
							'description' => __( 'Object containing video data keyed by video ID.', 'vidshop-for-woocommerce' ),
						),
						'session' => array(
							'required'    => true,
							'type'        => 'object',
							'description' => __( 'Session information.', 'vidshop-for-woocommerce' ),
							'properties'  => array(
								'visitor_id' => array(
									'type'        => 'string',
									'required'    => true,
									'description' => __( 'Unique visitor ID (fingerprint).', 'vidshop-for-woocommerce' ),
								),
								'token'      => array(
									'type'        => 'string',
									'description' => __( 'Session token from previous request.', 'vidshop-for-woocommerce' ),
								),
								'storefront_id' => array(
									'type'        => 'integer',
									'description' => __( 'The saved storefront this session belongs to (0 for legacy shortcodes).', 'vidshop-for-woocommerce' ),
								),
							),
						),
					),
				),
			)
		);
	}

	/**
	 * Track batch video events and view time
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function track_videos_batch( $request ) {
		$videos_data  = $request->get_param( 'videos' );
		$session_data = (array) $request->get_param( 'session' );

		$visitor_id    = is_string( $session_data['visitor_id'] ?? null ) ? substr( sanitize_text_field( $session_data['visitor_id'] ), 0, self::MAX_VISITOR_ID_LENGTH ) : '';
		$session_token = is_string( $session_data['token'] ?? null ) ? sanitize_text_field( $session_data['token'] ) : '';
		$storefront_id = $this->public_storefront_id( $session_data['storefront_id'] ?? 0 );

		if ( empty( $visitor_id ) ) {
			return new WP_Error( 'missing_visitor_id', __( 'Visitor ID is required.', 'vidshop-for-woocommerce' ), array( 'status' => 400 ) );
		}

		$errors      = array();
		$batch       = array();
		$event_types = $this->allowed_event_types();

		// A real widget batch holds a handful of videos; extra keys are ignored.
		foreach ( array_slice( (array) $videos_data, 0, self::MAX_VIDEOS_PER_BATCH, true ) as $video_id => $video_data ) {
			$video_id   = absint( $video_id );
			$video_data = is_array( $video_data ) ? $video_data : array();
			$video      = $video_id ? Video_Model::find( $video_id ) : null;

			// Drafts and trash answer exactly like a missing id.
			if ( ! $video || 'published' !== $video->status ) {
				$errors[] = array(
					'video_id' => $video_id,
					'error'    => 'Video not found',
				);
				continue;
			}

			$events = array_values( array_unique( array_intersect( array_filter( (array) ( $video_data['events'] ?? array() ), 'is_string' ), $event_types ) ) );
			$time   = is_numeric( $video_data['watching_time'] ?? null ) ? (int) $video_data['watching_time'] : 0;

			$batch[ $video_id ] = array(
				'events'        => $events,
				'watching_time' => max( 0, min( self::MAX_WATCHING_TIME, $time ) ),
			);
		}

		$session = $session_token ? Video_Session_Model::where( 'session_token', '=', $session_token )->first() : null;

		if ( $session ) {
			$session->update_activity();
		} elseif ( $batch ) {
			// A new session only opens for a batch with a real video in it.
			$session = Video_Session_Model::create_session( $visitor_id, is_user_logged_in() ? get_current_user_id() : null, $storefront_id );
		}

		foreach ( $session ? $batch : array() as $video_id => $data ) {
			foreach ( $data['events'] as $event_type ) {
				// One row per session, video and event type.
				Video_Event_Model::first_or_create(
					array(
						'session_id' => $session->id,
						'video_id'   => $video_id,
						'event_type' => $event_type,
					)
				);
			}

			if ( $data['watching_time'] > 0 ) {
				Video_View_Time_Model::update_view_time( $session->id, $video_id, $data['watching_time'] );
			}
		}

		$response = array(
			'success' => true,
			'token'   => $session ? $session->session_token : null,
			'message' => __( 'Batch tracking data saved successfully.', 'vidshop-for-woocommerce' ),
		);

		if ( ! empty( $errors ) ) {
			$response['errors'] = $errors;
		}

		return new WP_REST_Response( $response, 200 );
	}

	/**
	 * Event types a shopper's browser may send; likes need a login unless the store allows anonymous likes.
	 *
	 * @return string[]
	 */
	private function allowed_event_types() {
		$settings = get_option( Settings::OPTION_NAME );
		$settings = is_array( $settings ) ? $settings : array();

		$types = array( 'view' );
		if ( is_user_logged_in() || rest_sanitize_boolean( $settings['allow_anonymous_likes'] ?? false ) ) {
			$types[] = 'like';
		}

		/**
		 * Filters the event types a shopper's browser may send to /videos/track.
		 *
		 * @param string[] $types Allowed types; `view`, plus `like` when likes are allowed.
		 */
		$types = (array) apply_filters( 'vsfw_video_event_types', $types );

		return self::clean_event_types( $types );
	}

	/**
	 * Keep only names that fit the event column: lowercase letters, digits and underscores.
	 *
	 * @param array $types Raw event types.
	 * @return string[]
	 */
	public static function clean_event_types( array $types ) {
		$clean = array();
		foreach ( $types as $type ) {
			if ( is_string( $type ) && preg_match( '/^[a-z0-9_]{1,32}$/', $type ) ) {
				$clean[] = $type;
			}
		}

		return array_values( array_unique( $clean ) );
	}
}
