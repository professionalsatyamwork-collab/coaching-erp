<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolvePortalStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || (!$user->isParent() && !$user->isStudent())) {
            return $next($request);
        }

        $students = $user->portalStudents();
        abort_if($students->isEmpty(), 403, 'No linked student profile is available.');

        $requestedId = $request->query('student_id');
        $sessionId = $request->session()->get('portal_student_id');
        $student = $requestedId
            ? $students->firstWhere('id', (int) $requestedId)
            : $students->firstWhere('id', (int) $sessionId);
        $student ??= $students->first();

        // Query-string selection is never trusted on its own: only a student
        // returned by the authenticated user's institute-scoped relationships can be selected.
        if ($requestedId && !$students->contains('id', (int) $requestedId)) {
            abort(404);
        }

        $request->session()->put('portal_student_id', $student->id);
        $request->attributes->set('portal_students', $students);
        $request->attributes->set('portal_student', $student);
        view()->share('portalStudents', $students);
        view()->share('portalStudent', $student);

        return $next($request);
    }
}
