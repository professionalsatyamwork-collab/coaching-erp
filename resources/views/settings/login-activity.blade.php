@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-5 p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('settings.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">← Settings</a><h1 class="mt-2 text-xl font-bold text-slate-900">Login activity</h1><p class="mt-1 text-sm text-slate-500">Successful sign-ins recorded by DSE Education ERP.</p></div>
        <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">{{ $isSuperAdmin ? 'All institutes' : 'Your institute only' }}</span>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">User</th><th class="px-4 py-3">Role</th>@if($isSuperAdmin)<th class="px-4 py-3">Institute</th>@endif<th class="px-4 py-3">IP address</th><th class="px-4 py-3">Signed in</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($events as $event)
                    <tr class="text-slate-700"><td class="px-4 py-3"><div class="font-semibold text-slate-900">{{ $event->user_name }}</div><div class="text-xs text-slate-500">{{ $event->user_email }}</div></td><td class="px-4 py-3">{{ ucwords(str_replace('_', ' ', $event->user_type)) }}</td>@if($isSuperAdmin)<td class="px-4 py-3">{{ $event->institute_name ?: 'DSE Education ERP' }}</td>@endif<td class="px-4 py-3 font-mono text-xs">{{ $event->ip_address ?: '—' }}</td><td class="px-4 py-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($event->logged_in_at)->timezone(config('app.timezone'))->format('d M Y, h:i A') }}</td></tr>
                @empty
                    <tr><td colspan="{{ $isSuperAdmin ? 5 : 4 }}" class="px-4 py-12 text-center text-slate-500">No successful logins recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div><div class="border-t border-slate-100 p-4">{{ $events->links() }}</div></div>
</div>
@endsection
