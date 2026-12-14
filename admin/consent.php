<?php
// Admin: text message opt-ins and the send log, searchable by phone, order or user.
require_once( '../../kernel/includes/setup_inc.php' );
$gBitSystem->verifyPackage( 'sms' );
$gBitSystem->verifyPermission( 'p_sms_admin' );
require_once( SMS_PKG_CLASS_PATH.'SmsInbound.php' );

$feedback = array();
if( !empty( $_POST['revoke_phone'] ) ) {
	$gBitUser->verifyTicket();
	$count = SmsConsent::revoke( (string)$_POST['revoke_phone'], NULL, SmsConsent::SOURCE_ADMIN );
	$feedback['success'] = 'Stopped texts to '.$_POST['revoke_phone'].' ('.$count.' opt-ins).';
}

$filter = array();
$phone = trim( (string)BitBase::getParameter( $_REQUEST, 'phone', '' ) );
if( $phone !== '' ) {
	$filter['phone_e164'] = SmsBroker::formatE164( $phone, 'US' ) ?? $phone;
}
foreach( array( 'orders_id', 'user_id' ) as $key ) {
	if( BitBase::verifyId( BitBase::getParameter( $_REQUEST, $key ) ) ) {
		$filter[$key] = (int)$_REQUEST[$key];
	}
}

$gBitSmarty->assign( 'consents', SmsConsent::getList( $filter + array( 'max_records' => 100 ) ) );
// The log has no user column filter; phone and order filters apply.
$gBitSmarty->assign( 'messageLog', isset( $filter['user_id'] ) && count( $filter ) == 1 ? array() : SmsBroker::getMessageLog( array_intersect_key( $filter, array( 'phone_e164' => 1, 'orders_id' => 1 ) ) + array( 'max_records' => 200 ) ) );
$gBitSmarty->assign( 'filter', $filter );
$gBitSmarty->assign( 'search', array( 'phone' => $phone, 'orders_id' => $filter['orders_id'] ?? '', 'user_id' => $filter['user_id'] ?? '' ) );
$gBitSmarty->assign( 'webhookUrl', SmsInbound::getWebhookUrl( $gBitSystem->getConfig( 'sms_default_gateway', 'twilio' ) ) );
$gBitSmarty->assign( 'feedback', $feedback );
$gBitSystem->display( 'bitpackage:sms/admin_sms_consent.tpl', 'Text Message Opt-Ins And Send Log', array( 'display_mode' => 'admin' ) );
