<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleAccess
{
    private array $access = [
        'dashboard' => ['branch_manager', 'counsellor', 'accountant', 'faculty', 'teacher', 'student', 'parent'],
        'portal' => ['student', 'parent'],
        'parent-requests' => ['branch_manager', 'parent'],
        'enquiries' => ['branch_manager', 'counsellor'],
        'admissions' => ['branch_manager', 'counsellor', 'accountant'],
        'students' => ['branch_manager', 'counsellor', 'accountant', 'faculty', 'teacher', 'student', 'parent'],
        'courses' => ['branch_manager', 'faculty', 'teacher'],
        'batches' => ['branch_manager', 'faculty', 'teacher', 'student', 'parent'],
        'attendance' => ['branch_manager', 'faculty', 'teacher', 'student', 'parent'],
        'fees' => ['branch_manager', 'accountant', 'student', 'parent'],
        'exams' => ['branch_manager', 'faculty', 'teacher', 'student', 'parent'],
        'lms' => ['branch_manager', 'faculty', 'teacher', 'student', 'parent'],
        'certificates' => ['branch_manager', 'student', 'parent'],
        'expenses' => ['branch_manager', 'accountant'],
        'reports' => ['branch_manager', 'accountant'],
        'settings' => ['branch_manager'],
        'billing' => [],
    ];

    private array $readOnly = ['student', 'parent'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || $user->isSuperAdmin() || $user->hasRole('institute_admin')) {
            return $next($request);
        }
        $module = explode('/', trim($request->path(), '/'))[0] ?: 'dashboard';
        $role = $user->role?->slug ?? $user->user_type;
        if (!in_array($role, $this->access[$module] ?? [], true)) {
            abort(403, 'Your institute role cannot access this area.');
        }
        if (in_array($role, ['student', 'parent'], true)
            && in_array($module, ['batches', 'attendance', 'fees'], true)) {
            $portalRoutes = [
                'batches.index',
                'attendance.index',
                'fees.index',
                'fees.payments',
                'fees.receipt',
            ];
            abort_unless($request->isMethodSafe() && $request->routeIs(...$portalRoutes), 403,
                'This portal option is view-only for students and parents.');
        }
        if (in_array($role, ['student', 'parent'], true) && $module === 'students') {
            abort_unless($request->routeIs('students.show') && $request->isMethodSafe(), 403);
            $routeStudent = $request->route('student');
            $student = $routeStudent instanceof \App\Models\Student
                ? $routeStudent
                : \App\Models\Student::findOrFail($routeStudent);
            $ownsRecord = $role === 'student'
                ? (int) $student->user_id === (int) $user->id
                : $user->portalStudents()->contains('id', $student->id);
            abort_unless($ownsRecord, 404);
        }
        if (in_array($role, ['student', 'parent'], true) && $module === 'exams') {
            if ($request->routeIs('exams.index') && $request->isMethodSafe()) {
                abort_if($user->portalStudents()->isEmpty(), 403, 'No student profile is linked to this account.');
            } elseif ($request->routeIs('exams.report-card') && $request->isMethodSafe()) {
                $routeStudent = $request->route('student');
                $studentId = $routeStudent instanceof \App\Models\Student ? $routeStudent->id : $routeStudent;
                abort_unless($user->portalStudents()->contains('id', (int) $studentId), 404);
            } else {
                abort(403, 'Students and parents can only view their linked exam list and report cards.');
            }
        }
        if (in_array($role, ['student', 'parent'], true) && $module === 'certificates') {
            if ($request->routeIs('certificates.index') && $request->isMethodSafe()) {
                abort_if($user->portalStudents()->isEmpty(), 403, 'No student profile is linked to this account.');
            } elseif ($request->routeIs('certificates.show') && $request->isMethodSafe()) {
                $routeCertificate = $request->route('certificate');
                $certificate = $routeCertificate instanceof \App\Models\Certificate
                    ? $routeCertificate
                    : \App\Models\Certificate::findOrFail($routeCertificate);
                abort_unless($user->portalStudents()->contains('id', $certificate->student_id), 404);
            } else {
                abort(403);
            }
        }
        if (in_array($role, ['faculty', 'teacher', 'counsellor', 'accountant'], true)
            && in_array($module, ['students', 'courses', 'batches'], true)
            && !$request->isMethodSafe()) {
            abort(403, 'This role has read-only access to institute records in this area.');
        }
        if ($role === 'accountant' && $module === 'admissions' && !$request->isMethodSafe()) {
            abort(403, 'Accountants can view admissions but cannot create them.');
        }
        if (in_array($role, ['faculty', 'teacher'], true) && $module === 'exams'
            && !$request->isMethodSafe() && !$request->routeIs('exams.marks.store')) {
            abort(403, 'Teachers can enter marks for an existing exam, not create or delete exams.');
        }
        if (in_array($role, $this->readOnly, true) && !$request->isMethodSafe()) {
            if ($role === 'parent' && $request->routeIs('parent-requests.store')) {
                return $next($request);
            }
            abort(403, 'Your institute role has read-only access here.');
        }
        return $next($request);
    }
}
