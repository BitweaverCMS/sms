<?php
/**
 * {sms_opt_in_offered order=$order assign=smsOffered} — TRUE when the checkout opt-in is offered
 * for this order: offer switched on and the order's address in an offered country (sms_opt_in_countries).
 */
function smarty_function_sms_opt_in_offered( $pParams, &$pSmarty = NULL ) {
	require_once( SMS_PKG_CLASS_PATH.'SmsOptIn.php' );
	$offered = !empty( $pParams['order'] ) && SmsOptIn::isOfferedForOrder( $pParams['order'] );
	if( !empty( $pParams['assign'] ) ) {
		$pSmarty->assign( $pParams['assign'], $offered );
		return '';
	}
	return $offered ? '1' : '';
}
