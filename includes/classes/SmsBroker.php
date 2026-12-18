<?php
require_once( SMS_PKG_CLASS_PATH.'SmsGatewayInterface.php' );
require_once( SMS_PKG_CLASS_PATH.'SmsConsent.php' );

class SmsBroker {
	// Built lazily by buildRegistry(). Built-in entries: name => class string.
	// Externally registered entries: name => ['class' => ..., 'file' => ...].
	private static $mRegistry        = array();
	private static $mRegistryBuilt   = FALSE;
	private static $mPendingExternal = array();

	private static $mInstances = array();

	private function __construct() {}

	// Scan gateways/ directory and process any pre-registered external gateways.
	// Idempotent — safe to call multiple times.
	private static function buildRegistry(): void {
		if( self::$mRegistryBuilt ) return;
		self::$mRegistryBuilt = TRUE;

		foreach( glob( SMS_PKG_CLASS_PATH.'gateways/*SmsGateway.php' ) as $file ) {
			require_once( $file );
			$class = basename( $file, '.php' );
			if( class_exists( $class ) && is_a( $class, 'SmsGatewayInterface', TRUE ) ) {
				$name = $class::getGatewayName();
				if( $name !== '' ) {
					self::$mRegistry[$name] = $class;
				}
			}
		}

		foreach( self::$mPendingExternal as $entry ) {
			require_once( $entry['file'] );
			self::$mRegistry[$entry['name']] = array( 'class' => $entry['class'], 'file' => $entry['file'] );
		}
	}

	// Register a gateway from outside this package.
	// If called before registry is built, the entry is queued and processed during buildRegistry().
	// $pFile must be the full filesystem path to the class file.
	public static function registerGateway( string $pName, string $pClass, string $pFile ): void {
		if( self::$mRegistryBuilt ) {
			require_once( $pFile );
			self::$mRegistry[$pName] = array( 'class' => $pClass, 'file' => $pFile );
		} else {
			self::$mPendingExternal[] = array( 'name' => $pName, 'class' => $pClass, 'file' => $pFile );
		}
	}

	// Load a gateway class file and return the class name, or null if unknown.
	private static function loadGatewayClass( string $pGatewayName ): ?string {
		self::buildRegistry();
		if( !isset( self::$mRegistry[$pGatewayName] ) ) {
			return NULL;
		}
		$entry = self::$mRegistry[$pGatewayName];
		if( is_string( $entry ) ) {
			// Built-in: class already required by buildRegistry()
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

	// Broker-level config keys only (not gateway keys).
	// Used by getBrokerConfigKeys() and getAllConfigKeys().
	private static function brokerKeys(): array {
		self::buildRegistry();
		$gatewayOptions = array();
		foreach( array_keys( self::$mRegistry ) as $name ) {
			$class = self::loadGatewayClass( $name );
			if( $class ) {
				$gatewayOptions[$name] = $class::getGatewayLabel();
			}
		}
		return array(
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
			'sms_brand_name' => array(
				'label' => 'Brand Name (starts every text, e.g. "Brand: ...")',
				'type'  => 'text',
			),
			'sms_opt_in_enabled' => array(
				'label'   => 'Offer Text Message Opt-In To Customers',
				'type'    => 'select',
				'options' => array( '' => 'No', '1' => 'Yes' ),
			),
			'sms_opt_in_countries' => array(
				'label' => 'Offer The Opt-In Only For These Countries (country codes, comma separated; empty means US,CA; ALL means every country)',
				'type'  => 'text',
			),
			'sms_terms_url' => array(
				'label' => 'Terms Page URL (linked from the opt-in)',
				'type'  => 'text',
			),
			'sms_privacy_url' => array(
				'label' => 'Privacy Policy URL (linked from the opt-in)',
				'type'  => 'text',
			),
			'sms_status_text_names' => array(
				'label' => 'Text Customers Automatically When Order Status Changes To (status names, comma separated, e.g. Shipped)',
				'type'  => 'text',
			),
			'sms_help_text' => array(
				'label' => 'HELP Reply Text',
				'type'  => 'text',
			),
		);
	}

	// Returns broker-level config key definitions only.
	public static function getBrokerConfigKeys(): array {
		return self::brokerKeys();
	}

	// Returns per-gateway config key definitions grouped by gateway.
	// [ name => ['label' => '...', 'keys' => [...]] ]
	public static function getGatewayConfigKeys(): array {
		self::buildRegistry();
		$result = array();
		foreach( array_keys( self::$mRegistry ) as $name ) {
			$class = self::loadGatewayClass( $name );
			if( $class ) {
				$result[$name] = array(
					'label' => $class::getGatewayLabel(),
					'keys'  => $class::getConfigKeys(),
				);
			}
		}
		return $result;
	}

	// Returns all config key definitions: broker-level keys merged with every registered gateway's keys.
	// The admin save loop calls this to know which keys to persist.
	public static function getAllConfigKeys(): array {
		$keys = self::brokerKeys();
		self::buildRegistry();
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
		self::buildRegistry();
		$options = array();
		foreach( array_keys( self::$mRegistry ) as $name ) {
			$class = self::loadGatewayClass( $name );
			if( $class ) {
				$options[$name] = $class::getGatewayLabel();
			}
		}
		return $options;
	}

	// Returns ['number' => raw string, 'iso2' => 'US']: billing phone, else delivery phone, else a phone from
	// the customer's saved addresses (default address first), when commerce's CommerceCustomer is loaded.
	public static function resolvePhone( $pOrder ): ?array {
		$candidates = array( $pOrder->billing ?? NULL, $pOrder->delivery ?? NULL ); // delivery can be FALSE
		$customerId = $pOrder->customer['customers_id'] ?? ( $pOrder->customer['user_id'] ?? NULL );
		if( $customerId && class_exists( 'CommerceCustomer' ) && ( $addresses = CommerceCustomer::getAddressesFromId( $customerId ) ) ) {
			$isDefault = function( $a ) { return in_array( $a['entry_primary'] ?? NULL, array( TRUE, 't', 1, '1' ), TRUE ); }; // Postgres returns 't'/'f'
			usort( $addresses, function( $a, $b ) use ( $isDefault ) { return (int)$isDefault( $b ) <=> (int)$isDefault( $a ); } );
			$candidates = array_merge( $candidates, $addresses );
		}
		foreach( $candidates as $address ) {
			if( is_array( $address ) && trim( (string)( $address['telephone'] ?? '' ) ) !== '' ) {
				return array(
					'number' => trim( $address['telephone'] ),
					'iso2'   => !empty( $address['countries_iso_code_2'] ) ? strtoupper( $address['countries_iso_code_2'] ) : 'US',
				);
			}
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

	// The one send path. Every outbound text goes through here so the consent gate,
	// the brand prefix, not-live suppression and the message log cannot be skipped.
	//
	// $pOptions:
	//   purpose     — SmsConsent::PURPOSE_*; the recipient must have opted in to it (default order_updates)
	//   user_id     — recipient's user, for the log
	//   orders_id   — related order, for the log
	//   gateway     — gateway name; NULL uses sms_default_gateway
	//   admin_test  — TRUE only from the admin Test Send form: skips the master switch,
	//                 consent and not-live suppression; still logged
	//
	// Returns [ 'success' => bool, 'status' => log status, 'error' => ?string, 'e164' => ?string ].
	// 'suppressed' (site not live) reports success so callers treat it like a send.
	public static function send( string $pRawPhone, string $pIso2, string $pBody, array $pOptions = array() ): array {
		global $gBitSystem;

		$purpose   = BitBase::getParameter( $pOptions, 'purpose', SmsConsent::PURPOSE_ORDER_UPDATES );
		$adminTest = !empty( $pOptions['admin_test'] );
		$gatewayName = BitBase::getParameter( $pOptions, 'gateway' );
		$logHash = array(
			'purpose'   => $adminTest ? 'admin_test' : $purpose,
			'user_id'   => BitBase::getParameter( $pOptions, 'user_id' ),
			'orders_id' => BitBase::getParameter( $pOptions, 'orders_id' ),
		);

		if( !$adminTest && !$gBitSystem->getConfig( 'sms_enabled' ) ) {
			// Master switch off: nothing is attempted and nothing is logged.
			return self::sendResult( FALSE, 'disabled', 'SMS is disabled in the SMS settings.' );
		}

		$e164 = self::formatE164( $pRawPhone, $pIso2 );
		if( !$e164 ) {
			self::logAttempt( $logHash + array( 'status' => 'invalid_phone', 'error_text' => 'Not a valid number for region '.strtoupper( $pIso2 ) ) );
			return self::sendResult( FALSE, 'invalid_phone', 'Phone "'.$pRawPhone.'" could not be validated for region '.strtoupper( $pIso2 ).'.' );
		}
		$logHash['phone_e164'] = $e164;

		if( !$adminTest && !SmsConsent::hasConsent( $e164, $purpose ) ) {
			self::logAttempt( $logHash + array( 'status' => 'no_consent' ) );
			return self::sendResult( FALSE, 'no_consent', $e164.' has not opted in to text messages ('.$purpose.').', $e164 );
		}

		$body = self::brandBody( $pBody );

		if( !$adminTest && !$gBitSystem->isLive() && !$gBitSystem->getConfig( 'sms_send_when_not_live' ) ) {
			self::logAttempt( $logHash + array( 'status' => 'suppressed' ) );
			error_log( 'SMS [suppressed - site not live] to '.$e164.( $logHash['orders_id'] ? ' order #'.$logHash['orders_id'] : '' ) );
			return self::sendResult( TRUE, 'suppressed', NULL, $e164 );
		}

		$gateway = self::getInstance( $gatewayName );
		if( !$gateway ) {
			$gatewayLabel = $gatewayName ?? $gBitSystem->getConfig( 'sms_default_gateway', 'default' );
			self::logAttempt( $logHash + array( 'status' => 'no_gateway', 'gateway' => $gatewayLabel ) );
			return self::sendResult( FALSE, 'no_gateway', 'SMS gateway "'.$gatewayLabel.'" not found.', $e164 );
		}
		$logHash['gateway'] = $gateway::getGatewayName();

		if( $gateway->send( $e164, $body ) ) {
			self::logAttempt( $logHash + array( 'status' => 'sent', 'provider_message_id' => $gateway->getLastMessageId() ) );
			return self::sendResult( TRUE, 'sent', NULL, $e164 );
		}
		$error = $gateway->getLastError();
		self::logAttempt( $logHash + array( 'status' => 'failed', 'error_text' => $error ) );
		return self::sendResult( FALSE, 'failed', $error, $e164 );
	}

	// Sends an order text to the order's billing (then delivery) phone, or to an admin-entered
	// number. The recipient must have opted in to order updates. Errors go in $pOrder->mErrors['sms'].
	// $pPhoneOverride — raw phone entered by an admin; the order's country is the region hint.
	public static function notify( $pOrder, string $pMessage, ?string $pGatewayName = NULL, ?string $pPhoneOverride = NULL ): bool {
		if( $pPhoneOverride !== NULL ) {
			$phoneInfo = array( 'number' => $pPhoneOverride, 'iso2' => self::getOrderRegion( $pOrder ) );
		} elseif( !( $phoneInfo = self::resolvePhone( $pOrder ) ) ) {
			$pOrder->mErrors['sms'] = 'No phone number on billing or delivery address.';
			return FALSE;
		}

		$result = self::send( $phoneInfo['number'], $phoneInfo['iso2'], $pMessage, array(
			'purpose'   => SmsConsent::PURPOSE_ORDER_UPDATES,
			'orders_id' => $pOrder->mOrdersId ?? NULL,
			'user_id'   => $pOrder->customer['user_id'] ?? NULL,
			'gateway'   => $pGatewayName,
		) );
		if( !$result['success'] ) {
			$pOrder->mErrors['sms'] = $result['error'];
		}
		return $result['success'];
	}

	// Admin Test Send — any number, no consent check, never suppressed. Logged as admin_test.
	public static function sendTest( string $pRawPhone, string $pIso2, string $pMessage, ?string $pGatewayName = NULL ): array {
		$result = self::send( $pRawPhone, $pIso2, $pMessage, array( 'admin_test' => TRUE, 'gateway' => $pGatewayName ) );
		return array( 'success' => $result['success'], 'error' => $result['error'] );
	}

	// Prefixes the configured brand ("Brand: ...") unless the body already starts with it.
	// Carriers expect every text to name the sender.
	public static function brandBody( string $pBody ): string {
		global $gBitSystem;
		$body  = trim( $pBody );
		$brand = trim( (string)$gBitSystem->getConfig( 'sms_brand_name', '' ) );
		if( $brand !== '' && stripos( $body, $brand ) !== 0 ) {
			$body = $brand.': '.$body;
		}
		return $body;
	}

	// Recent send attempts, newest first. $pFilter keys: phone_e164, orders_id, max_records (default 100).
	public static function getMessageLog( array $pFilter = array() ): array {
		global $gBitDb;
		$where = array();
		$bindVars = array();
		foreach( array( 'phone_e164', 'orders_id' ) as $col ) {
			if( !empty( $pFilter[$col] ) ) {
				$where[] = "`$col` = ?";
				$bindVars[] = $pFilter[$col];
			}
		}
		$sql = "SELECT * FROM `".BIT_DB_PREFIX."sms_message_log`".( $where ? ' WHERE '.implode( ' AND ', $where ) : '' )." ORDER BY `created_at` DESC, `message_id` DESC";
		$rs = $gBitDb->query( $sql, $bindVars, (int)BitBase::getParameter( $pFilter, 'max_records', 100 ) );
		$ret = array();
		while( $rs && ( $row = $rs->fetchRow() ) ) {
			$ret[] = $row;
		}
		return $ret;
	}

	// Country of an E.164 number (e.g. US, CA, AU), or NULL when unknown.
	public static function getPhoneRegion( string $pE164 ): ?string {
		try {
			$util = \libphonenumber\PhoneNumberUtil::getInstance();
			$region = $util->getRegionCodeForNumber( $util->parse( $pE164, 'US' ) );
			return $region ? strtoupper( $region ) : NULL;
		} catch( \libphonenumber\NumberParseException $e ) {
			return NULL;
		}
	}

	public static function getOrderRegion( $pOrder ): string {
		if( !empty( $pOrder->billing['countries_iso_code_2'] ) ) {
			return strtoupper( $pOrder->billing['countries_iso_code_2'] );
		}
		if( !empty( $pOrder->delivery ) && !empty( $pOrder->delivery['countries_iso_code_2'] ) ) {
			return strtoupper( $pOrder->delivery['countries_iso_code_2'] );
		}
		return 'US';
	}

	private static function sendResult( bool $pSuccess, string $pStatus, ?string $pError, ?string $pE164 = NULL ): array {
		return array( 'success' => $pSuccess, 'status' => $pStatus, 'error' => $pError, 'e164' => $pE164 );
	}

	// Logs an inbound text (status in_stop, in_start, in_help, in_other). The body is not stored.
	public static function logInbound( array $pHash ): void {
		self::logAttempt( $pHash + array( 'purpose' => 'inbound' ) );
	}

	private static function logAttempt( array $pHash ): void {
		global $gBitDb;
		$gBitDb->query(
			"INSERT INTO `".BIT_DB_PREFIX."sms_message_log`
				( `message_id`, `phone_e164`, `purpose`, `user_id`, `orders_id`, `gateway`, `provider_message_id`, `status`, `error_text`, `created_at` )
			VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ".$gBitDb->NOW()." )",
			array(
				(int)$gBitDb->GenID( 'sms_message_id_seq' ),
				$pHash['phone_e164'] ?? NULL,
				$pHash['purpose'] ?? NULL,
				is_numeric( $pHash['user_id'] ?? NULL ) ? (int)$pHash['user_id'] : NULL,
				is_numeric( $pHash['orders_id'] ?? NULL ) ? (int)$pHash['orders_id'] : NULL,
				$pHash['gateway'] ?? NULL,
				isset( $pHash['provider_message_id'] ) ? substr( $pHash['provider_message_id'], 0, 128 ) : NULL,
				$pHash['status'],
				isset( $pHash['error_text'] ) ? substr( $pHash['error_text'], 0, 255 ) : NULL,
			)
		);
	}
}
?>
