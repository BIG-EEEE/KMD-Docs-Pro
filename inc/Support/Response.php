<?php
/**
 * Response helper.
 *
 * @package KMD\DocsPro
 */

declare(strict_types=1);

namespace KMD\DocsPro\Support;

use WP_Error;
use WP_REST_Response;

/**
 * Small helpers for producing responses.
 *
 * The REST controller set (M8) builds {@see WP_REST_Response} objects; this
 * foundation helper standardises the two response shapes the plugin needs
 * before then — a REST envelope and an admin-AJAX JSON reply — so status codes
 * and body shape stay consistent across the codebase.
 */
final class Response {

	/**
	 * Build a successful REST response.
	 *
	 * @param mixed $data   Payload.
	 * @param int   $status HTTP status code.
	 */
	public function rest( mixed $data, int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response( $data, $status );
	}

	/**
	 * Build a REST error as a {@see WP_Error} with a status code.
	 *
	 * @param string $code    Machine-readable error code.
	 * @param string $message Human-readable message.
	 * @param int    $status  HTTP status code.
	 */
	public function rest_error( string $code, string $message, int $status = 400 ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * Emit a JSON success reply for admin-AJAX and end the request.
	 *
	 * @param mixed $data   Payload.
	 * @param int   $status HTTP status code.
	 */
	public function json_success( mixed $data = null, int $status = 200 ): void {
		wp_send_json_success( $data, $status );
	}

	/**
	 * Emit a JSON error reply for admin-AJAX and end the request.
	 *
	 * @param mixed $data   Payload / message.
	 * @param int   $status HTTP status code.
	 */
	public function json_error( mixed $data = null, int $status = 400 ): void {
		wp_send_json_error( $data, $status );
	}
}
