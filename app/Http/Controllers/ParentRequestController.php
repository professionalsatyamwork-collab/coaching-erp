<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ParentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ParentRequestController extends Controller
{
    private const CATEGORIES = [
        'leave' => 'Leave application', 'batch_change' => 'Batch change',
        'fee_installment' => 'Fee installment plan', 'fee_extension' => 'Fee due-date extension',
        'profile_correction' => 'Profile correction', 'meeting' => 'Parent-teacher meeting',
        'general_query' => 'Academic query', 'support' => 'Support request',
        'document_correction' => 'Document correction / reissue',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $isParent = $user->isParent();
        $query = ParentRequest::with(['student', 'parent', 'reviewer'])->latest();
        if ($isParent) {
            $query->where('parent_user_id', $user->id)
                ->where('student_id', $request->attributes->get('portal_student')->id);
        }
        return view('parent-requests.index', [
            'requests' => $query->paginate(15)->withQueryString(),
            'categories' => self::CATEGORIES,
            'isParent' => $isParent,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isParent(), 403);
        $student = $request->attributes->get('portal_student');
        $validated = $request->validate([
            'category' => 'required|in:'.implode(',', array_keys(self::CATEGORIES)),
            'description' => 'required|string|min:10|max:3000',
            'start_date' => 'nullable|date|after_or_equal:today|required_if:category,leave',
            'end_date' => 'nullable|date|after_or_equal:start_date|required_if:category,leave',
        ]);

        $duplicate = ParentRequest::where('parent_user_id', $request->user()->id)
            ->where('student_id', $student->id)->where('category', $validated['category'])
            ->whereIn('status', ['submitted', 'under_review', 'more_information_required'])
            ->when($validated['category'] === 'leave', fn ($q) => $q
                ->where('start_date', $validated['start_date'])->where('end_date', $validated['end_date']))
            ->where('created_at', '>=', now()->subMinutes(10))->exists();
        if ($duplicate) {
            return back()->withErrors(['category' => 'A similar request is already awaiting review.'])->withInput();
        }

        $parentRequest = ParentRequest::create([
            'request_no' => 'PR-'.now()->format('ym').'-'.Str::upper(Str::random(6)),
            'branch_id' => $student->branch_id,
            'parent_user_id' => $request->user()->id,
            'student_id' => $student->id,
            'category' => $validated['category'],
            'description' => $validated['description'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'status' => 'submitted',
        ]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'parent_request_submitted',
            'module' => 'parent_requests',
            'description' => 'Parent request '.$parentRequest->request_no.' submitted.',
            'ip_address' => $request->ip(),
        ]);
        return redirect()->route('parent-requests.index')->with('success', 'Request submitted for institute review. It has not changed attendance, fees, or enrollment.');
    }

    public function review(Request $request, ParentRequest $parentRequest)
    {
        abort_if($request->user()->isParent() || $request->user()->isStudent(), 403);
        $validated = $request->validate([
            'status' => 'required|in:under_review,more_information_required,approved,rejected,resolved',
            'reviewer_remarks' => 'nullable|string|max:2000',
        ]);
        $parentRequest->update([
            ...$validated,
            'reviewed_by' => $request->user()->id,
            'responded_at' => now(),
        ]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'parent_request_reviewed',
            'module' => 'parent_requests',
            'description' => 'Request '.$parentRequest->request_no.' status changed to '.$validated['status'].'.',
            'ip_address' => $request->ip(),
        ]);
        return back()->with('success', 'Request status updated.');
    }
}
