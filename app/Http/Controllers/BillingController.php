<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function show()
    {
        $institute = app(TenantContext::class)->institute();
        abort_unless($institute, 404);
        $subscription = $institute->subscription()->with('plan')->first();
        $plans = Plan::where('is_active', true)->orderBy('monthly_price')->get();

        return view('billing.index', compact('institute', 'subscription', 'plans'));
    }

    public function subscribe(Request $request)
    {
        $institute = app(TenantContext::class)->institute();
        abort_unless($institute, 404);
        abort_unless($request->user()->hasRole(['super_admin', 'institute_admin', 'branch_manager']), 403);

        $data = $request->validate(['plan_id' => ['required', 'integer', 'exists:plans,id']]);
        $plan = Plan::where('is_active', true)->findOrFail($data['plan_id']);
        if ((float) $plan->monthly_price <= 0) {
            return back()->withErrors(['plan_id' => 'Choose a paid plan to continue to checkout.']);
        }
        $keyId = config('services.razorpay.key_id');
        $keySecret = config('services.razorpay.key_secret');
        if (!$keyId || !$keySecret) {
            return back()->withErrors(['billing' => 'Razorpay is not configured yet. Add the API key and secret to the server environment.']);
        }

        $subscription = Subscription::where('institute_id', $institute->id)->firstOrFail();
        try {
            $planId = $plan->razorpay_plan_id ?: $this->createRazorpayPlan($plan, $keyId, $keySecret);
            if (!$plan->razorpay_plan_id) {
                $plan->update(['razorpay_plan_id' => $planId]);
            }
            $startAt = $subscription->trial_ends_at?->isFuture()
                ? $subscription->trial_ends_at->timestamp
                : now()->timestamp;
            $response = Http::withBasicAuth($keyId, $keySecret)
                ->acceptJson()->asJson()->post('https://api.razorpay.com/v1/subscriptions', [
                    'plan_id' => $planId,
                    'total_count' => 120,
                    'quantity' => 1,
                    'customer_notify' => 1,
                    'start_at' => $startAt,
                    'notes' => [
                        'institute_id' => (string) $institute->id,
                        'institute_code' => $institute->code,
                    ],
                ]);
            if (!$response->successful() || !$response->json('id')) {
                Log::error('Razorpay subscription creation failed', ['status' => $response->status(), 'body' => $response->json()]);
                return back()->withErrors(['billing' => 'Razorpay could not create the subscription. Verify the payment plan and try again.']);
            }
            $subscription->update([
                'plan_id' => $plan->id,
                'status' => $subscription->trial_ends_at?->isFuture() ? 'trialing' : 'pending',
                'razorpay_subscription_id' => $response->json('id'),
                'checkout_url' => $response->json('short_url'),
            ]);
            if ($response->json('short_url')) {
                return redirect()->away($response->json('short_url'));
            }
            return redirect()->route('billing.index')->with('success', 'Subscription created. Complete authorization from the subscription link in your billing page.');
        } catch (\Throwable $exception) {
            Log::error('Subscription checkout failed', ['institute_id' => $institute->id, 'message' => $exception->getMessage()]);
            return back()->withErrors(['billing' => 'Could not start checkout. Please try again or contact support.']);
        }
    }

    public function cancel(Request $request)
    {
        $institute = app(TenantContext::class)->institute();
        abort_unless($institute, 404);
        abort_unless($request->user()->hasRole(['super_admin', 'institute_admin']), 403);
        $subscription = Subscription::where('institute_id', $institute->id)->firstOrFail();
        if (!$subscription->razorpay_subscription_id) {
            return back()->withErrors(['billing' => 'There is no paid subscription to cancel.']);
        }
        $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->asJson()
            ->post('https://api.razorpay.com/v1/subscriptions/'.$subscription->razorpay_subscription_id.'/cancel', ['cancel_at_cycle_end' => 1]);
        if (!$response->successful()) {
            return back()->withErrors(['billing' => 'Razorpay could not cancel the subscription. Please try again.']);
        }
        $subscription->update(['cancelled_at' => now()]);
        return back()->with('success', 'Subscription cancellation requested. Access remains available through the paid period.');
    }

    public function webhook(Request $request)
    {
        $secret = config('services.razorpay.webhook_secret');
        $signature = (string) $request->header('X-Razorpay-Signature');
        $eventId = (string) $request->header('X-Razorpay-Event-Id');
        $rawBody = $request->getContent();
        if (!$secret || !$signature || !hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
            abort(400, 'Invalid webhook signature.');
        }
        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || empty($payload['event'])) {
            abort(400, 'Invalid webhook payload.');
        }
        $eventId = $eventId ?: hash('sha256', $rawBody);
        DB::transaction(function () use ($eventId, $payload): void {
            $event = \App\Models\BillingWebhookEvent::firstOrCreate(
                ['provider_event_id' => $eventId],
                ['event_name' => $payload['event'], 'payload' => $payload]
            );
            if ($event->processed_at) {
                return;
            }
            $razorpayId = data_get($payload, 'payload.subscription.entity.id');
            $subscription = $razorpayId ? Subscription::where('razorpay_subscription_id', $razorpayId)->first() : null;
            if ($subscription) {
                $entity = data_get($payload, 'payload.subscription.entity', []);
                $eventState = match ($payload['event']) {
                    'subscription.activated', 'subscription.charged', 'subscription.resumed' => 'active',
                    'subscription.pending' => ($subscription->trial_ends_at?->isFuture() ? 'trialing' : 'past_due'),
                    'subscription.halted', 'subscription.paused' => 'past_due',
                    'subscription.cancelled' => 'cancelled',
                    'subscription.completed' => 'expired',
                    default => null,
                };
                if ($eventState) {
                    $updates = ['status' => $eventState];
                    if (!empty($entity['current_end'])) {
                        $updates['current_period_ends_at'] = \Illuminate\Support\Carbon::createFromTimestamp((int) $entity['current_end']);
                    }
                    if ($eventState === 'active') {
                        $updates['checkout_url'] = null;
                    }
                    $subscription->update($updates);
                }
            }
            $event->update(['processed_at' => now()]);
        });
        return response()->json(['received' => true]);
    }

    private function createRazorpayPlan(Plan $plan, string $keyId, string $keySecret): string
    {
        $amountPaise = (int) round((float) $plan->monthly_price * 100);
        $response = Http::withBasicAuth($keyId, $keySecret)
            ->acceptJson()->asJson()->post('https://api.razorpay.com/v1/plans', [
                'period' => 'monthly',
                'interval' => 1,
                'item' => [
                    'name' => $plan->name.' (monthly)',
                    'amount' => $amountPaise,
                    'currency' => 'INR',
                    'description' => 'DSE Education ERP '.$plan->name.' subscription',
                ],
                'notes' => ['plan_slug' => $plan->slug],
            ]);
        if (!$response->successful() || !$response->json('id')) {
            throw new \RuntimeException('Razorpay plan creation failed with HTTP '.$response->status());
        }
        return $response->json('id');
    }
}
