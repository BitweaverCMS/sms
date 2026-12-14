<?php
// Recipient consent for text messages.
//
// Every send through SmsBroker checks hasConsent() for the recipient's number and the
// message purpose. A STOP reply revokes every purpose for that number (carrier rule),
// so revoke() with no purpose clears them all.
class SmsConsent {
	const PURPOSE_ORDER_UPDATES = 'order_updates';
	const PURPOSE_AUTH          = 'auth';

	const SOURCE_CHECKOUT = 'checkout';
	const SOURCE_ACCOUNT  = 'account';
	const SOURCE_ADMIN    = 'admin';
	const SOURCE_KEYWORD  = 'keyword';

	private function __construct() {}

	// Records an opt-in. Returns the consent_id, or NULL when the hash is incomplete.
	// An existing active opt-in for the same number and purpose is reused, not duplicated.
	// $pParamHash keys: phone_e164, purpose, source (required); user_id, orders_id,
	//   disclosure_text, ip_address (optional).
	public static function grant( array $pParamHash ): ?int {
		global $gBitDb;

		$phone   = BitBase::getParameter( $pParamHash, 'phone_e164' );
		$purpose = BitBase::getParameter( $pParamHash, 'purpose' );
		$source  = BitBase::getParameter( $pParamHash, 'source' );
		if( !self::isE164( $phone ) || empty( $purpose ) || empty( $source ) ) {
			return NULL;
		}

		if( $existingId = self::getActiveConsentId( $phone, $purpose ) ) {
			return $existingId;
		}

		$consentId = (int)$gBitDb->GenID( 'sms_consent_id_seq' );
		$gBitDb->query(
			"INSERT INTO `".BIT_DB_PREFIX."sms_consent`
				( `consent_id`, `phone_e164`, `purpose`, `user_id`, `orders_id`, `source`, `disclosure_text`, `ip_address`, `consented_at` )
			VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ".$gBitDb->NOW()." )",
			array(
				$consentId,
				$phone,
				$purpose,
				self::intOrNull( BitBase::getParameter( $pParamHash, 'user_id' ) ),
				self::intOrNull( BitBase::getParameter( $pParamHash, 'orders_id' ) ),
				$source,
				BitBase::getParameter( $pParamHash, 'disclosure_text' ),
				substr( (string)BitBase::getParameter( $pParamHash, 'ip_address', '' ), 0, 45 ) ?: NULL,
			)
		);
		return $consentId;
	}

	// Revokes active opt-ins for a number. NULL purpose revokes every purpose.
	// Returns the number of opt-ins revoked.
	public static function revoke( string $pPhoneE164, ?string $pPurpose, string $pSource ): int {
		global $gBitDb;

		$bindVars = array( $pSource, $pPhoneE164 );
		$purposeSql = '';
		if( $pPurpose !== NULL ) {
			$purposeSql = " AND `purpose` = ?";
			$bindVars[] = $pPurpose;
		}
		$gBitDb->query(
			"UPDATE `".BIT_DB_PREFIX."sms_consent`
			SET `revoked_at` = ".$gBitDb->NOW().", `revoked_source` = ?
			WHERE `phone_e164` = ? AND `revoked_at` IS NULL".$purposeSql,
			$bindVars
		);
		return (int)$gBitDb->Affected_Rows();
	}

	public static function hasConsent( string $pPhoneE164, string $pPurpose ): bool {
		return self::getActiveConsentId( $pPhoneE164, $pPurpose ) !== NULL;
	}

	// Active and revoked opt-ins for a number, newest first.
	public static function getForPhone( string $pPhoneE164 ): array {
		global $gBitDb;
		return $gBitDb->getAll(
			"SELECT * FROM `".BIT_DB_PREFIX."sms_consent` WHERE `phone_e164` = ? ORDER BY `consented_at` DESC",
			array( $pPhoneE164 )
		) ?: array();
	}

	// Active and revoked opt-ins recorded for a user, newest first.
	public static function getForUser( int $pUserId ): array {
		global $gBitDb;
		return $gBitDb->getAll(
			"SELECT * FROM `".BIT_DB_PREFIX."sms_consent` WHERE `user_id` = ? ORDER BY `consented_at` DESC",
			array( $pUserId )
		) ?: array();
	}

	// The newest number with an active opt-in for this order, else for this customer. NULL when none.
	public static function getActivePhone( ?int $pOrdersId, ?int $pUserId, string $pPurpose = self::PURPOSE_ORDER_UPDATES ): ?string {
		global $gBitDb;
		foreach( array( 'orders_id' => $pOrdersId, 'user_id' => $pUserId ) as $col => $id ) {
			if( $id ) {
				$phone = $gBitDb->getOne(
					"SELECT `phone_e164` FROM `".BIT_DB_PREFIX."sms_consent`
					WHERE `$col` = ? AND `purpose` = ? AND `revoked_at` IS NULL
					ORDER BY `consented_at` DESC",
					array( $id, $pPurpose )
				);
				if( $phone ) {
					return $phone;
				}
			}
		}
		return NULL;
	}

	// The active opt-in row for a number and purpose, or NULL.
	public static function getActive( string $pPhoneE164, string $pPurpose ): ?array {
		global $gBitDb;
		$row = $gBitDb->getRow(
			"SELECT * FROM `".BIT_DB_PREFIX."sms_consent`
			WHERE `phone_e164` = ? AND `purpose` = ? AND `revoked_at` IS NULL
			ORDER BY `consented_at` DESC",
			array( $pPhoneE164, $pPurpose )
		);
		return $row ?: NULL;
	}

	// Recent opt-ins, newest first. $pFilter keys: phone_e164, user_id, orders_id, max_records (default 50).
	public static function getList( array $pFilter = array() ): array {
		global $gBitDb;
		$where = array();
		$bindVars = array();
		foreach( array( 'phone_e164', 'user_id', 'orders_id' ) as $col ) {
			if( !empty( $pFilter[$col] ) ) {
				$where[] = "`$col` = ?";
				$bindVars[] = $pFilter[$col];
			}
		}
		$rs = $gBitDb->query( "SELECT * FROM `".BIT_DB_PREFIX."sms_consent`".( $where ? ' WHERE '.implode( ' AND ', $where ) : '' )." ORDER BY `consented_at` DESC, `consent_id` DESC", $bindVars, (int)BitBase::getParameter( $pFilter, 'max_records', 50 ) );
		$ret = array();
		while( $rs && ( $row = $rs->fetchRow() ) ) {
			$ret[] = $row;
		}
		return $ret;
	}

	private static function getActiveConsentId( string $pPhoneE164, string $pPurpose ): ?int {
		global $gBitDb;
		$id = $gBitDb->getOne(
			"SELECT `consent_id` FROM `".BIT_DB_PREFIX."sms_consent`
			WHERE `phone_e164` = ? AND `purpose` = ? AND `revoked_at` IS NULL
			ORDER BY `consented_at` DESC",
			array( $pPhoneE164, $pPurpose )
		);
		return $id ? (int)$id : NULL;
	}

	private static function isE164( $pPhone ): bool {
		return is_string( $pPhone ) && preg_match( '/^\+[1-9][0-9]{6,14}$/', $pPhone );
	}

	private static function intOrNull( $pValue ): ?int {
		return is_numeric( $pValue ) ? (int)$pValue : NULL;
	}
}
?>
