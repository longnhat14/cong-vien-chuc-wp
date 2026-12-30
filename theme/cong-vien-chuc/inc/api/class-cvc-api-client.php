<?php
/**
 * Generic HTTP client cho Laravel Public/User API.
 * Mọi domain service phải gọi Laravel qua lớp này, không tự viết
 * wp_remote_get()/wp_remote_post() rải rác trong template.
 *
 * Phase 10: thêm post()/put()/patch() + tham số $token cho request cần
 * xác thực (Sanctum Bearer) - CHỈ thêm method mới, không đổi hành vi
 * get() công khai đã có từ trước (Phase 1-4B).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trả về base URL của Laravel API.
 *
 * Ưu tiên hằng số CVC_API_BASE_URL (khai báo qua wp-config.php /
 * WORDPRESS_CONFIG_EXTRA cho môi trường cụ thể - local dùng
 * host.docker.internal, production dùng domain thật). Nếu chưa cấu hình,
 * fallback về domain production - không bao giờ để trống hoặc nhận URL
 * từ input người dùng.
 */
function cvc_api_base_url(): string {
	if ( defined( 'CVC_API_BASE_URL' ) && CVC_API_BASE_URL ) {
		return CVC_API_BASE_URL;
	}

	return 'https://api.congvienchuc.com';
}

final class CVC_Api_Client {

	/**
	 * Cache trong 1 request để tránh gọi trùng cùng URL nhiều lần - CHỈ
	 * áp dụng cho GET công khai (không token), vì response GET có token
	 * phụ thuộc user hiện tại (không nên cache chung key với public GET,
	 * và bản thân mỗi request PHP-FPM là 1 user duy nhất nên nguy cơ rất
	 * thấp, nhưng vẫn cố ý loại trừ cho rõ ràng - xem get()).
	 *
	 * @var array<string, array>
	 */
	private static array $memo = array();

	private string $base_url;
	private int $timeout;

	public function __construct( ?string $base_url = null, int $timeout = 5 ) {
		$this->base_url = $base_url ?? cvc_api_base_url();
		$this->timeout  = $timeout;
	}

	/**
	 * Gọi GET tới Laravel API.
	 *
	 * @param string               $path  Ví dụ '/api/courses' hoặc '/api/courses/{slug}'.
	 * @param array<string, mixed> $query Query params (đã được sanitize bởi caller).
	 * @param string|null          $token Sanctum bearer token - truyền khi cần gọi endpoint
	 *                                    user-scoped (VD /api/recommendations). null = public.
	 *
	 * @return array{
	 *     ok: bool,
	 *     status: int,
	 *     error: string|null,
	 *     data: mixed,
	 * }
	 */
	public function get( string $path, array $query = array(), ?string $token = null ): array {
		$url = $this->build_url( $path, $query );

		if ( null === $token && array_key_exists( $url, self::$memo ) ) {
			return self::$memo[ $url ];
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => $this->timeout,
				'headers' => $this->headers( $token ),
			)
		);

		$result = $this->handle_response( $response );

		if ( null === $token ) {
			self::$memo[ $url ] = $result;
		}

		return $result;
	}

	/**
	 * POST JSON body tới Laravel API - dùng cho auth (login/register),
	 * action ghi (dismiss match, engagement event, answer câu hỏi...).
	 *
	 * @param array<string, mixed> $body
	 */
	public function post( string $path, array $body = array(), ?string $token = null ): array {
		return $this->send( 'POST', $path, $body, $token );
	}

	/**
	 * @param array<string, mixed> $body
	 */
	public function put( string $path, array $body = array(), ?string $token = null ): array {
		return $this->send( 'PUT', $path, $body, $token );
	}

	/**
	 * DELETE tới Laravel API - dùng cho bookmark destroy.
	 */
	public function delete( string $path, ?string $token = null ): array {
		return $this->send( 'DELETE', $path, array(), $token );
	}

	/**
	 * @param array<string, mixed> $body
	 */
	/**
	 * POST multipart/form-data (tải tệp lên admin API - Phase 13). $fields
	 * có thể chứa mảng 1 cấp; $files dạng name => [đường dẫn tạm, tên tệp,
	 * mime]. Với cập nhật dùng $fields['_method'] = 'PUT' (Laravel không đọc
	 * tệp trong request PUT multipart).
	 *
	 * @param array<string, mixed>                             $fields
	 * @param array<string, array{0: string, 1: string, 2: string}> $files
	 */
	public function post_multipart( string $path, array $fields, array $files, ?string $token = null ): array {
		$boundary = 'cvc' . wp_generate_password( 24, false );
		$eol      = "\r\n";
		$body     = '';

		foreach ( $fields as $name => $value ) {
			$values = is_array( $value ) ? $value : array( $value );
			$key    = is_array( $value ) ? $name . '[]' : $name;
			foreach ( $values as $v ) {
				if ( null === $v ) {
					continue;
				}
				$body .= '--' . $boundary . $eol
					. 'Content-Disposition: form-data; name="' . $key . '"' . $eol . $eol
					. ( is_bool( $v ) ? ( $v ? '1' : '0' ) : (string) $v ) . $eol;
			}
		}

		foreach ( $files as $name => $file ) {
			$contents = file_get_contents( $file[0] );
			if ( false === $contents ) {
				continue;
			}
			$filename = str_replace( array( '"', "\r", "\n" ), '', $file[1] );
			$body    .= '--' . $boundary . $eol
				. 'Content-Disposition: form-data; name="' . $name . '"; filename="' . $filename . '"' . $eol
				. 'Content-Type: ' . $file[2] . $eol . $eol
				. $contents . $eol;
		}

		$body .= '--' . $boundary . '--' . $eol;

		$response = wp_remote_request(
			$this->build_url( $path, array() ),
			array(
				'method'  => 'POST',
				'timeout' => max( $this->timeout, 60 ),
				'headers' => array_merge(
					$this->headers( $token ),
					array( 'Content-Type' => 'multipart/form-data; boundary=' . $boundary )
				),
				'body'    => $body,
			)
		);

		return $this->handle_response( $response );
	}

	private function send( string $method, string $path, array $body, ?string $token ): array {
		$url = $this->build_url( $path, array() );

		$response = wp_remote_request(
			$url,
			array(
				'method'  => $method,
				'timeout' => $this->timeout,
				'headers' => array_merge(
					$this->headers( $token ),
					array( 'Content-Type' => 'application/json' )
				),
				'body'    => wp_json_encode( $body, JSON_UNESCAPED_UNICODE ),
			)
		);

		return $this->handle_response( $response );
	}

	/**
	 * @return array<string, string>
	 */
	private function headers( ?string $token ): array {
		$headers = array( 'Accept' => 'application/json' );

		if ( null !== $token && '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
			// 30/12/2026: quản trị "xem như" cộng tác viên (Bàn làm việc, chỉ GET; backend kiểm quyền + ghi audit).
			if ( ! empty( $GLOBALS['cvc_view_as'] ) ) {
				$headers['X-CVC-View-As'] = (string) (int) $GLOBALS['cvc_view_as'];
			}
		}

		/*
		 * Mọi request API đi ra từ máy chủ WordPress nên backend chỉ thấy 1 IP
		 * -> throttle (đăng nhập, đăng ký, mini quiz) thành giới hạn chung cho
		 * toàn site. Gửi kèm IP thật của người dùng + khóa bí mật dùng chung
		 * (CVC_PROXY_KEY trong wp-config.php, CVC_PROXY_KEY trong .env Laravel)
		 * để backend tính giới hạn theo từng người. Không có khóa thì không gửi.
		 */
		if ( defined( 'CVC_PROXY_KEY' ) && is_string( CVC_PROXY_KEY ) && '' !== CVC_PROXY_KEY ) {
			$client_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';

			if ( filter_var( $client_ip, FILTER_VALIDATE_IP ) ) {
				$headers['X-CVC-Proxy-Key'] = CVC_PROXY_KEY;
				$headers['X-CVC-Client-IP'] = $client_ip;
				// 24/12/2026: mã thiết bị (cookie ngẫu nhiên cvc_did) - backend ghi thiết bị đăng nhập.
				if ( function_exists( 'cvc_device_id' ) && '' !== cvc_device_id() ) {
					$headers['X-CVC-Device'] = cvc_device_id();
				}
				// 28/10/2026: user-agent thật (nhật ký đăng nhập: thiết bị / trình duyệt).
				$client_ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( preg_replace( '/[\r\n]+/', ' ', (string) $_SERVER['HTTP_USER_AGENT'] ), 0, 400 ) : '';
				if ( '' !== $client_ua ) {
					$headers['X-CVC-Client-UA'] = $client_ua;
				}
			}
		}

		return $headers;
	}

	private function build_url( string $path, array $query ): string {
		$url = rtrim( $this->base_url, '/' ) . '/' . ltrim( $path, '/' );

		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		return $url;
	}

	/**
	 * @param array|WP_Error $response
	 */
	private function handle_response( $response ): array {
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'     => false,
				'status' => 0,
				'error'  => $response->get_error_message(),
				'data'   => null,
			);
		}

		$status  = (int) wp_remote_retrieve_response_code( $response );
		$body    = wp_remote_retrieve_body( $response );
		$decoded = ( '' !== $body ) ? json_decode( $body, true ) : null;

		if ( $status < 200 || $status >= 300 ) {
			$message = ( is_array( $decoded ) && isset( $decoded['message'] ) )
				? (string) $decoded['message']
				: sprintf( 'API request failed with status %d.', $status );

			return array(
				'ok'     => false,
				'status' => $status,
				'error'  => $message,
				'data'   => $decoded,
			);
		}

		if ( null === $decoded ) {
			return array(
				'ok'     => false,
				'status' => $status,
				'error'  => 'API trả về JSON không hợp lệ hoặc rỗng.',
				'data'   => null,
			);
		}

		return array(
			'ok'     => true,
			'status' => $status,
			'error'  => null,
			'data'   => $decoded,
		);
	}
}
