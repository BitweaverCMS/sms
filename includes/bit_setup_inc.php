<?php
global $gBitSystem, $gLibertySystem;

$registerHash = array(
	'package_name' => 'sms',
	'package_path' => dirname( dirname( __FILE__ ) ).'/',
	'homeable'     => FALSE,
);
$gBitSystem->registerPackage( $registerHash );

if( $gBitSystem->isPackageActive( 'sms' ) ) {
	spl_autoload_register( function( $pClass ) {
		if( strncmp( $pClass, 'libphonenumber\\', 15 ) === 0 ) {
			// giggsey libphonenumber-for-php(-lite) uses PSR-4 under src/
			$file = BIT_ROOT_PATH.'config/externals/libphonenumber/src/'.str_replace( '\\', '/', substr( $pClass, 15 ) ).'.php';
			if( file_exists( $file ) ) {
				require_once( $file );
			}
		}
	});

	require_once( SMS_PKG_PATH.'includes/sms_lib.php' );
	$smsServiceHash = array();
	if( $gBitSystem->getConfig( 'sms_enabled' ) ) {
		$smsServiceHash['commerce_order_status_form_tpl'] = 'bitpackage:sms/commerce_order_status_sms.tpl';
		$smsServiceHash['commerce_order_status_function'] = 'sms_commerce_order_status';
		$smsServiceHash['commerce_account_tpl'] = 'bitpackage:sms/commerce_account_sms.tpl';
	}
	if( $gBitSystem->getConfig( 'sms_enabled' ) && $gBitSystem->getConfig( 'sms_opt_in_enabled' ) ) {
		require_once( SMS_PKG_CLASS_PATH.'SmsOptIn.php' );
		$smsServiceHash['commerce_checkout_confirmation_tpl'] = 'bitpackage:sms/commerce_checkout_opt_in.tpl';
		$smsServiceHash['commerce_checkout_process_function'] = 'sms_commerce_checkout_process';
		global $gBitSmarty;
		$gBitSmarty->assign( 'smsOptIn', SmsOptIn::getTemplateHash() );
	}
	if( $smsServiceHash ) {
		$gLibertySystem->registerService( 'sms', SMS_PKG_NAME, $smsServiceHash, array( 'description' => 'Text message opt-in and order texts' ) );
	}
}
?>
