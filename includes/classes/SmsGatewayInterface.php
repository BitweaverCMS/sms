<?php
// Instance methods every gateway must implement.
// Each implementing class must also define two static methods (unenforced by PHP
// but required by SmsBroker::getAllConfigKeys() and ::getInstance()):
//   public static function getGatewayLabel(): string   — human-readable name
//   public static function getConfigKeys(): array       — returns config key definitions
//     in the same format SmsBroker::getAllConfigKeys() returns for its own keys:
//     [ 'config_key_name' => ['label' => '...', 'type' => 'text|password|select', 'options' => [...]] ]
interface SmsGatewayInterface {
	// Returns the registry key for this gateway (e.g. 'twilio').
	// Implement as: public static function getGatewayName(): string { return self::GATEWAY_NAME; }
	public static function getGatewayName(): string;

	public function send( string $pToE164, string $pBody ): bool;
	public function getLastError(): ?string;

	// Provider id of the last accepted message (for the message log), NULL when none.
	public function getLastMessageId(): ?string;
}
?>
