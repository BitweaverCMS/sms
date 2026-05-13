<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );

class SmsBroker {
	// Built-in gateways: name => class name (file resolved from gateways/ subdir).
	// External gateways added via registerGateway() use ['class'=>..., 'file'=>...].
	private static $mRegistry = array(
		'anveo'  => 'AnveoSmsGateway',
		'twilio' => 'TwilioSmsGateway',
	);

	private static $mInstances = array();

	private function __construct() {}

	// Register a gateway from outside this package.
	// $pFile must be the full filesystem path to the class file.
	public static function registerGateway( string $pName, string $pClass, string $pFile ): void {
		self::$mRegistry[$pName] = array( 'class' => $pClass, 'file' => $pFile );
	}

	// Load a gateway class file and return the class name, or null if unknown.
	private static function loadGatewayClass( string $pGatewayName ): ?string {
		if( !isset( self::$mRegistry[$pGatewayName] ) ) {
			return NULL;
		}
		$entry = self::$mRegistry[$pGatewayName];
		if( is_string( $entry ) ) {
			require_once( SMS_PKG_CLASS_PATH.'gateways/'.$entry.'.php' );
			return $entry;
		}
		require_once( $entry['file'] );
		return $entry['class'];
	}

	// Returns a cached gateway instance. Uses sms_default_gateway config when null.
	public static function getInstance( ?string $pGatewayName = NULL ): ?SmsGatewayInterface {
		global $gBitSystem;
		if( $pGatewayName === NULL ) {
			$pGatewayName = $gBitSystem->getConfig( 'sms_default_gateway', 'anveo' );
		}
		if( !isset( self::$mInstances[$pGatewayName] ) ) {
			$class = self::loadGatewayClass( $pGatewayName );
			if( !$class ) {
				return NULL;
			}
			self::$mInstances[$pGatewayName] = new $class();
		}
		return self::$mInstances[$pGatewayName];
	}

	// Returns all config key definitions: broker-level keys merged with every registered gateway's keys.
	// The admin page calls this to build its form — no config keys are defined anywhere else.
	public static function getAllConfigKeys(): array {
		// Build gateway label map for the default_gateway select
		$gatewayOptions = array();
		foreach( array_keys( self::$mRegistry ) as $name ) {
			$class = self::loadGatewayClass( $name );
			if( $class ) {
				$gatewayOptions[$name] = $class::getGatewayLabel();
			}
		}

		$keys = array(
			'sms_enabled' => array(
				'label'   => 'Enable SMS Notifications',
				'type'    => 'select',
				'options' => array( '' => '— Disabled —', '1' => 'Enabled' ),
			),
			'sms_default_gateway' => array(
				'label'   => 'Default Gateway',
				'type'    => 'select',
				'options' => $gatewayOptions,
			),
			'sms_send_when_not_live' => array(
				'label'   => 'Send SMS when site is not live',
				'type'    => 'select',
				'options' => array( '' => 'No — suppress and log only', '1' => 'Yes — send to real numbers' ),
			),
		);

		foreach( array_keys( self::$mRegistry ) as $name ) {
			$class = self::loadGatewayClass( $name );
			if( $class ) {
				$keys = array_merge( $keys, $class::getConfigKeys() );
			}
		}

		return $keys;
	}

	// Returns a list of registered gateway names => labels for UI selectors.
	public static function getGatewayOptions(): array {
		$options = array();
		foreach( array_keys( self::$mRegistry ) as $name ) {
			$class = self::loadGatewayClass( $name );
			if( $class ) {
				$options[$name] = $class::getGatewayLabel();
			}
		}
		return $options;
	}

	// Returns ['number' => raw string, 'iso2' => 'US'] — billing first, delivery as fallback.
	public static function resolvePhone( $pOrder ): ?array {
		if( !empty( $pOrder->billing['telephone'] ) ) {
			return array(
				'number' => $pOrder->billing['telephone'],
				'iso2'   => !empty( $pOrder->billing['countries_iso_code_2'] ) ? strtoupper( $pOrder->billing['countries_iso_code_2'] ) : 'US',
			);
		}
		// delivery can be boolean false when no shipping address exists
		if( !empty( $pOrder->delivery ) && !empty( $pOrder->delivery['telephone'] ) ) {
			return array(
				'number' => $pOrder->delivery['telephone'],
				'iso2'   => !empty( $pOrder->delivery['countries_iso_code_2'] ) ? strtoupper( $pOrder->delivery['countries_iso_code_2'] ) : 'US',
			);
		}
		return NULL;
	}

	// Parses a raw phone number with the ISO-3166-1 alpha-2 region hint and returns E.164 or null.
	public static function formatE164( string $pRawPhone, string $pIso2 ): ?string {
		try {
			$util   = \libphonenumber\PhoneNumberUtil::getInstance();
			$parsed = $util->parse( $pRawPhone, strtoupper( $pIso2 ) );
			if( $util->isValidNumber( $parsed ) ) {
				return $util->format( $parsed, \libphonenumber\PhoneNumberFormat::E164 );
			}
		} catch( \libphonenumber\NumberParseException $e ) {
			// fall through
		}
		return NULL;
	}

	// Sends an SMS for an order status update via the specified (or default) gateway.
	// When the site is not live, sending is suppressed unless sms_send_when_not_live is set.
	// $pGatewayName — null uses the configured default gateway.
	// $pPhoneOverride — raw phone string entered by the admin; when set it overrides order phone
	//   resolution. The order's country ISO is still used for E.164 formatting.
	public static function notify( $pOrder, string $pMessage, ?string $pGatewayName = NULL, ?string $pPhoneOverride = NULL ): bool {
		global $gBitSystem;

		if( !$gBitSystem->getConfig( 'sms_enabled' ) ) {
			return FALSE;
		}

		if( !$gBitSystem->isLive() && !$gBitSystem->getConfig( 'sms_send_when_not_live' ) ) {
			error_log( 'SMS [suppressed — site not live] Order #'.$pOrder->mOrdersId.': '.$pMessage );
			return TRUE;
		}

		if( $pPhoneOverride !== NULL ) {
			// Admin entered a specific number — use order's country for region hint
			$iso2 = !empty( $pOrder->billing['countries_iso_code_2'] ) ? strtoupper( $pOrder->billing['countries_iso_code_2'] )
			      : ( !empty( $pOrder->delivery ) && !empty( $pOrder->delivery['countries_iso_code_2'] ) ? strtoupper( $pOrder->delivery['countries_iso_code_2'] ) : 'US' );
			$e164 = self::formatE164( $pPhoneOverride, $iso2 );
			if( !$e164 ) {
				$pOrder->mErrors['sms'] = 'Phone "'.$pPhoneOverride.'" could not be validated for region '.$iso2.'.';
				return FALSE;
			}
		} else {
			$phoneInfo = self::resolvePhone( $pOrder );
			if( !$phoneInfo ) {
				$pOrder->mErrors['sms'] = 'No phone number on billing or delivery address.';
				return FALSE;
			}
			$e164 = self::formatE164( $phoneInfo['number'], $phoneInfo['iso2'] );
			if( !$e164 ) {
				$pOrder->mErrors['sms'] = 'Phone "'.$phoneInfo['number'].'" could not be validated for region '.$phoneInfo['iso2'].'.';
				return FALSE;
			}
		}

		$gateway = self::getInstance( $pGatewayName );
		if( !$gateway ) {
			$pOrder->mErrors['sms'] = 'SMS gateway "'.( $pGatewayName ?? 'default' ).'" not found in registry.';
			return FALSE;
		}

		$result = $gateway->send( $e164, $pMessage );
		if( !$result ) {
			$pOrder->mErrors['sms'] = $gateway->getLastError();
		}
		return $result;
	}

	// Admin test helper — sends to an arbitrary number, bypasses order resolution.
	// $pGatewayName = null uses the default gateway.
	public static function sendTest( string $pRawPhone, string $pIso2, string $pMessage, ?string $pGatewayName = NULL ): array {
		$result = array( 'success' => FALSE, 'error' => NULL );

		$e164 = self::formatE164( $pRawPhone, $pIso2 );
		if( !$e164 ) {
			$result['error'] = 'Phone "'.$pRawPhone.'" is not valid for region '.$pIso2.'.';
			return $result;
		}

		$gateway = self::getInstance( $pGatewayName );
		if( !$gateway ) {
			$result['error'] = 'Gateway "'.( $pGatewayName ?? 'default' ).'" not found.';
			return $result;
		}

		$result['success'] = $gateway->send( $e164, $pMessage );
		if( !$result['success'] ) {
			$result['error'] = $gateway->getLastError();
		}
		return $result;
	}
}
?>
