<?php
// Liberty service callbacks registered in bit_setup_inc.php.

// commerce_checkout_process_function: record a checkout opt-in once the order exists.
function sms_commerce_checkout_process( $pOrder, &$pHash ) {
	require_once( SMS_PKG_CLASS_PATH.'SmsOptIn.php' );
	SmsOptIn::recordCheckoutOptIn( $pOrder, (array)BitBase::getParameter( $pHash, 'request', array() ), BitBase::getParameter( $_SERVER, 'REMOTE_ADDR' ) );
}
?>
