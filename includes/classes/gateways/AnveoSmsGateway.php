<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );

// Anveo HTTP SMS Gateway — https://www.anveo.com/api/v1.asp
// Response: caret-delimited string — result=success^error=^parts=N^fee=Z^smsid=XXX
class AnveoSmsGateway implements SmsGatewayInterface {
	const GATEWAY_NAME = 'anveo';
	const LIVE_URL     = 'https://www.anveo.com/api/v1.asp';
	const SANDBOX_URL = 'https://www.anveo.com/api/v1.asp'; // sandbox.anveo.com appears down; using live

	public static function getGatewayName(): string {
		return self::GATEWAY_NAME;
	}

	public static function getGatewayLabel(): string {
		return 'Anveo (voice.anveo.com)';
	}

	public static function getConfigKeys(): array {
		return array(
			'sms_anveo_from_number' => array(
				'label' => 'Anveo From Number (E.164)',
				'type'  => 'text',
			),
			'sms_anveo_userkey' => array(
				'label' => 'Anveo USERKEY',
				'type'  => 'text',
			),
		);
	}

	private string $mApiKey;
	private string $mFromNumber;
	private ?string $mLastError = NULL;
	private ?string $mLastMessageId = NULL;

	public function __construct() {
		global $gBitSystem;
		$this->mApiKey     = $gBitSystem->getConfig( 'sms_anveo_userkey', '' );
		$this->mFromNumber = $gBitSystem->getConfig( 'sms_anveo_from_number', '' );
	}

	public function send( string $pToE164, string $pBody ): bool {
		global $gBitSystem;
		$this->mLastError = NULL;
		$this->mLastMessageId = NULL;

		if( empty( $this->mApiKey ) || empty( $this->mFromNumber ) ) {
			$this->mLastError = 'Anveo gateway is not configured (missing USERKEY or from number).';
			return FALSE;
		}

		$url    = $gBitSystem->isLive() ? self::LIVE_URL : self::SANDBOX_URL;
		$params = http_build_query( array(
			'apikey'      => $this->mApiKey,
			'action'      => 'sms',
			'from'        => $this->mFromNumber,
			'destination' => $pToE164,
			'message'     => $pBody,
		));

		$context = stream_context_create( array(
			'http' => array(
				'method'        => 'POST',
				'header'        => "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: ".strlen( $params )."\r\n",
				'content'       => $params,
				'timeout'       => 15,
				'ignore_errors' => TRUE,
			),
		));

		$response = @file_get_contents( $url, FALSE, $context );
		if( $response === FALSE ) {
			$this->mLastError = 'Anveo API request failed (no response).';
			return FALSE;
		}

		// Parse caret-delimited response
		$parsed = array();
		foreach( explode( '^', $response ) as $pair ) {
			if( strpos( $pair, '=' ) !== FALSE ) {
				list( $k, $v ) = explode( '=', $pair, 2 );
				$parsed[trim( $k )] = trim( $v );
			}
		}

		if( empty( $parsed['result'] ) || $parsed['result'] !== 'success' ) {
			$this->mLastError = 'Anveo error: '.( !empty( $parsed['error'] ) ? $parsed['error'] : $response );
			return FALSE;
		}

		$this->mLastMessageId = !empty( $parsed['smsid'] ) ? $parsed['smsid'] : NULL;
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
