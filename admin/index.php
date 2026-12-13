<?php
require_once( '../../kernel/includes/setup_inc.php' );
$gBitSystem->verifyPackage( 'sms' );
$gBitSystem->verifyPermission( 'p_bitcommerce_admin' );

require_once( SMS_PKG_CLASS_PATH.'SmsBroker.php' );

$feedback = array();

if( count( $_POST ) > 1 ) {
	$gBitUser->verifyTicket();
}

$configKeys = SmsBroker::getAllConfigKeys();

if( !empty( $_POST['save_config'] ) ) {
	foreach( array_keys( $configKeys ) as $key ) {
		$gBitSystem->storeConfig( $key, isset( $_POST[$key] ) ? trim( $_POST[$key] ) : '', SMS_PKG_NAME );
	}
	$feedback['success'] = 'SMS configuration saved.';
}

if( !empty( $_POST['send_test'] ) ) {
	$testPhone   = trim( $_POST['test_phone'] ?? '' );
	$testRegion  = strtoupper( trim( $_POST['test_region'] ?? 'US' ) );
	$testMsg     = trim( $_POST['test_message'] ?? 'SMS gateway test.' );
	$testGateway = !empty( $_POST['test_gateway'] ) ? $_POST['test_gateway'] : NULL;
	if( $testPhone ) {
		$testResult = SmsBroker::sendTest( $testPhone, $testRegion, $testMsg, $testGateway );
		if( $testResult['success'] ) {
			$feedback['success'] = 'Test SMS sent to '.$testPhone.' via '.( $testGateway ?? 'default gateway' ).'.';
		} else {
			$feedback['error'] = 'Test SMS failed: '.$testResult['error'];
		}
	} else {
		$feedback['error'] = 'Please enter a phone number for the test.';
	}
}

$currentConfig = array();
foreach( array_keys( $configKeys ) as $key ) {
	$currentConfig[$key] = $gBitSystem->getConfig( $key, '' );
}

$gBitSmarty->assign( 'brokerKeys',       SmsBroker::getBrokerConfigKeys() );
$gBitSmarty->assign( 'gatewayConfigKeys', SmsBroker::getGatewayConfigKeys() );
$gBitSmarty->assign( 'currentConfig',    $currentConfig );
$gBitSmarty->assign( 'gatewayOptions',   SmsBroker::getGatewayOptions() );
$gBitSmarty->assignByRef( 'feedback', $feedback );

$gBitSystem->display( 'bitpackage:sms/admin_sms_config.tpl', 'SMS Gateway Configuration' );
?>
