<?php
// Optional: a gateway that can receive inbound texts (STOP, START, HELP) at sms/inbound.php?gateway=<name>.
interface SmsInboundGatewayInterface {
	// TRUE when the request really came from the provider (signature check).
	// $pUrl is the full URL the provider posted to; $pPost the posted fields; $pHeaders the request headers, lower-case keys.
	public function validateInbound( string $pUrl, array $pPost, array $pHeaders ): bool;

	// [ 'from' => E.164 sender, 'body' => text, 'message_id' => provider id ], or NULL when not an inbound text.
	public function parseInbound( array $pPost ): ?array;

	// HTTP response for the provider: [ 'content_type' => ..., 'body' => ... ]. NULL text sends no reply.
	public function inboundResponse( ?string $pReplyText ): array;
}
?>
