<?php
// Instance methods every gateway must implement.
// Each implementing class must also define two static methods (unenforced by PHP
// but required by SmsBroker::getAllConfigKeys() and ::getInstance()):
//   public static function getGatewayLabel(): string   — human-readable name
//   public static function getConfigKeys(): array       — returns config key definitions
//     in the same format SmsBroker::getAllConfigKeys() returns for its own keys:
//     [ 'config_key_name' => ['label' => '...', 'type' => 'text|password|select', 'options' => [...]] ]
interface SmsGatewayInterface {
	public function send( string $pToE164, string $pBody ): bool;
	public function getLastError(): ?string;
}
?>
