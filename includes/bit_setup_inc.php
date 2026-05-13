<?php
global $gBitSystem;

$registerHash = array(
	'package_name' => 'sms',
	'package_path' => dirname( dirname( __FILE__ ) ).'/',
	'homeable'     => FALSE,
);
$gBitSystem->registerPackage( $registerHash );

if( $gBitSystem->isPackageActive( 'sms' ) ) {
	spl_autoload_register( function( $pClass ) {
		if( strncmp( $pClass, 'libphonenumber\\', 15 ) === 0 ) {
			$file = BIT_ROOT_PATH.'config/externals/libphonenumber/'.str_replace( '\\', '/', substr( $pClass, 15 ) ).'.php';
			if( file_exists( $file ) ) {
				require_once( $file );
			}
		}
	});
}
?>
