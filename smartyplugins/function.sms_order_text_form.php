<?php
/**
 * {sms_order_text_form order=$gBitOrder} — assigns $smsOrderText for the admin "SMS Customer" box
 * (templates/commerce_order_status_sms.tpl): phone, active consent row, default message, field names.
 */
function smarty_function_sms_order_text_form( $pParams, &$pSmarty = NULL ) {
	require_once( SMS_PKG_CLASS_PATH.'SmsOrderTexts.php' );
	$hash = !empty( $pParams['order'] ) && is_object( $pParams['order'] ) ? SmsOrderTexts::getFormHash( $pParams['order'] ) : array();
	$pSmarty->assign( 'smsOrderText', $hash );
	return '';
}
