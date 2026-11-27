<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoginActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->hasRole('institute_admin') || $user->hasRole('branch_manager'), 403);

        $query = DB::table('user_login_events')
            ->leftJoin('institutes', 'institutes.id', '=', 'user_login_events.institute_id')
            ->select(['user_login_events.user_name', 'user_login_events.user_email', 'user_login_events.user_type', 'user_login_events.institute_id', 'institutes.name as institute_name', 'user_login_events.ip_address', 'user_login_events.logged_in_at']);
        if (!$user->isSuperAdmin()) {
            $query->where('user_login_events.institute_id', $user->institute_id);
        }

        return view('settings.login-activity', [
            'events' => $query->orderByDesc('user_login_events.logged_in_at')->paginate(30),
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}
