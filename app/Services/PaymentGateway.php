<?php

namespace App\Services;

use App\Models\PaymentOrder;

interface PaymentGateway
{
    public function createPayment(PaymentOrder $order): array;

    public function parseNotification(string $channel, array $payload, string $rawBody): array;
}
