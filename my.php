<?php
// Customer page: the numbers that get text messages from this site, and a button to stop them.
require_once( '../kernel/includes/setup_inc.php' );
$gBitSystem->verifyPackage( 'sms' );
if( !$gBitUser->isRegistered() ) {
	header( 'Location: '.USERS_PKG_URL.'signin.php' );
	die;
}
require_once( SMS_PKG_CLASS_PATH.'SmsOptIn.php' );

$feedback = array();
$userId = (int)$gBitUser->mUserId;

if( !empty( $_POST['stop_phone'] ) ) {
	$gBitUser->verifyTicket();
	$phone = (string)$_POST['stop_phone'];
	// Only a number this customer opted in with.
	if( in_array( $phone, array_column( SmsConsent::getForUser( $userId ), 'phone_e164' ), TRUE ) ) {
		SmsConsent::revoke( $phone, NULL, SmsConsent::SOURCE_ACCOUNT );
		$feedback['success'] = tra( 'Text messages to' ).' '.$phone.' '.tra( 'are stopped.' );
	} else {
		$feedback['error'] = tra( 'That number is not on your account.' );
	}
}

$active = array();
$stopped = array();
foreach( SmsConsent::getForUser( $userId ) as $row ) {
	if( empty( $row['revoked_at'] ) ) {
		$active[$row['phone_e164']] = $row;
	} elseif( !isset( $stopped[$row['phone_e164']] ) ) {
		$stopped[$row['phone_e164']] = $row;
	}
}
$stopped = array_diff_key( $stopped, $active );

$gBitSmarty->assign( 'smsActive', $active );
$gBitSmarty->assign( 'smsStopped', $stopped );
$gBitSmarty->assign( 'smsBrand', SmsOptIn::getBrandName() );
$gBitSmarty->assign( 'feedback', $feedback );
$gBitSystem->display( 'bitpackage:sms/sms_my.tpl', tra( 'Text Message Settings' ), array( 'display_mode' => 'display' ) );
