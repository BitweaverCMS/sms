<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );

class TwilioSmsGateway implements SmsGatewayInterface {
	const GATEWAY_NAME = 'twilio';

	public static function getGatewayName(): string {
		return self::GATEWAY_NAME;
	}

	public static function getGatewayLabel(): string {
		return 'Twilio';
	}

	public static function getConfigKeys(): array {
		return array(
			'sms_twilio_from_number' => array(
				'label' => 'Twilio From Number (E.164)',
				'type'  => 'text',
			),
			'sms_twilio_account_sid' => array(
				'label' => 'Twilio Account SID',
				'type'  => 'text',
			),
			'sms_twilio_auth_token' => array(
				'label' => 'Twilio Auth Token',
				'type'  => 'text',
			),
		);
	}

	private string $mFromNumber;
	private string $mAccountSid;
	private string $mAuthToken;
	private ?string $mLastError = NULL;
	private ?string $mLastMessageId = NULL;

	public function __construct() {
		global $gBitSystem;
		$this->mFromNumber  = $gBitSystem->getConfig( 'sms_twilio_from_number', '' );
		$this->mAccountSid  = $gBitSystem->getConfig( 'sms_twilio_account_sid', '' );
		$this->mAuthToken   = $gBitSystem->getConfig( 'sms_twilio_auth_token', '' );
	}

	public function send( string $pToE164, string $pBody ): bool {
		$this->mLastError = NULL;
		$this->mLastMessageId = NULL;
		if( empty( $this->mAccountSid ) || empty( $this->mAuthToken ) || empty( $this->mFromNumber ) ) {
			$this->mLastError = 'Twilio gateway is not fully configured (missing SID, auth token, or from number).';
			return FALSE;
		}
		$url    = 'https://api.twilio.com/2010-04-01/Accounts/'.$this->mAccountSid.'/Messages.json';
		$params = http_build_query( array(
			'From' => $this->mFromNumber,
			'To'   => $pToE164,
			'Body' => $pBody,
		));
		$context = stream_context_create( array(
			'http' => array(
				'method'        => 'POST',
				'header'        => "Authorization: Basic ".base64_encode( $this->mAccountSid.':'.$this->mAuthToken )."\r\n".
				                   "Content-Type: application/x-www-form-urlencoded\r\n".
				                   "Content-Length: ".strlen( $params )."\r\n",
				'content'       => $params,
				'timeout'       => 15,
				'ignore_errors' => TRUE,
			),
		));
		$response = @file_get_contents( $url, FALSE, $context );
		if( $response === FALSE ) {
			$this->mLastError = 'Twilio API request failed (no response).';
			return FALSE;
		}
		$decoded = json_decode( $response, TRUE );
		if( !empty( $decoded['code'] ) ) {
			$this->mLastError = 'Twilio error '.$decoded['code'].': '.( $decoded['message'] ?? 'unknown' );
			return FALSE;
		}
		if( empty( $decoded['sid'] ) ) {
			$this->mLastError = 'Twilio returned no message SID.';
			return FALSE;
		}
		$this->mLastMessageId = $decoded['sid'];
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
