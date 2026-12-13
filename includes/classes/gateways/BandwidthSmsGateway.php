<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );

// Bandwidth Messaging API v2 — https://messaging.bandwidth.com/api/v2/users/{accountId}/messages
// Auth: HTTP Basic (API token : API secret). Body: JSON. Response: JSON with id on success.
class BandwidthSmsGateway implements SmsGatewayInterface {
	const GATEWAY_NAME = 'bandwidth';
	const API_BASE     = 'https://messaging.bandwidth.com/api/v2/users/';

	public static function getGatewayName(): string {
		return self::GATEWAY_NAME;
	}

	public static function getGatewayLabel(): string {
		return 'Bandwidth';
	}

	public static function getConfigKeys(): array {
		return array(
			'sms_bandwidth_from_number' => array(
				'label' => 'Bandwidth From Number (E.164)',
				'type'  => 'text',
			),
			'sms_bandwidth_account_id' => array(
				'label' => 'Bandwidth Account ID',
				'type'  => 'text',
			),
			'sms_bandwidth_application_id' => array(
				'label' => 'Bandwidth Application ID',
				'type'  => 'text',
			),
			'sms_bandwidth_api_token' => array(
				'label' => 'Bandwidth API Token',
				'type'  => 'text',
			),
			'sms_bandwidth_api_secret' => array(
				'label' => 'Bandwidth API Secret',
				'type'  => 'password',
			),
		);
	}

	private string $mFromNumber;
	private string $mAccountId;
	private string $mApplicationId;
	private string $mApiToken;
	private string $mApiSecret;
	private ?string $mLastError = NULL;
	private ?string $mLastMessageId = NULL;

	public function __construct() {
		global $gBitSystem;
		$this->mFromNumber     = $gBitSystem->getConfig( 'sms_bandwidth_from_number', '' );
		$this->mAccountId      = $gBitSystem->getConfig( 'sms_bandwidth_account_id', '' );
		$this->mApplicationId  = $gBitSystem->getConfig( 'sms_bandwidth_application_id', '' );
		$this->mApiToken       = $gBitSystem->getConfig( 'sms_bandwidth_api_token', '' );
		$this->mApiSecret      = $gBitSystem->getConfig( 'sms_bandwidth_api_secret', '' );
	}

	public function send( string $pToE164, string $pBody ): bool {
		$this->mLastError = NULL;
		$this->mLastMessageId = NULL;

		if( empty( $this->mAccountId ) || empty( $this->mApplicationId ) || empty( $this->mApiToken ) || empty( $this->mApiSecret ) || empty( $this->mFromNumber ) ) {
			$this->mLastError = 'Bandwidth gateway is not fully configured (missing account ID, application ID, credentials, or from number).';
			return FALSE;
		}

		$url     = self::API_BASE.$this->mAccountId.'/messages';
		$payload = json_encode( array(
			'to'            => array( $pToE164 ),
			'from'          => $this->mFromNumber,
			'text'          => $pBody,
			'applicationId' => $this->mApplicationId,
		));

		$context = stream_context_create( array(
			'http' => array(
				'method'        => 'POST',
				'header'        => "Authorization: Basic ".base64_encode( $this->mApiToken.':'.$this->mApiSecret )."\r\n".
				                   "Content-Type: application/json\r\n".
				                   "Content-Length: ".strlen( $payload )."\r\n",
				'content'       => $payload,
				'timeout'       => 15,
				'ignore_errors' => TRUE,
			),
		));

		$response = @file_get_contents( $url, FALSE, $context );
		if( $response === FALSE ) {
			$this->mLastError = 'Bandwidth API request failed (no response).';
			return FALSE;
		}

		$decoded = json_decode( $response, TRUE );
		if( empty( $decoded['id'] ) ) {
			$detail = !empty( $decoded['detail'] ) ? $decoded['detail']
			        : ( !empty( $decoded['description'] ) ? $decoded['description'] : $response );
			$this->mLastError = 'Bandwidth error: '.$detail;
			return FALSE;
		}

		$this->mLastMessageId = (string)$decoded['id'];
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
