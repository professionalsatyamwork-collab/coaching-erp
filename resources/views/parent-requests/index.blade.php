@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <div>
        <p class="text-sm font-semibold text-brand-700">{{ $isParent ? 'Parent portal' : 'Institute review' }}</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $isParent ? 'Leave & requests' : 'Parent request review' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $isParent ? 'Submit a request and follow its review status. Submission does not change academic or financial records.' : 'Review and respond to submitted parent requests for this institute.' }}</p>
    </div>

    @if($isParent)
        <form method="POST" action="{{ route('parent-requests.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            @csrf
            <h2 class="font-bold text-slate-900">Submit a request for {{ $portalStudent?->first_name }} {{ $portalStudent?->last_name }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-700">Request type
                    <select name="category" id="request-category" required class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div id="leave-dates" class="grid grid-cols-2 gap-3">
                    <label class="block text-sm font-semibold text-slate-700">Leave from
                        <input type="date" name="start_date" value="{{ old('start_date') }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Leave through
                        <input type="date" name="end_date" value="{{ old('end_date') }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </label>
                </div>
            </div>
            <label class="block text-sm font-semibold text-slate-700">Details
                <textarea name="description" required minlength="10" maxlength="3000" rows="4" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5" placeholder="Please explain what you need the institute to review.">{{ old('description') }}</textarea>
            </label>
            <button class="rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-700">Submit for review</button>
        </form>
    @endif

    <section class="space-y-3">
        <h2 class="font-bold text-slate-900">{{ $isParent ? 'Request history' : 'Open requests' }}</h2>
        @forelse($requests as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $item->request_no }}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $categories[$item->category] ?? $item->category }}</span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ in_array($item->status, ['approved', 'resolved']) ? 'bg-emerald-50 text-emerald-700' : (in_array($item->status, ['rejected']) ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-700">{{ $item->description }}</p>
                        @if($item->start_date)
                            <p class="mt-2 text-xs text-slate-500">Requested leave: {{ $item->start_date->format('d M Y') }} – {{ $item->end_date?->format('d M Y') }}</p>
                        @endif
                        <p class="mt-2 text-xs text-slate-400">Submitted {{ $item->created_at->format('d M Y, g:i A') }}@unless($isParent) · {{ $item->student?->first_name }} {{ $item->student?->last_name }} · Parent: {{ $item->parent?->name }}@endunless</p>
                        @if($item->reviewer_remarks)
                            <div class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><strong>Institute response:</strong> {{ $item->reviewer_remarks }}</div>
                        @endif
                    </div>
                </div>
                @unless($isParent)
                    <form method="POST" action="{{ route('parent-requests.review', $item) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_2fr_auto]">
                        @csrf @method('PATCH')
                        <label class="sr-only" for="status-{{ $item->id }}">Request status</label>
                        <select id="status-{{ $item->id }}" name="status" required class="rounded-xl border border-slate-300 px-3 py-2">
                            @foreach(['under_review' => 'Under review', 'more_information_required' => 'More information required', 'approved' => 'Approved', 'rejected' => 'Rejected', 'resolved' => 'Resolved'] as $status => $label)
                                <option value="{{ $status }}" @selected($item->status === $status)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label class="sr-only" for="remarks-{{ $item->id }}">Response for parent</label>
                        <input id="remarks-{{ $item->id }}" name="reviewer_remarks" value="{{ $item->reviewer_remarks }}" maxlength="2000" placeholder="Response or reviewer remarks" class="rounded-xl border border-slate-300 px-3 py-2">
                        <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Save response</button>
                    </form>
                @endunless
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                <i class="fa-regular fa-folder-open text-3xl text-slate-300"></i>
                <p class="mt-3 font-semibold text-slate-800">No requests yet</p>
                <p class="mt-1 text-sm text-slate-500">{{ $isParent ? 'Your submitted leave applications and requests will appear here.' : 'Submitted parent requests will appear here for review.' }}</p>
            </div>
        @endforelse
        {{ $requests->links() }}
    </section>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const category = document.getElementById('request-category');
        const dates = document.getElementById('leave-dates');
        if (!category || !dates) return;
        const update = () => {
            dates.hidden = category.value !== 'leave';
            dates.querySelectorAll('input').forEach((input) => input.required = category.value === 'leave');
        };
        category.addEventListener('change', update);
        update();
    })();
</script>
@endpush
