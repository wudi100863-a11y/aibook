<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use App\Models\PaymentOrder;
use App\Models\QuotaLedger;
use App\Services\BillingService;
use App\Services\PaymentGateway;
use App\Services\PaymentGatewaySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly PaymentGateway $gateway,
    ) {
    }

    public function summary(Request $request): array
    {
        return $this->billing->summary($request->user());
    }

    public function plans(): array
    {
        return $this->billing->plans();
    }

    public function ledger(Request $request): array
    {
        return [
            'ledgers' => QuotaLedger::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->take(50)
                ->get(),
        ];
    }

    public function membershipOrder(Request $request): array
    {
        return $this->createOrder($request, 'membership');
    }

    public function quotaPackOrder(Request $request): array
    {
        return $this->createOrder($request, 'quota_pack');
    }

    private function createOrder(Request $request, string $type): array
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:billing_plans,id'],
            'channel' => ['required', 'in:'.implode(',', PaymentGatewaySettings::SUPPORTED_CHANNELS)],
        ]);

        $plan = BillingPlan::query()
            ->whereKey($validated['plan_id'])
            ->where('type', $type)
            ->where('is_active', true)
            ->firstOrFail();

        if ($plan->price_cents <= 0) {
            throw ValidationException::withMessages(['plan_id' => '免费套餐无需创建支付订单。']);
        }

        $order = PaymentOrder::create([
            'order_no' => 'BILL'.now()->format('YmdHis').Str::upper(Str::random(8)),
            'user_id' => $request->user()->id,
            'payable_type' => BillingPlan::class,
            'payable_id' => $plan->id,
            'channel' => $validated['channel'],
            'amount_cents' => $plan->price_cents,
            'status' => 'pending',
        ]);

        return [
            'order' => $order,
            'payment' => $this->gateway->createPayment($order),
        ];
    }
}
