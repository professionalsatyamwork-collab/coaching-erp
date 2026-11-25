@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div>
        <p class="text-sm font-semibold text-brand-700">Parent portal · {{ $student->first_name }} {{ $student->last_name }}</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Institute updates</h1>
        <p class="mt-1 text-sm text-slate-500">Current announcements shared with parents and students.</p>
    </div>
    @forelse($announcements as $announcement)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold text-slate-900">{{ $announcement->title }}</h2>
                <span class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($announcement->publish_date)->format('d M Y') }}</span>
            </div>
            @if($announcement->is_pinned)<span class="mt-2 inline-block rounded-full bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-700">Pinned</span>@endif
            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $announcement->message }}</p>
            @if($announcement->branch)<p class="mt-3 text-xs text-slate-400">{{ $announcement->branch->name }}</p>@endif
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
            <i class="fa-regular fa-bell text-3xl text-slate-300"></i>
            <h2 class="mt-3 font-semibold text-slate-800">No current announcements</h2>
            <p class="mt-1 text-sm text-slate-500">New institute updates for parents will appear here.</p>
        </div>
    @endforelse
    <div>{{ $announcements->links() }}</div>
</div>
@endsection
