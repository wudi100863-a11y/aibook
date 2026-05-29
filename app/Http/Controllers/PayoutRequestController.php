<?php

namespace App\Http\Controllers;

use App\Models\CreatorEarningLog;
use App\Models\PayoutRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PayoutRequestController extends Controller
{
    public function store(Request $request): array
    {
        $validated = $request->validate([
            'amount_cents' => ['required', 'integer', 'min:100'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_type' => ['required', 'string', 'max:60'],
            'account_identifier' => ['required', 'string', 'max:180'],
            'user_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $available = CreatorEarningLog::where('creator_user_id', $request->user()->id)
            ->where('status', 'available')
            ->sum('creator_amount_cents');
        $pending = PayoutRequest::where('user_id', $request->user()->id)
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount_cents');

        if ($validated['amount_cents'] > max(0, $available - $pending)) {
            throw ValidationException::withMessages(['amount_cents' => '提现金额超过当前可提现收益。']);
        }

        return ['payout_request' => PayoutRequest::create($validated + [
            'user_id' => $request->user()->id,
            'status' => 'pending',
        ])];
    }
}
