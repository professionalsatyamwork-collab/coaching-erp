<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Timetable;
use Illuminate\Http\Request;

class ParentPortalController extends Controller
{
    public function timetable(Request $request)
    {
        $student = $request->attributes->get('portal_student');
        abort_unless($student, 403);
        $batchIds = $student->batches()->pluck('batches.id');
        $timetable = Timetable::with(['batch.course', 'subject', 'faculty', 'classroom'])
            ->whereIn('batch_id', $batchIds)
            ->where('status', 'active')
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('start_time')->get();

        return view('portal.timetable', compact('student', 'timetable'));
    }

    public function announcements(Request $request)
    {
        $student = $request->attributes->get('portal_student');
        abort_unless($student, 403);
        $announcements = Announcement::with('branch')
            ->whereIn('target_audience', ['all', 'students', 'parents'])
            ->whereDate('publish_date', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('expire_date')->orWhereDate('expire_date', '>=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $student->branch_id))
            ->orderByDesc('is_pinned')->orderByDesc('publish_date')->paginate(10);

        return view('portal.announcements', compact('student', 'announcements'));
    }
}
