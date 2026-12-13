<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );

// Telnyx v2 SMS Gateway — https://api.telnyx.com/v2/messages
// Auth: Bearer token. Body: JSON. Response: JSON with data.id on success, errors[] on failure.
class TelnyxSmsGateway implements SmsGatewayInterface {
	const GATEWAY_NAME = 'telnyx';
	const API_URL      = 'https://api.telnyx.com/v2/messages';

	public static function getGatewayName(): string {
		return self::GATEWAY_NAME;
	}

	public static function getGatewayLabel(): string {
		return 'Telnyx';
	}

	public static function getConfigKeys(): array {
		return array(
			'sms_telnyx_from_number' => array(
				'label' => 'Telnyx From Number (E.164)',
				'type'  => 'text',
			),
			'sms_telnyx_api_key' => array(
				'label' => 'Telnyx API Key',
				'type'  => 'password',
			),
		);
	}

	private string $mFromNumber;
	private string $mApiKey;
	private ?string $mLastError = NULL;
	private ?string $mLastMessageId = NULL;

	public function __construct() {
		global $gBitSystem;
		$this->mFromNumber = $gBitSystem->getConfig( 'sms_telnyx_from_number', '' );
		$this->mApiKey     = $gBitSystem->getConfig( 'sms_telnyx_api_key', '' );
	}

	public function send( string $pToE164, string $pBody ): bool {
		$this->mLastError = NULL;
		$this->mLastMessageId = NULL;

		if( empty( $this->mApiKey ) || empty( $this->mFromNumber ) ) {
			$this->mLastError = 'Telnyx gateway is not fully configured (missing API key or from number).';
			return FALSE;
		}

		$payload = json_encode( array(
			'from' => $this->mFromNumber,
			'to'   => $pToE164,
			'text' => $pBody,
		));

		$context = stream_context_create( array(
			'http' => array(
				'method'        => 'POST',
				'header'        => "Authorization: Bearer ".$this->mApiKey."\r\n".
				                   "Content-Type: application/json\r\n".
				                   "Content-Length: ".strlen( $payload )."\r\n",
				'content'       => $payload,
				'timeout'       => 15,
				'ignore_errors' => TRUE,
			),
		));

		$response = @file_get_contents( self::API_URL, FALSE, $context );
		if( $response === FALSE ) {
			$this->mLastError = 'Telnyx API request failed (no response).';
			return FALSE;
		}

		$decoded = json_decode( $response, TRUE );
		if( !empty( $decoded['errors'] ) ) {
			$first = reset( $decoded['errors'] );
			$this->mLastError = 'Telnyx error: '.( $first['detail'] ?? $first['title'] ?? 'unknown' );
			return FALSE;
		}

		if( empty( $decoded['data']['id'] ) ) {
			$this->mLastError = 'Telnyx returned no message id.';
			return FALSE;
		}
		$this->mLastMessageId = (string)$decoded['data']['id'];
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
