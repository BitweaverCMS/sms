<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );

// Plivo REST SMS Gateway — https://api.plivo.com/v1/Account/{AUTH_ID}/Message/
// Auth: HTTP Basic (AUTH_ID:AUTH_TOKEN). Body: JSON. Response: JSON with message_uuid[].
class PlivoSmsGateway implements SmsGatewayInterface {
	const GATEWAY_NAME = 'plivo';
	const API_BASE     = 'https://api.plivo.com/v1/Account/';

	public static function getGatewayName(): string {
		return self::GATEWAY_NAME;
	}

	public static function getGatewayLabel(): string {
		return 'Plivo';
	}

	public static function getConfigKeys(): array {
		return array(
			'sms_plivo_from_number' => array(
				'label' => 'Plivo From Number (E.164)',
				'type'  => 'text',
			),
			'sms_plivo_auth_id' => array(
				'label' => 'Plivo Auth ID',
				'type'  => 'text',
			),
			'sms_plivo_auth_token' => array(
				'label' => 'Plivo Auth Token',
				'type'  => 'password',
			),
		);
	}

	private string $mFromNumber;
	private string $mAuthId;
	private string $mAuthToken;
	private ?string $mLastError = NULL;
	private ?string $mLastMessageId = NULL;

	public function __construct() {
		global $gBitSystem;
		$this->mFromNumber = $gBitSystem->getConfig( 'sms_plivo_from_number', '' );
		$this->mAuthId     = $gBitSystem->getConfig( 'sms_plivo_auth_id', '' );
		$this->mAuthToken  = $gBitSystem->getConfig( 'sms_plivo_auth_token', '' );
	}

	public function send( string $pToE164, string $pBody ): bool {
		$this->mLastError = NULL;
		$this->mLastMessageId = NULL;

		if( empty( $this->mAuthId ) || empty( $this->mAuthToken ) || empty( $this->mFromNumber ) ) {
			$this->mLastError = 'Plivo gateway is not fully configured (missing Auth ID, Auth Token, or from number).';
			return FALSE;
		}

		$url     = self::API_BASE.$this->mAuthId.'/Message/';
		$payload = json_encode( array(
			'src'  => $this->mFromNumber,
			'dst'  => $pToE164,
			'text' => $pBody,
		));

		$context = stream_context_create( array(
			'http' => array(
				'method'        => 'POST',
				'header'        => "Authorization: Basic ".base64_encode( $this->mAuthId.':'.$this->mAuthToken )."\r\n".
				                   "Content-Type: application/json\r\n".
				                   "Content-Length: ".strlen( $payload )."\r\n",
				'content'       => $payload,
				'timeout'       => 15,
				'ignore_errors' => TRUE,
			),
		));

		$response = @file_get_contents( $url, FALSE, $context );
		if( $response === FALSE ) {
			$this->mLastError = 'Plivo API request failed (no response).';
			return FALSE;
		}

		$decoded = json_decode( $response, TRUE );
		if( !empty( $decoded['error'] ) ) {
			$this->mLastError = 'Plivo error: '.$decoded['error'];
			return FALSE;
		}

		if( empty( $decoded['message_uuid'] ) ) {
			$this->mLastError = 'Plivo returned no message UUID.';
			return FALSE;
		}
		$this->mLastMessageId = is_array( $decoded['message_uuid'] ) ? (string)reset( $decoded['message_uuid'] ) : (string)$decoded['message_uuid'];
		return TRUE;
	}

	public function getLastError(): ?string {
		return $this->mLastError;
	}

	public function getLastMessageId(): ?string {
		return $this->mLastMessageId;
	}
}
?>
