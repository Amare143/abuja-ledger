<?php
defined( 'ABSPATH' ) || exit;

/**
 * Public, read-only API: GET /wp-json/ledger/v1/businesses?search=&city=&category=&page=
 */
class Ledger_Rest {

	public static function hooks(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		$text = array(
			'type'              => 'string',
			'default'           => '',
			'maxLength'         => 100,
			'sanitize_callback' => 'sanitize_text_field',
			'validate_callback' => 'rest_validate_request_arg',
		);
		register_rest_route(
			'ledger/v1',
			'/businesses',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'businesses' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'search'   => $text,
					'city'     => $text,
					'category' => $text,
					'page'     => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
				),
			)
		);
	}

	public static function businesses( WP_REST_Request $request ): WP_REST_Response {
		$results  = Ledger_Businesses::search( $request->get_params() );
		$response = new WP_REST_Response( $results['items'] );
		$response->header( 'X-WP-Total', (string) $results['total'] );
		$response->header( 'X-WP-TotalPages', (string) $results['pages'] );
		return $response;
	}
}
