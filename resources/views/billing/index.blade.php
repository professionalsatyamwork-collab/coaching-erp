@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Billing and plan</h1>
            <p class="mt-1 text-sm text-slate-600">Manage the subscription for {{ $institute->name }}.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Back to dashboard</a>
    </div>

    @if(session('success') || session('warning'))
        <div class="mt-5 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">{{ session('success') ?? session('warning') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    @unless($razorpayConfigured)
        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            <strong>Razorpay setup is incomplete.</strong>
            Checkout remains disabled until the Razorpay Key ID, API Secret, and Webhook Secret are added to Render.
        </div>
    @endunless

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="font-semibold text-slate-900">Current access</h2>
        @if($subscription)
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div><div class="text-xs uppercase text-slate-500">Plan</div><div class="mt-1 font-semibold">{{ $subscription->plan->name }}</div></div>
                <div><div class="text-xs uppercase text-slate-500">Status</div><div class="mt-1 font-semibold capitalize">{{ str_replace('_', ' ', $subscription->status) }}</div></div>
                <div><div class="text-xs uppercase text-slate-500">Trial ends</div><div class="mt-1 font-semibold">{{ $subscription->trial_ends_at?->format('d M Y') ?? '—' }}</div></div>
            </div>
            @if($subscription->checkout_url)
                <a href="{{ $subscription->checkout_url }}" class="mt-5 inline-flex rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white">Complete Razorpay authorization</a>
            @endif
            @if($subscription->razorpay_subscription_id && $subscription->status !== 'cancelled')
                <form method="POST" action="{{ route('billing.cancel') }}" class="mt-4" onsubmit="return confirm('Cancel this recurring subscription?')">
                    @csrf
                    <button class="text-sm text-rose-700 underline">Cancel subscription</button>
                </form>
            @endif
        @else
            <p class="mt-3 text-sm text-rose-700">No subscription is attached to this institute. Contact support.</p>
        @endif
    </section>

    <h2 class="mt-8 text-lg font-bold text-slate-900">Available plans</h2>
    <div class="mt-4 grid gap-4 md:grid-cols-3">
        @foreach($plans as $plan)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-lg font-bold">{{ $plan->name }}</h3>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format((float) $plan->monthly_price, 0) }}<span class="text-sm font-normal text-slate-500"> / month</span></p>
                <ul class="mt-4 space-y-2 text-sm text-slate-600">
                    <li>Up to {{ number_format($plan->max_students) }} students</li>
                    <li>Up to {{ $plan->max_branches }} branches</li>
                </ul>
                @if((float) $plan->monthly_price > 0)
                    <form method="POST" action="{{ route('billing.subscribe') }}" class="mt-5">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <button @disabled(!$razorpayConfigured) class="w-full rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{{ $razorpayConfigured ? 'Choose '.$plan->name : 'Razorpay setup required' }}</button>
                    </form>
                @else
                    <p class="mt-5 text-xs text-slate-500">14-day trial plan</p>
                @endif
            </article>
        @endforeach
    </div>
</div>
@endsection
