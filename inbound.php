<?php
// Provider webhook for inbound texts: https://<site>/sms/inbound.php?gateway=twilio
// No login; the provider's signature is checked before anything is recorded.
require_once( '../kernel/includes/setup_inc.php' );
require_once( SMS_PKG_CLASS_PATH.'SmsInbound.php' );

$gatewayName = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string)( $_GET['gateway'] ?? '' ) ) );
$gateway = ( $gBitSystem->isPackageActive( 'sms' ) && $gatewayName ) ? SmsBroker::getInstance( $gatewayName ) : NULL;
if( !( $gateway instanceof SmsInboundGatewayInterface ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
	http_response_code( 404 );
	exit;
}

$headers = array_change_key_case( function_exists( 'getallheaders' ) ? (array)getallheaders() : array(), CASE_LOWER );
$url = SmsInbound::getRequestUrl();
// A proxy may hand the request on as http; accept the https form of the same URL too.
if( !$gateway->validateInbound( $url, $_POST, $headers ) && !$gateway->validateInbound( preg_replace( '/^http:/', 'https:', $url ), $_POST, $headers ) ) {
	error_log( 'SMS inbound: signature check failed for gateway '.$gatewayName.' at '.$url );
	http_response_code( 403 );
	exit;
}

$reply = NULL;
if( $message = $gateway->parseInbound( $_POST ) ) {
	$reply = SmsInbound::handle( $gatewayName, $message['from'], $message['body'], $message['message_id'] );
}
$response = $gateway->inboundResponse( $reply );
header( 'Content-Type: '.$response['content_type'] );
echo $response['body'];
