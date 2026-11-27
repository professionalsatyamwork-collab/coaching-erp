<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\FeeInstallment;
use App\Models\FeeStructure;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InstituteSignupController extends Controller
{
    public function create()
    {
        abort_if(app(\App\Support\TenantContext::class)->institute(), 403, 'Institute signup must start from the main application site.');
        return view('auth.institute-signup');
    }

    public function store(Request $request)
    {
        abort_if(app(\App\Support\TenantContext::class)->institute(), 403, 'Institute signup must start from the main application site.');
        $data = $request->validate([
            'institute_name' => ['required', 'string', 'max:191'],
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:10'],
        ]);

        $created = DB::transaction(function () use ($data): array {
            $base = Str::upper(Str::substr(Str::slug($data['institute_name']), 0, 12)) ?: 'INSTITUTE';
            $code = $base.'-'.Str::upper(Str::random(5));
            $company = Company::create([
                'name' => $data['institute_name'],
                'code' => 'CO-'.$code,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => 'active',
            ]);
            $institute = Institute::create([
                'company_id' => $company->id,
                'name' => $data['institute_name'],
                'code' => $code,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => 'active',
            ]);

            $branch = Branch::create([
                'institute_id' => $institute->id,
                'name' => 'Main Branch',
                'code' => 'MAIN-'.$code,
                'is_main' => true,
                'status' => 'active',
            ]);

            $year = now()->year;
            $session = AcademicSession::create([
                'institute_id' => $institute->id,
                'name' => $year.'-'.($year + 1),
                'code' => 'AY-'.$code,
                'start_date' => now()->startOfYear()->toDateString(),
                'end_date' => now()->startOfYear()->addYear()->subDay()->toDateString(),
                'is_current' => true,
                'status' => 'active',
            ]);

            $roles = [];
            foreach ([
                ['Institute Admin', 'institute_admin'],
                ['Teacher', 'teacher'],
                ['Accountant', 'accountant'],
                ['Student', 'student'],
                ['Parent', 'parent'],
            ] as [$roleName, $slug]) {
                $roles[$slug] = Role::create([
                    'institute_id' => $institute->id,
                    'name' => $roleName,
                    'slug' => $slug,
                    'description' => $roleName.' access for '.$institute->name,
                    'is_system' => false,
                ]);
            }

            $admin = User::create([
                'company_id' => $company->id,
                'institute_id' => $institute->id,
                'branch_id' => $branch->id,
                'role_id' => $roles['institute_admin']->id,
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'user_type' => 'institute_admin',
                'status' => 'active',
                'password' => Hash::make($data['password']),
            ]);

            $category = CourseCategory::create([
                'institute_id' => $institute->id,
                'name' => 'General Coaching',
                'slug' => 'general-coaching',
                'description' => 'Default category; edit it in Courses and Syllabus.',
            ]);
            $course = Course::create([
                'institute_id' => $institute->id,
                'category_id' => $category->id,
                'name' => 'Foundation Course',
                'code' => 'FOUND-'.$code,
                'duration_value' => 12,
                'duration_unit' => 'months',
                'delivery_mode' => 'offline',
                'base_fee' => 0,
                'gst_percentage' => 0,
                'total_fee' => 0,
                'description' => 'Starter course. Update its fee and syllabus before enrolling students.',
                'status' => 'active',
            ]);
            $fee = FeeStructure::create([
                'institute_id' => $institute->id,
                'course_id' => $course->id,
                'name' => 'Standard 3-installment plan',
                'total_amount' => 0,
                'installment_count' => 3,
                'is_active' => true,
            ]);
            foreach ([1 => 0, 2 => 30, 3 => 60] as $number => $dueDays) {
                FeeInstallment::create([
                    'fee_structure_id' => $fee->id,
                    'installment_number' => $number,
                    'name' => 'Installment '.$number,
                    'due_days_offset' => $dueDays,
                    'percentage' => 100 / 3,
                    'amount' => 0,
                ]);
            }
            $classroom = Classroom::create([
                'branch_id' => $branch->id,
                'room_number' => 'MAIN',
                'room_name' => 'Main Classroom',
                'seating_capacity' => 30,
                'status' => 'active',
            ]);
            Batch::create([
                'branch_id' => $branch->id,
                'course_id' => $course->id,
                'academic_session_id' => $session->id,
                'name' => 'Foundation Batch',
                'code' => 'BATCH-'.$code,
                'start_date' => now()->toDateString(),
                'capacity' => 30,
                'delivery_mode' => 'offline',
                'classroom_id' => $classroom->id,
                'status' => 'upcoming',
            ]);

            $trialPlan = Plan::where('slug', 'trial')->where('is_active', true)->firstOrFail();
            Subscription::create([
                'institute_id' => $institute->id,
                'plan_id' => $trialPlan->id,
                'status' => 'trialing',
                'trial_ends_at' => now()->addDays(14),
            ]);
            foreach (['institute_name' => $institute->name, 'currency_symbol' => '₹', 'currency_code' => 'INR'] as $key => $value) {
                \App\Models\SystemSetting::create([
                    'institute_id' => $institute->id,
                    'key' => $key,
                    'value' => $value,
                    'group' => 'general',
                ]);
            }

            return compact('institute', 'admin');
        });

        auth()->login($created['admin']);
        $request->session()->regenerate();
        return redirect()->route('billing.index')->with('success', 'Your institute is ready and the 14-day free trial is active. No payment is due today. Review your plan below, then open the dashboard when you are ready.');
    }
}
