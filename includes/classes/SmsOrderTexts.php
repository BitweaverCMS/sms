<?php
require_once( SMS_PKG_CLASS_PATH.'SmsBroker.php' );

// Order texts sent from an order status change (commerce_order_status_function):
//  - the admin "SMS Customer" box on the order status form, and
//  - an automatic text when the status changes to one named in sms_status_text_names.
// Both go through SmsBroker::send(), so only opted-in numbers receive them.
// Every text that is sent (or held back because the site is not live) adds a "📳" order history row.
class SmsOrderTexts {
	const FIELD_SEND    = 'sms_send';
	const FIELD_TO      = 'sms_to';
	const FIELD_MESSAGE = 'sms_message';
	const HISTORY_MARK  = '📳';

	private function __construct() {}

	// The number to text for an order: the opted-in number for this order or customer,
	// else the order's billing (then delivery) phone. Raw string, or NULL when there is none.
	public static function getOrderPhone( $pOrder ): ?string {
		if( $phone = SmsConsent::getActivePhone( (int)$pOrder->mOrdersId, self::getUserId( $pOrder ) ) ) {
			return $phone;
		}
		$phoneInfo = SmsBroker::resolvePhone( $pOrder );
		return $phoneInfo ? $phoneInfo['number'] : NULL;
	}

	public static function getDefaultMessage( $pOrder ): string {
		$name = !empty( $pOrder->billing['name'] ) ? $pOrder->billing['name'] : ( $pOrder->customer['name'] ?? '' );
		return 'Hello '.$name.', your order #'.$pOrder->mOrdersId.' has an update that needs your attention. Please check your email at '.( $pOrder->customer['email_address'] ?? '' ).'.';
	}

	public static function getStatusMessage( $pOrder, string $pStatusName ): string {
		return 'Your order #'.$pOrder->mOrdersId.' is now '.$pStatusName.'. '.$pOrder->getDisplayUrl();
	}

	// Status names that send a text automatically, lower case.
	public static function getAutoStatusNames(): array {
		global $gBitSystem;
		return array_values( array_filter( array_map( function( $n ) { return strtolower( trim( $n ) ); }, explode( ',', (string)$gBitSystem->getConfig( 'sms_status_text_names', '' ) ) ) ) );
	}

	// Values for the admin "SMS Customer" box.
	public static function getFormHash( $pOrder ): array {
		$phone = self::getOrderPhone( $pOrder );
		$e164 = $phone ? SmsBroker::formatE164( $phone, SmsBroker::getOrderRegion( $pOrder ) ) : NULL;
		return array(
			'phone'           => $phone,
			'consent'         => $e164 ? SmsConsent::getActive( $e164, SmsConsent::PURPOSE_ORDER_UPDATES ) : NULL,
			'default_message' => self::getDefaultMessage( $pOrder ),
			'field_send'      => self::FIELD_SEND,
			'field_to'        => self::FIELD_TO,
			'field_message'   => self::FIELD_MESSAGE,
		);
	}

	// commerce_order_status_function. $pHash: params, status, status_changed, order_updated, handled.
	public static function handleStatus( $pOrder, array &$pHash ): void {
		global $gBitSystem;
		if( !$gBitSystem->getConfig( 'sms_enabled' ) ) {
			return;
		}
		$params = (array)BitBase::getParameter( $pHash, 'params', array() );

		if( BitBase::getParameter( $params, self::FIELD_SEND ) === 'y' ) {
			$body = trim( strip_tags( (string)BitBase::getParameter( $params, self::FIELD_MESSAGE, '' ) ) );
			if( $body === '' ) {
				$body = self::getDefaultMessage( $pOrder );
			}
			$to = trim( (string)BitBase::getParameter( $params, self::FIELD_TO, '' ) );
			if( $to === '' && !( $to = self::getOrderPhone( $pOrder ) ) ) {
				$pOrder->mErrors['sms'] = 'Text not sent: no phone number on the order.';
				return;
			}
			if( self::sendOrderText( $pOrder, $to, $body ) ) {
				$pHash['handled'] = TRUE;
			}
			// The admin chose what to send; no automatic text on top of it.
			return;
		}

		if( !empty( $pHash['status_changed'] ) ) {
			$statusName = (string)( $pOrder->info['orders_status_name'] ?? '' );
			if( $statusName !== '' && in_array( strtolower( $statusName ), self::getAutoStatusNames() ) ) {
				// Automatic texts go only to an opted-in number; customers who did not opt in are skipped quietly.
				if( $phone = SmsConsent::getActivePhone( (int)$pOrder->mOrdersId, self::getUserId( $pOrder ) ) ) {
					self::sendOrderText( $pOrder, $phone, self::getStatusMessage( $pOrder, $statusName ) );
				}
			}
		}
	}

	// Sends, records the "📳" history row on success, and puts a failure in $pOrder->mErrors['sms'].
	private static function sendOrderText( $pOrder, string $pPhone, string $pBody ): bool {
		$result = SmsBroker::send( $pPhone, SmsBroker::getOrderRegion( $pOrder ), $pBody, array(
			'purpose'   => SmsConsent::PURPOSE_ORDER_UPDATES,
			'orders_id' => $pOrder->mOrdersId,
			'user_id'   => self::getUserId( $pOrder ),
		) );
		if( !$result['success'] ) {
			$pOrder->mErrors['sms'] = 'Text not sent: '.$result['error'];
			return FALSE;
		}
		$note = self::HISTORY_MARK.' '.$result['e164'].': '.SmsBroker::brandBody( $pBody );
		if( $result['status'] === 'suppressed' ) {
			$note .= ' [held back: site is not live]';
		}
		// No status, notify or sms fields: this inner call adds the row and triggers no further text.
		$pOrder->updateStatus( array( 'comments' => $note ) );
		return TRUE;
	}

	private static function getUserId( $pOrder ): ?int {
		$id = $pOrder->customer['user_id'] ?? NULL;
		return is_numeric( $id ) ? (int)$id : NULL;
	}
}
?>
