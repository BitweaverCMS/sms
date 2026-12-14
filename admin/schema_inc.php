<?php
global $gBitInstaller;

$gBitInstaller->registerPackageInfo( SMS_PKG_NAME, array(
	'description'  => 'Gateway-neutral SMS broker with recipient consent records and a delivery log.',
	'license'      => '<a href="http://www.gnu.org/licenses/licenses.html#LGPL">LGPL</a>',
	'version'      => '0.2',
	'state'        => 'beta',
	'dependencies' => '',
) );

// One row per opt-in. A revoked row is kept for the audit trail; a later opt-in adds a new row.
// purpose: what the recipient agreed to receive (e.g. order_updates, auth).
// source:  where the opt-in happened (checkout, account, admin).
// disclosure_text: the exact wording shown when the recipient agreed.
$tables = array(
	'sms_consent' => "
		consent_id I4 PRIMARY,
		phone_e164 C(20) NOTNULL,
		purpose C(32) NOTNULL,
		user_id I4,
		orders_id I4,
		source C(32) NOTNULL,
		disclosure_text X,
		ip_address C(45),
		consented_at T NOTNULL,
		revoked_at T,
		revoked_source C(32)
	",
	// One row per send attempt. Message bodies are never stored.
	// status: sent, failed, suppressed (not live), no_consent, invalid_phone, disabled, no_gateway; incoming texts (purpose inbound): in_stop, in_start, in_help, in_other.
	'sms_message_log' => "
		message_id I4 PRIMARY,
		phone_e164 C(20),
		purpose C(32),
		user_id I4,
		orders_id I4,
		gateway C(32),
		provider_message_id C(128),
		status C(32) NOTNULL,
		error_text C(255),
		created_at T NOTNULL
	",
);

foreach( array_keys( $tables ) as $tableName ) {
	$gBitInstaller->registerSchemaTable( SMS_PKG_NAME, $tableName, $tables[$tableName] );
}

$gBitInstaller->registerSchemaSequences( SMS_PKG_NAME, array(
	'sms_consent_id_seq' => array( 'start' => 1 ),
	'sms_message_id_seq' => array( 'start' => 1 ),
) );

$gBitInstaller->registerSchemaIndexes( SMS_PKG_NAME, array(
	'sms_consent_phone_idx' => array( 'table' => 'sms_consent', 'cols' => 'phone_e164,purpose', 'opts' => NULL ),
	'sms_consent_user_idx'  => array( 'table' => 'sms_consent', 'cols' => 'user_id', 'opts' => NULL ),
	'sms_message_phone_idx' => array( 'table' => 'sms_message_log', 'cols' => 'phone_e164,created_at', 'opts' => NULL ),
	'sms_message_order_idx' => array( 'table' => 'sms_message_log', 'cols' => 'orders_id', 'opts' => NULL ),
) );

$gBitInstaller->registerUserPermissions( SMS_PKG_NAME, array(
	array( 'p_sms_admin', 'Can configure SMS gateways and view consent and message logs', 'admin', SMS_PKG_NAME ),
) );

$gBitInstaller->registerPreferences( SMS_PKG_NAME, array(
	array( SMS_PKG_NAME, 'sms_default_gateway', 'twilio' ),
) );
?>
