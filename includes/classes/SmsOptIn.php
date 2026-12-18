<?php
require_once( SMS_PKG_CLASS_PATH.'SmsBroker.php' );

// Customer opt-in to order text messages at checkout.
// The disclosure shown on the page and the text stored with the consent come from
// getDisclosure(), so the record always holds the exact wording the customer saw.
class SmsOptIn {
	const FIELD_CHECKBOX = 'sms_opt_in';
	const FIELD_PHONE    = 'sms_opt_in_phone';

	private function __construct() {}

	public static function isOfferEnabled(): bool {
		global $gBitSystem;
		return $gBitSystem->isPackageActive( 'sms' ) && $gBitSystem->getConfig( 'sms_enabled' ) && $gBitSystem->getConfig( 'sms_opt_in_enabled' );
	}

	// Countries where the opt-in is offered, upper-case ISO codes; NULL means every country.
	// Default US,CA: carrier registration for order texts (10DLC, toll-free) covers those two.
	public static function getOfferCountries(): ?array {
		global $gBitSystem;
		$list = strtoupper( trim( (string)$gBitSystem->getConfig( 'sms_opt_in_countries', '' ) ) );
		if( $list === 'ALL' ) {
			return NULL;
		}
		$countries = array_values( array_filter( array_map( 'trim', explode( ',', $list !== '' ? $list : 'US,CA' ) ) ) );
		return $countries ?: NULL;
	}

	public static function isCountryOffered( ?string $pIso2 ): bool {
		$countries = self::getOfferCountries();
		return $countries === NULL || ( $pIso2 && in_array( strtoupper( $pIso2 ), $countries ) );
	}

	// The checkbox shows only when the order's address is in an offered country.
	public static function isOfferedForOrder( $pOrder ): bool {
		return self::isOfferEnabled() && is_object( $pOrder ) && self::isCountryOffered( SmsBroker::getOrderRegion( $pOrder ) );
	}

	public static function getBrandName(): string {
		global $gBitSystem;
		$brand = trim( (string)$gBitSystem->getConfig( 'sms_brand_name', '' ) );
		return $brand !== '' ? $brand : (string)$gBitSystem->getConfig( 'site_title', '' );
	}

	// Checkbox wording. Carriers require: who sends, what, frequency, rates, STOP and HELP.
	public static function getDisclosure(): string {
		return 'Text me order and shipping updates from '.self::getBrandName().'. Msg frequency varies. Msg & data rates may apply. Reply STOP to opt out, HELP for help.';
	}

	// First text after a new opt-in. SmsBroker adds the brand prefix.
	public static function getConfirmationText(): string {
		return "You're signed up for order and shipping updates. Msg frequency varies. Msg & data rates may apply. Reply HELP for help, STOP to opt out.";
	}

	// Values the checkout template needs.
	public static function getTemplateHash(): array {
		global $gBitSystem;
		return array(
			'disclosure'    => self::getDisclosure(),
			'terms_url'     => (string)$gBitSystem->getConfig( 'sms_terms_url', '' ),
			'privacy_url'   => (string)$gBitSystem->getConfig( 'sms_privacy_url', '' ),
			'field_check'   => self::FIELD_CHECKBOX,
			'field_phone'   => self::FIELD_PHONE,
		);
	}

	// Records the opt-in from the posted checkout form, once the order exists.
	// Sends the confirmation text only for a new opt-in.
	// Returns consent_id, or NULL when the customer did not opt in or the number is not valid.
	public static function recordCheckoutOptIn( $pOrder, array $pRequest, ?string $pIpAddress ): ?int {
		if( !self::isOfferedForOrder( $pOrder ) || BitBase::getParameter( $pRequest, self::FIELD_CHECKBOX ) !== 'y' ) {
			return NULL;
		}

		$rawPhone = trim( (string)BitBase::getParameter( $pRequest, self::FIELD_PHONE, '' ) );
		if( $rawPhone === '' && ( $phoneInfo = SmsBroker::resolvePhone( $pOrder ) ) ) {
			$rawPhone = $phoneInfo['number'];
		}
		$iso2 = SmsBroker::getOrderRegion( $pOrder );
		$e164 = $rawPhone !== '' ? SmsBroker::formatE164( $rawPhone, $iso2 ) : NULL;
		if( !$e164 ) {
			error_log( 'SMS opt-in not recorded for order #'.$pOrder->mOrdersId.': phone "'.$rawPhone.'" not valid for region '.$iso2 );
			$pOrder->mErrors['sms'] = 'The mobile number for text updates was not valid, so text updates are off for this order.';
			return NULL;
		}
		// The address may be in an offered country while the number is not (e.g. a US address with an Australian mobile).
		if( !self::isCountryOffered( SmsBroker::getPhoneRegion( $e164 ) ) ) {
			error_log( 'SMS opt-in not recorded for order #'.$pOrder->mOrdersId.': '.$e164.' is outside the offered countries' );
			$pOrder->mErrors['sms'] = 'Text updates are not available for mobile numbers in that country, so text updates are off for this order.';
			return NULL;
		}

		$isNew = !SmsConsent::hasConsent( $e164, SmsConsent::PURPOSE_ORDER_UPDATES );
		$userId = $pOrder->customer['user_id'] ?? NULL;
		$consentId = SmsConsent::grant( array(
			'phone_e164'      => $e164,
			'purpose'         => SmsConsent::PURPOSE_ORDER_UPDATES,
			'source'          => SmsConsent::SOURCE_CHECKOUT,
			'disclosure_text' => self::getDisclosure(),
			'user_id'         => $userId,
			'orders_id'       => $pOrder->mOrdersId,
			'ip_address'      => $pIpAddress,
		) );

		if( $consentId && $isNew ) {
			SmsBroker::send( $e164, $iso2, self::getConfirmationText(), array(
				'purpose'   => SmsConsent::PURPOSE_ORDER_UPDATES,
				'orders_id' => $pOrder->mOrdersId,
				'user_id'   => $userId,
			) );
		}
		return $consentId;
	}
}
?>
