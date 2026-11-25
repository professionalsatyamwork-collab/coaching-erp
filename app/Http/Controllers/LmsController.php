<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\{Assignment, AssignmentSubmission, StudyMaterial, Course, Subject, Batch, Branch};

class LmsController extends Controller
{
    public function assignments(Request $request)
    {
        $query = Assignment::with(['batch.course', 'subject', 'faculty', 'submissions']);
        if (auth()->user()->isStudent() || auth()->user()->isParent()) {
            $student = $request->attributes->get('portal_student');
            $students = $student ? collect([$student]) : auth()->user()->portalStudents();
            $batchIds = $students->flatMap(fn ($student) => $student->batches->pluck('id'))->unique();
            $studentIds = $students->pluck('id');
            $query->whereIn('batch_id', $batchIds)->with(['submissions' => fn ($submissions) => $submissions->whereIn('student_id', $studentIds)]);
        }
        $assignments = $query->latest()->paginate(15);
        $batches = Batch::where('status', 'active')->get();
        $subjects = Subject::all();
        if (auth()->user()->isStudent() || auth()->user()->isParent()) {
            $student = $request->attributes->get('portal_student');
            $students = $student ? collect([$student]) : auth()->user()->portalStudents();
            $batchIds = $students->flatMap(fn ($student) => $student->batches->pluck('id'))->unique();
            $courseIds = $students->flatMap(fn ($student) => $student->batches->pluck('course_id'))
                ->merge($students->flatMap(fn ($student) => $student->admissions->pluck('course_id')))->unique();
            $batches = $batches->whereIn('id', $batchIds);
            $subjects = $subjects->whereIn('course_id', $courseIds);
        }

        return view('lms.assignments', compact('assignments', 'batches', 'subjects'));
    }

    public function storeAssignment(Request $request)
    {
        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:191',
            'description' => 'nullable|string',
            'due_datetime' => 'required|date',
            'max_marks' => 'required|numeric|min:1',
        ]);

        $batch = Batch::findOrFail($validated['batch_id']);
        $validated['branch_id'] = $batch->branch_id;
        $validated['faculty_id'] = auth()->id();
        $validated['status'] = 'active';

        Assignment::create($validated);

        return back()->with('success', 'Assignment published successfully for batch: ' . $batch->name);
    }

    public function materials(Request $request)
    {
        $query = StudyMaterial::with(['course', 'subject'])->latest();

        if (auth()->user()->isStudent() || auth()->user()->isParent()) {
            $student = $request->attributes->get('portal_student');
            $students = $student ? collect([$student]) : auth()->user()->portalStudents();
            $courseIds = $students->flatMap(fn ($student) => $student->batches->pluck('course_id'))
                ->merge($students->flatMap(fn ($student) => $student->admissions->pluck('course_id')))->unique();
            $query->whereIn('course_id', $courseIds);
        }

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        $materials = $query->paginate(15)->withQueryString();
        $courses = Course::where('status', 'active')->get();
        if (auth()->user()->isStudent() || auth()->user()->isParent()) {
            $courses = $courses->whereIn('id', $courseIds ?? collect());
        }

        return view('lms.materials', compact('materials', 'courses'));
    }

    public function storeMaterial(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'title' => 'required|string|max:191',
            'material_type' => 'required|in:pdf,video_link,document,audio,notes',
            'external_url' => 'nullable|url',
            'description' => 'nullable|string',
        ]);

        $course = Course::findOrFail($validated['course_id']);
        $validated['branch_id'] = auth()->user()->branch_id
            ?? Branch::where('institute_id', $course->institute_id)->value('id');
        abort_unless($validated['branch_id'], 422, 'Create a branch before uploading institute materials.');
        $validated['uploaded_by'] = auth()->id();

        StudyMaterial::create($validated);

        return back()->with('success', 'Study material uploaded successfully.');
    }
}

