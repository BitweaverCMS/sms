<?php
require_once( SMS_PKG_CLASS_PATH.'SmsBroker.php' );
require_once( SMS_PKG_CLASS_PATH.'SmsInboundGatewayInterface.php' );

// Inbound texts: STOP-type words revoke every opt-in for the number, START-type words restore
// order updates for a number that opted in before, HELP-type words get sms_help_text.
// Providers such as Twilio answer STOP and START themselves (Advanced Opt-Out), so those get no reply
// from here; HELP is answered only when sms_help_text is set, otherwise the provider's HELP reply stands.
class SmsInbound {
	const STOP_WORDS  = array( 'STOP', 'STOPALL', 'UNSUBSCRIBE', 'CANCEL', 'END', 'QUIT', 'OPTOUT', 'REVOKE' );
	const START_WORDS = array( 'START', 'UNSTOP', 'YES', 'OPTIN' );
	const HELP_WORDS  = array( 'HELP', 'INFO' );

	private function __construct() {}

	// Returns 'stop', 'start', 'help' or 'other'.
	public static function getKeyword( string $pBody ): string {
		$word = strtoupper( preg_replace( '/[^A-Za-z]/', '', $pBody ) );
		if( in_array( $word, self::STOP_WORDS ) ) {
			return 'stop';
		} elseif( in_array( $word, self::START_WORDS ) ) {
			return 'start';
		} elseif( in_array( $word, self::HELP_WORDS ) ) {
			return 'help';
		}
		return 'other';
	}

	// Acts on one inbound text. Returns the reply text, or NULL for no reply.
	public static function handle( string $pGatewayName, string $pFrom, string $pBody, ?string $pMessageId = NULL ): ?string {
		global $gBitSystem;
		$e164 = SmsBroker::formatE164( $pFrom, 'US' ) ?? $pFrom;
		$keyword = self::getKeyword( $pBody );
		$reply = NULL;
		$note = NULL;

		switch( $keyword ) {
			case 'stop':
				$note = SmsConsent::revoke( $e164, NULL, SmsConsent::SOURCE_KEYWORD ).' opt-ins revoked';
				break;
			case 'start':
				// Only a number that opted in before; START alone is not a sign-up.
				$history = SmsConsent::getForPhone( $e164 );
				$previous = NULL;
				foreach( $history as $row ) {
					if( $row['purpose'] === SmsConsent::PURPOSE_ORDER_UPDATES ) {
						$previous = $row;
						break;
					}
				}
				if( $previous ) {
					SmsConsent::grant( array(
						'phone_e164'      => $e164,
						'purpose'         => SmsConsent::PURPOSE_ORDER_UPDATES,
						'source'          => SmsConsent::SOURCE_KEYWORD,
						'user_id'         => $previous['user_id'],
						'disclosure_text' => 'Replied '.strtoupper( trim( $pBody ) ).' to resume order and shipping texts.',
					) );
					$note = 'order updates restored';
				} else {
					$note = 'no earlier opt-in, nothing restored';
				}
				break;
			case 'help':
				$helpText = trim( (string)$gBitSystem->getConfig( 'sms_help_text', '' ) );
				if( $helpText !== '' ) {
					$reply = SmsBroker::brandBody( $helpText );
				}
				break;
		}

		SmsBroker::logInbound( array(
			'phone_e164'          => $e164,
			'gateway'             => $pGatewayName,
			'provider_message_id' => $pMessageId,
			'status'              => 'in_'.$keyword,
			'error_text'          => $note,
		) );
		return $reply;
	}

	// Full URL of the current request as the provider sees it (used in signature checks).
	public static function getRequestUrl(): string {
		$https = ( !empty( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] !== 'off' ) || ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) === 'https';
		return ( $https ? 'https' : 'http' ).'://'.( $_SERVER['HTTP_HOST'] ?? '' ).( $_SERVER['REQUEST_URI'] ?? '' );
	}

	// The URL to give the provider for inbound texts.
	public static function getWebhookUrl( string $pGatewayName ): string {
		return 'https://'.( $_SERVER['HTTP_HOST'] ?? 'your-site' ).SMS_PKG_URL.'inbound.php?gateway='.rawurlencode( $pGatewayName );
	}
}
?>
