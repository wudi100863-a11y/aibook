<?php

namespace App\Services;

use App\Models\PaymentOrder;
use RuntimeException;

class ConfiguredPaymentGateway implements PaymentGateway
{
    public function __construct(private readonly PaymentGatewaySettings $settings)
    {
    }

    public function createPayment(PaymentOrder $order): array
    {
        if ($this->settings->isManagedChannel($order->channel)) {
            return $this->createManagedPayment($order);
        }

        $config = config("services.payments.{$order->channel}", []);

        if (blank($config['merchant_id'] ?? null) || blank($config['notify_url'] ?? null)) {
            throw new RuntimeException($order->channel === 'wechat'
                ? '微信支付尚未配置商户号或回调地址。'
                : '支付宝尚未配置商户号或回调地址。');
        }

        return [
            'channel' => $order->channel,
            'order_no' => $order->order_no,
            'amount_cents' => $order->amount_cents,
            'payment_url' => null,
            'qr_code' => null,
            'message' => '支付网关已配置占位。上线前请接入对应 SDK 创建真实支付链接。',
        ];
    }

    public function parseNotification(string $channel, array $payload, string $rawBody): array
    {
        if ($this->settings->isManagedChannel($channel)) {
            return $this->parseManagedNotification($channel, $payload, $rawBody);
        }

        $secret = config("services.payments.{$channel}.notify_secret");

        if ($secret) {
            $signature = (string) ($payload['signature'] ?? '');
            $expected = hash_hmac('sha256', $rawBody, $secret);

            if (! hash_equals($expected, $signature)) {
                throw new RuntimeException('支付回调验签失败。');
            }
        }

        return [
            'order_no' => (string) ($payload['order_no'] ?? ''),
            'provider_trade_no' => (string) ($payload['provider_trade_no'] ?? ''),
            'status' => (string) ($payload['status'] ?? ''),
            'payload' => $payload,
        ];
    }

    private function createManagedPayment(PaymentOrder $order): array
    {
        $config = $this->settings->configuration($order->channel);

        if (! ($config['enabled'] ?? false)) {
            throw new RuntimeException("{$config['display_name']} 尚未启用。");
        }

        if (blank($config['merchant_id'] ?? null) || blank($config['notify_url'] ?? null)) {
            throw new RuntimeException("{$config['display_name']} 尚未配置商户号或回调地址。");
        }

        return [
            'channel' => $order->channel,
            'order_no' => $order->order_no,
            'amount_cents' => $order->amount_cents,
            'payment_url' => null,
            'qr_code' => null,
            'message' => "{$config['display_name']} 支付接口已启用。上线前请按服务商文档接入真实下单签名与支付链接。",
            'gateway' => [
                'name' => $config['display_name'],
                'endpoint_url' => $config['endpoint_url'],
                'notify_url' => $config['notify_url'],
            ],
        ];
    }

    private function parseManagedNotification(string $channel, array $payload, string $rawBody): array
    {
        $config = $this->settings->configuration($channel);
        $secret = (string) ($config['secret_key'] ?? '');

        if ($secret !== '') {
            $signature = (string) ($payload['signature'] ?? $payload['sign'] ?? '');
            $expected = hash_hmac('sha256', $rawBody, $secret);

            if (! hash_equals($expected, $signature)) {
                throw new RuntimeException('支付回调验签失败。');
            }
        }

        return [
            'order_no' => (string) ($payload['order_no'] ?? $payload['out_trade_no'] ?? $payload['out_trade_id'] ?? ''),
            'provider_trade_no' => (string) ($payload['provider_trade_no'] ?? $payload['trade_no'] ?? $payload['transaction_id'] ?? ''),
            'status' => (string) ($payload['status'] ?? $payload['trade_status'] ?? $payload['state'] ?? ''),
            'payload' => $payload,
        ];
    }
}
