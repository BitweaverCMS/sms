<?php
/**
 * {sms_order_phone order=$order assign=smsPhone} — the order's phone for prefilling a text field:
 * billing, else delivery, else the customer's saved addresses (SmsBroker::resolvePhone()). Empty when none.
 */
function smarty_function_sms_order_phone( $pParams, &$pSmarty = NULL ) {
	require_once( SMS_PKG_CLASS_PATH.'SmsBroker.php' );
	$phoneInfo = !empty( $pParams['order'] ) && is_object( $pParams['order'] ) ? SmsBroker::resolvePhone( $pParams['order'] ) : NULL;
	$phone = $phoneInfo ? $phoneInfo['number'] : '';
	if( !empty( $pParams['assign'] ) ) {
		$pSmarty->assign( $pParams['assign'], $phone );
		return '';
	}
	return htmlspecialchars( $phone );
}
