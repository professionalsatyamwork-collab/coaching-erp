@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <div>
        <p class="text-sm font-semibold text-brand-700">Parent portal · {{ $student->first_name }} {{ $student->last_name }}</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Class timetable</h1>
        <p class="mt-1 text-sm text-slate-500">Published weekly classes for your child's current batches.</p>
    </div>
    @if($timetable->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
            <i class="fa-regular fa-calendar text-3xl text-slate-300"></i>
            <h2 class="mt-3 font-semibold text-slate-800">No timetable published</h2>
            <p class="mt-1 text-sm text-slate-500">The institute has not added an active timetable for this student's batches yet.</p>
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Day & time</th><th class="px-5 py-3">Class</th><th class="px-5 py-3">Batch</th><th class="px-5 py-3">Faculty</th><th class="px-5 py-3">Room / link</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($timetable as $slot)
                            <tr>
                                <td class="px-5 py-4"><div class="font-semibold text-slate-800">{{ $slot->day_of_week }}</div><div class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($slot->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($slot->end_time)->format('g:i A') }}</div></td>
                                <td class="px-5 py-4"><div class="font-semibold">{{ $slot->subject?->name ?? 'Class' }}</div><div class="text-xs text-slate-500">{{ $slot->batch?->course?->name }}</div></td>
                                <td class="px-5 py-4">{{ $slot->batch?->name ?? '—' }}</td>
                                <td class="px-5 py-4">{{ $slot->faculty?->name ?? '—' }}</td>
                                <td class="px-5 py-4">{{ $slot->room_or_link ?: ($slot->classroom?->name ?? '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
