<?php
// Liberty service callbacks registered in bit_setup_inc.php.

// commerce_checkout_process_function: record a checkout opt-in once the order exists.
function sms_commerce_checkout_process( $pOrder, &$pHash ) {
	require_once( SMS_PKG_CLASS_PATH.'SmsOptIn.php' );
	SmsOptIn::recordCheckoutOptIn( $pOrder, (array)BitBase::getParameter( $pHash, 'request', array() ), BitBase::getParameter( $_SERVER, 'REMOTE_ADDR' ) );
}

// commerce_order_status_function: admin "SMS Customer" box and automatic status texts.
function sms_commerce_order_status( $pOrder, &$pHash ) {
	require_once( SMS_PKG_CLASS_PATH.'SmsOrderTexts.php' );
	SmsOrderTexts::handleStatus( $pOrder, $pHash );
}
?>
