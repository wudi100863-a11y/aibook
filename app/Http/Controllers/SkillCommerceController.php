<?php

namespace App\Http\Controllers;

use App\Models\AiSkill;
use App\Models\PaymentOrder;
use App\Services\PaymentGateway;
use App\Services\PaymentGatewaySettings;
use App\Services\SkillCommerceService;
use Illuminate\Http\Request;

class SkillCommerceController extends Controller
{
    public function __construct(
        private readonly SkillCommerceService $commerce,
        private readonly PaymentGateway $gateway,
    ) {
    }

    public function store(Request $request, AiSkill $skill): array
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:'.implode(',', PaymentGatewaySettings::SUPPORTED_CHANNELS)],
        ]);

        return $this->commerce->createPurchaseOrder($request->user(), $skill, $validated['channel']);
    }

    public function show(Request $request, PaymentOrder $order): array
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return ['order' => $order];
    }

    public function notify(Request $request, string $channel): array
    {
        abort_unless(in_array($channel, PaymentGatewaySettings::SUPPORTED_CHANNELS, true), 404);

        $parsed = $this->gateway->parseNotification($channel, $request->all(), $request->getContent());
        $order = PaymentOrder::where('order_no', $parsed['order_no'])->where('channel', $channel)->firstOrFail();

        if (in_array($parsed['status'], ['paid', 'success', 'TRADE_SUCCESS', 'SUCCESS'], true)) {
            $order = $this->commerce->markOrderPaid($order, $parsed['provider_trade_no'], $parsed['payload']);
        }

        return ['ok' => true, 'order' => $order];
    }
}
