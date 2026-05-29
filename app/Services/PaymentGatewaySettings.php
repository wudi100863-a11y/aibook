<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PaymentGatewaySettings
{
    public const MANAGED_CHANNELS = ['yipay', 'codepay', 'official'];

    public const SUPPORTED_CHANNELS = ['wechat', 'alipay', 'yipay', 'codepay', 'official'];

    private const STORAGE_PATH = 'payment-gateways.json';

    public function publicConfigurations(): array
    {
        return array_map(fn (string $channel): array => $this->configuration($channel, true), self::MANAGED_CHANNELS);
    }

    public function update(string $channel, array $payload): array
    {
        if (! in_array($channel, self::MANAGED_CHANNELS, true)) {
            throw new RuntimeException('不支持的支付接口。');
        }

        $stored = $this->stored();
        $existing = $stored[$channel] ?? [];
        $plain = Arr::only($payload, [
            'enabled',
            'display_name',
            'endpoint_url',
            'merchant_id',
            'app_id',
            'notify_url',
            'return_url',
            'payment_type',
            'sort_order',
        ]);

        $next = array_merge($existing, $plain);

        if (array_key_exists('secret_key', $payload) && filled($payload['secret_key'])) {
            $next['secret_key_encrypted'] = Crypt::encryptString((string) $payload['secret_key']);
        }

        unset($next['secret_key']);
        $stored[$channel] = $next;

        $this->save($stored);

        return $this->configuration($channel, true);
    }

    public function configuration(string $channel, bool $public = false): array
    {
        $stored = $this->stored()[$channel] ?? [];
        $config = array_merge($this->defaults($channel), $stored);
        $encryptedSecret = (string) ($config['secret_key_encrypted'] ?? '');
        $hasSecret = $encryptedSecret !== '';

        if ($public) {
            unset($config['secret_key_encrypted']);
            $config['secret_key'] = '';
            $config['secret_configured'] = $hasSecret;

            return $config;
        }

        $config['secret_key'] = $hasSecret ? $this->decryptSecret($encryptedSecret) : '';
        unset($config['secret_key_encrypted']);

        return $config;
    }

    public function isManagedChannel(string $channel): bool
    {
        return in_array($channel, self::MANAGED_CHANNELS, true);
    }

    private function stored(): array
    {
        if (! Storage::disk('local')->exists(self::STORAGE_PATH)) {
            return [];
        }

        $decoded = json_decode(Storage::disk('local')->get(self::STORAGE_PATH), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function save(array $stored): void
    {
        Storage::disk('local')->put(
            self::STORAGE_PATH,
            json_encode($stored, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function decryptSecret(string $encrypted): string
    {
        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return '';
        }
    }

    private function defaults(string $channel): array
    {
        $defaults = [
            'yipay' => [
                'display_name' => '易支付',
                'description' => '适配常见易支付聚合接口，适合支付宝、微信等扫码收款。',
                'payment_type' => 'all',
                'sort_order' => 10,
            ],
            'codepay' => [
                'display_name' => '码支付',
                'description' => '适配码支付类聚合接口，适合低成本扫码支付流程。',
                'payment_type' => 'all',
                'sort_order' => 20,
            ],
            'official' => [
                'display_name' => '官方支付',
                'description' => '预留微信/支付宝官方支付配置，后续可接入官方 SDK。',
                'payment_type' => 'all',
                'sort_order' => 30,
            ],
        ];

        return [
            'channel' => $channel,
            'display_name' => $defaults[$channel]['display_name'] ?? $channel,
            'description' => $defaults[$channel]['description'] ?? '',
            'enabled' => false,
            'endpoint_url' => '',
            'merchant_id' => '',
            'app_id' => '',
            'notify_url' => url("/api/payments/{$channel}/notify"),
            'return_url' => url('/user'),
            'payment_type' => $defaults[$channel]['payment_type'] ?? 'all',
            'sort_order' => $defaults[$channel]['sort_order'] ?? 100,
            'secret_key_encrypted' => '',
        ];
    }
}
