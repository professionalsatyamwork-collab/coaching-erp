<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\{User, Student, Role};

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $input = trim($request->input('email'));
        $password = $request->input('password');

        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');
        $user = null;

        // 1. Direct email lookup
        if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', strtolower($input))->first();

            // Alias fallback: student1.aarav@apexcoach.test maps to the first seeded student
            if (app()->environment(['local', 'testing']) && !$user && strtolower($input) === 'student1.aarav@apexcoach.test') {
                $user = User::where('user_type', 'student')->first();
            }
        }

        // 2. Admission No, Roll No, or Phone lookup
        if (!$user) {
            $student = Student::where('admission_no', $input)
                ->orWhere('roll_no', $input)
                ->orWhere('phone', $input)
                ->orWhere('email', $input)
                ->first();

            if ($student) {
                $user = $student->user ?? User::where('email', $student->email)->first();
            }
        }

        // 3. Username shortcuts
        if (app()->environment(['local', 'testing']) && !$user) {
            if (in_array(strtolower($input), ['student', 'student1', 'student@coaching.com', 'student@webotapp.com'])) {
                $user = User::where('user_type', 'student')->first();
            }
        }

        // 4. Verify password if user resolved
        if ($user && $user->status === 'active' && Hash::check($password, $user->password)) {
            $this->recordLogin($request, $user);
            Auth::login($user, $remember);
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, ' . $user->name);
        }

        // 5. Standard fallback attempt
        if (filter_var($input, FILTER_VALIDATE_EMAIL) && Auth::attempt(['email' => strtolower($input), 'password' => $password, 'status' => 'active'], $remember)) {
            $this->recordLogin($request, Auth::user());
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, ' . Auth::user()->name);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    private function recordLogin(Request $request, User $user): void
    {
        DB::table('user_login_events')->insert([
            'user_id' => $user->id,
            'institute_id' => $user->institute_id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_type' => $user->user_type,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'logged_in_at' => now(),
        ]);
        $user->forceFill(['last_login_at' => now()])->save();
    }

    public function quickLogin(Request $request, $type)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        $user = match($type) {
            'admin' => User::where('user_type', 'super_admin')->first(),
            'counsellor' => User::where('user_type', 'counsellor')->first(),
            'accountant' => User::where('user_type', 'accountant')->first(),
            'faculty' => User::where('user_type', 'faculty')->first(),
            'student' => User::where('user_type', 'student')->first() ?? Student::first()?->user,
            'parent' => $this->demoParentUser(),
            default => User::first(),
        };

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            $roleLabel = $user->user_type ? ucwords(str_replace('_', ' ', $user->user_type)) : 'Portal';
            return redirect()->route('dashboard')->with('success', "Logged in as {$user->name} ({$roleLabel})");
        }

        return redirect()->route('login');
    }

    private function demoParentUser(): ?User
    {
        $student = Student::whereNotNull('father_phone')->first()
            ?? Student::whereNotNull('guardian_phone')->first()
            ?? Student::whereNotNull('mother_phone')->first();
        if (!$student) {
            return null;
        }

        $phone = $student->father_phone ?: ($student->guardian_phone ?: $student->mother_phone);
        $demoEmail = 'parent.demo.' . $student->id . '@webotapp.test';
        $existingParent = User::where('user_type', 'parent')
            ->where(fn ($query) => $query->where('phone', $phone)->orWhere('email', $demoEmail))
            ->first();
        if ($existingParent) {
            return $existingParent;
        }

        $branch = $student->branch;
        $role = Role::where('slug', 'parent')
            ->where(function ($query) use ($student): void {
                $query->where('institute_id', $student->institute_id)->orWhereNull('institute_id');
            })
            ->first();
        if (!$branch || !$role) {
            return null;
        }

        return User::create([
            'company_id' => $branch->institute?->company_id,
            'institute_id' => $student->institute_id,
            'branch_id' => $student->branch_id,
            'role_id' => $role->id,
            'name' => $student->father_name ?: ($student->guardian_name ?: ($student->mother_name ?: 'Demo Parent')),
            'email' => $demoEmail,
            'phone' => $phone,
            'user_type' => 'parent',
            'status' => 'active',
            'password' => Hash::make(Str::random(48)),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('info', 'You have been successfully logged out.');
    }
}
