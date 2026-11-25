@extends('layouts.app')

@section('content')
@php
    $pipeline = [
        'New' => $leadStats['new'] ?? 0,
        'Contacted' => $leadStats['contacted'] ?? 0,
        'Counselling' => $leadStats['counselling_scheduled'] ?? 0,
        'Demo attended' => $leadStats['demo_attended'] ?? 0,
        'Admitted' => $leadStats['converted'] ?? 0,
    ];
    $maxPipeline = max(1, ...array_values($pipeline));
@endphp
<style>
    .dashboard-page{max-width:1500px;margin:0 auto;color:#19233b}.dashboard-page .surface{background:#fff;border:1px solid #e7ebf2;border-radius:13px}.dashboard-page .subtle{color:#7b879c}.dashboard-page .kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.dashboard-page .main-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(260px,1fr);gap:15px;margin-top:15px}.dashboard-page .bottom-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(270px,1fr);gap:15px;margin-top:15px}.dashboard-page .mini-table{width:100%;border-collapse:collapse}.dashboard-page .mini-table th{font-size:10px;font-weight:500;color:#8994a8;text-align:left;padding:10px 8px;border-bottom:1px solid #edf0f5}.dashboard-page .mini-table td{font-size:11px;padding:10px 8px;border-bottom:1px solid #f0f2f6;vertical-align:middle}.dashboard-page .mini-table tr:last-child td{border-bottom:0}.dashboard-page .chart-box{height:260px}.dashboard-page .pipeline-list{display:grid;gap:17px;padding:10px 0}.dashboard-page .pipeline-track{height:8px;background:#eff2f7;border-radius:10px;overflow:hidden}.dashboard-page .pipeline-fill{height:100%;background:#5572df;border-radius:10px}.dashboard-page .tag{display:inline-flex;border-radius:20px;padding:4px 8px;font-size:9px;font-weight:500;background:#edf1ff;color:#3158d9}.dashboard-page .tag.success{background:#e9f7f0;color:#168765}.dashboard-page .tag.warn{background:#fff4df;color:#a86c18}.dashboard-page .activity-row{display:grid;grid-template-columns:30px 1fr;gap:10px;padding:11px 0;border-bottom:1px solid #f0f2f6}.dashboard-page .activity-row:last-child{border-bottom:0}.dashboard-page .activity-icon{width:29px;height:29px;border-radius:9px;background:#eff2ff;color:#4664d0;display:grid;place-items:center}.dashboard-page .toolbar-button{border:1px solid #e3e8f0;background:white;border-radius:8px;padding:8px 12px;color:#4b5870;font-size:11px}.dashboard-page .toolbar-button.primary{background:#3158d9;color:#fff;border-color:#3158d9}.dashboard-page .metric-card{padding:16px}.dashboard-page .metric-value{font-size:23px;font-weight:500;letter-spacing:-.03em;margin:8px 0 4px}.dashboard-page .panel-pad{padding:17px 18px}.dashboard-page .panel-heading{font-size:13px;font-weight:500}.dashboard-page .panel-subheading{font-size:10px;color:#8994a8;margin-top:3px}
    @media(max-width:1050px){.dashboard-page .kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-page .main-grid,.dashboard-page .bottom-grid{grid-template-columns:1fr}}
    @media(max-width:640px){.dashboard-page .kpi-grid{gap:9px}.dashboard-page .metric-card{padding:12px}.dashboard-page .metric-value{font-size:19px}.dashboard-page .chart-box{height:220px}}
</style>
<div class="dashboard-page">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-4">
        <div>
            <div class="text-[10px] text-brand-600 font-semibold tracking-wide uppercase mb-1">{{ now()->format('l, d F Y') }}</div>
            <h1 class="text-2xl font-medium tracking-tight text-slate-900">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h1>
            <p class="text-xs subtle mt-1">Institute overview for {{ $appInstituteName ?? 'your institute' }}.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <label for="dashboard-branch" class="text-[11px] subtle">Campus</label>
                <select id="dashboard-branch" name="branch_id" onchange="this.form.submit()" class="text-xs bg-white border border-slate-200 rounded-lg px-2.5 py-2">
                    <option value="all" {{ $selectedBranchId === 'all' || !$selectedBranchId ? 'selected' : '' }}>All campuses</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ $selectedBranchId == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('enquiries.create') }}" class="toolbar-button primary inline-flex items-center gap-1"><i class="fa-solid fa-plus"></i> Add enquiry</a>
        </div>
    </div>

    <section class="kpi-grid" aria-label="Institute metrics">
        <article class="surface metric-card"><div class="flex justify-between items-center text-xs subtle"><span>Total students</span><span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 grid place-items-center"><i class="fa-solid fa-user-graduate"></i></span></div><div class="metric-value">{{ number_format($totalStudents) }}</div><div class="text-[10px] subtle">Across active institute branches</div></article>
        <article class="surface metric-card"><div class="flex justify-between items-center text-xs subtle"><span>New enquiries</span><span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 grid place-items-center"><i class="fa-solid fa-filter"></i></span></div><div class="metric-value">{{ number_format($newLeadsThisMonth) }}</div><div class="text-[10px] subtle">{{ number_format($conversionRate, 1) }}% lead-to-admission conversion</div></article>
        <article class="surface metric-card"><div class="flex justify-between items-center text-xs subtle"><span>Fees collected</span><span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 grid place-items-center"><i class="fa-solid fa-indian-rupee-sign"></i></span></div><div class="metric-value">₹{{ number_format($totalFeeCollected, 0) }}</div><div class="text-[10px] subtle">{{ number_format($totalEnquiries) }} enquiries in your pipeline</div></article>
        <article class="surface metric-card"><div class="flex justify-between items-center text-xs subtle"><span>Attendance today</span><span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 grid place-items-center"><i class="fa-solid fa-clipboard-check"></i></span></div><div class="metric-value">{{ $attendanceRateToday === null ? '—' : number_format($attendanceRateToday, 1).'%' }}</div><div class="text-[10px] subtle">Net operating balance ₹{{ number_format($netOperatingBalance, 0) }}</div></article>
    </section>

    <section class="main-grid">
        <article class="surface panel-pad">
            <div class="flex justify-between items-start mb-3"><div><h2 class="panel-heading">Fee collection</h2><p class="panel-subheading">Payments received and operating expenses · last 7 months</p></div><span class="tag">INR</span></div>
            <div class="chart-box"><canvas id="financeChart" role="img" aria-label="Monthly fees and expenses"></canvas></div>
        </article>
        <article class="surface panel-pad">
            <div class="mb-3"><h2 class="panel-heading">Enquiry pipeline</h2><p class="panel-subheading">{{ number_format($totalEnquiries) }} enquiries · current institute scope</p></div>
            <div class="pipeline-list">
                @foreach($pipeline as $label => $count)
                    <div class="grid grid-cols-[90px_minmax(0,1fr)_30px] items-center gap-2 text-[11px] text-slate-600"><span>{{ $label }}</span><div class="pipeline-track"><div class="pipeline-fill" style="width:{{ min(100, round(($count / $maxPipeline) * 100)) }}%"></div></div><span class="text-right font-medium text-slate-800">{{ number_format($count) }}</span></div>
                @endforeach
            </div>
            <div class="border-t border-slate-100 mt-3 pt-3 flex justify-between text-[11px]"><span class="subtle">Active batches</span><strong class="font-medium">{{ number_format($totalBatches) }}</strong></div>
            <div class="mt-3"><a href="{{ route('enquiries.index') }}" class="text-[11px] text-brand-600 font-medium">Open enquiries <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
        </article>
    </section>

    <section class="bottom-grid">
        <article class="surface panel-pad overflow-hidden">
            <div class="flex justify-between items-start mb-2"><div><h2 class="panel-heading">Recent enquiries</h2><p class="panel-subheading">Latest prospective students</p></div><a href="{{ route('enquiries.index') }}" class="text-[11px] text-brand-600">View all →</a></div>
            <div class="overflow-x-auto"><table class="mini-table"><thead><tr><th>LEAD</th><th>COURSE</th><th>STATUS</th><th></th></tr></thead><tbody>
                @forelse($recentEnquiries as $enquiry)
                    <tr><td><div class="font-medium text-slate-800">{{ $enquiry->student_name }}</div><div class="text-[10px] subtle">{{ $enquiry->phone }}</div></td><td>{{ $enquiry->course->name ?? 'General' }}</td><td><span class="tag {{ $enquiry->status === 'converted' ? 'success' : (in_array($enquiry->status, ['new','contacted']) ? 'warn' : '') }}">{{ str_replace('_', ' ', ucfirst($enquiry->status)) }}</span></td><td><a class="text-brand-600" href="{{ route('enquiries.show', $enquiry) }}">Open</a></td></tr>
                @empty
                    <tr><td colspan="4" class="text-center subtle py-7">No enquiries to show for this campus.</td></tr>
                @endforelse
            </tbody></table></div>
        </article>
        <article class="surface panel-pad overflow-hidden">
            <div class="flex justify-between items-start mb-2"><div><h2 class="panel-heading">Recent payments</h2><p class="panel-subheading">Latest cashier settlements</p></div><a href="{{ route('fees.payments') }}" class="text-[11px] text-brand-600">View all →</a></div>
            <div class="overflow-x-auto"><table class="mini-table"><thead><tr><th>RECEIPT</th><th>STUDENT</th><th>AMOUNT</th></tr></thead><tbody>
                @forelse($recentPayments as $payment)
                    <tr><td><div class="font-medium text-slate-800">{{ $payment->receipt_no }}</div><div class="text-[10px] subtle">{{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d M Y') }}</div></td><td>{{ $payment->student->full_name ?? 'Student' }}</td><td class="font-medium text-emerald-700">₹{{ number_format($payment->amount, 0) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center subtle py-7">No payments to show for this campus.</td></tr>
                @endforelse
            </tbody></table></div>
        </article>
    </section>

    <section class="surface panel-pad mt-4 overflow-hidden">
        <div class="flex justify-between items-start mb-2"><div><h2 class="panel-heading">Active batches</h2><p class="panel-subheading">Current classes and cohorts</p></div><a href="{{ route('batches.index') }}" class="text-[11px] text-brand-600">View all →</a></div>
        <div class="overflow-x-auto"><table class="mini-table"><thead><tr><th>BATCH</th><th>COURSE</th><th>MENTOR</th><th>CLASSROOM</th><th>STATUS</th></tr></thead><tbody>
            @forelse($activeBatches as $batch)
                <tr><td><a class="font-medium text-brand-700" href="{{ route('batches.show', $batch) }}">{{ $batch->name }}</a><div class="text-[10px] subtle">{{ $batch->code }}</div></td><td>{{ $batch->course->name ?? 'Course' }}</td><td>{{ $batch->mentor->name ?? 'Not assigned' }}</td><td>{{ $batch->classroom->room_name ?? '—' }}</td><td><span class="tag success">Active</span></td></tr>
            @empty
                <tr><td colspan="5" class="text-center subtle py-7">No active batches at this campus.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('financeChart');
    if (!canvas || typeof Chart === 'undefined') return;
    const rows = @json($monthlyPerformance);
    new Chart(canvas, {
        type: 'line',
        data: {
            labels: rows.map(row => row.label),
            datasets: [
                { label: 'Fees received', data: rows.map(row => row.payments), borderColor: '#4668e4', backgroundColor: 'rgba(70,104,228,.08)', fill: true, tension: .35, pointRadius: 3, pointHoverRadius: 5 },
                { label: 'Expenses', data: rows.map(row => row.expenses), borderColor: '#e09053', backgroundColor: 'rgba(224,144,83,.06)', fill: true, tension: .35, pointRadius: 3, pointHoverRadius: 5 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, padding: 18, color: '#72809a', font: { size: 10 } } }, tooltip: { callbacks: { label: context => `${context.dataset.label}: ₹${Number(context.raw).toLocaleString('en-IN')}` } } },
            scales: { y: { beginAtZero: true, grid: { color: '#edf0f5' }, border: { display: false }, ticks: { color: '#8792a7', callback: value => '₹' + Number(value).toLocaleString('en-IN') } }, x: { grid: { display: false }, border: { display: false }, ticks: { color: '#8792a7' } } }
        }
    });
});
</script>
@endpush
@endsection
