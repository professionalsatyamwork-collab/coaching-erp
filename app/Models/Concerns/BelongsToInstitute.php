<?php

namespace App\Models\Concerns;

use App\Models\Scopes\InstituteScope;

trait BelongsToInstitute
{
    protected static function bootBelongsToInstitute(): void
    {
        static::addGlobalScope(new InstituteScope());

        static::creating(function ($model): void {
            $tenantId = app(\App\Support\TenantContext::class)->id() ?? static::inferInstituteId($model);
            if (!$tenantId) {
                return;
            }
            if (isset($model->institute_id) && (int) $model->institute_id !== $tenantId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'institute_id' => 'This record must belong to the selected institute.',
                ]);
            }
            static::enforcePlanLimits($model, $tenantId);
            $model->institute_id = $tenantId;
            if ($model->branch_id ?? null) {
                $belongsToTenant = \Illuminate\Support\Facades\DB::table('branches')
                    ->where('id', $model->branch_id)->where('institute_id', $tenantId)->exists();
                if (!$belongsToTenant) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'branch_id' => 'Choose a campus from the selected institute.',
                    ]);
                }
            }
            static::validateTenantReferences($model, $tenantId);
        });
        static::updating(function ($model): void {
            $tenantId = app(\App\Support\TenantContext::class)->id();
            if (!$tenantId) {
                return;
            }
            if (isset($model->institute_id) && (int) $model->institute_id !== $tenantId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'institute_id' => 'A record cannot be moved to another institute.',
                ]);
            }
            static::validateTenantReferences($model, $tenantId);
        });
    }

    private static function inferInstituteId($model): ?int
    {
        $db = \Illuminate\Support\Facades\DB::connection($model->getConnectionName());
        if ($model->branch_id ?? null) {
            return $db->table('branches')->where('id', $model->branch_id)->value('institute_id');
        }

        $owners = [
            'subjects' => ['courses', 'course_id'],
            'batch_faculty' => ['batches', 'batch_id'],
            'batch_students' => ['batches', 'batch_id'],
            'enquiry_followups' => ['enquiries', 'enquiry_id'],
            'counselling_sessions' => ['enquiries', 'enquiry_id'],
            'fee_installments' => ['fee_structures', 'fee_structure_id'],
            'exam_questions' => ['exams', 'exam_id'],
            'student_exam_attempts' => ['exams', 'exam_id'],
            'student_documents' => ['students', 'student_id'],
            'assignment_submissions' => ['assignments', 'assignment_id'],
            'placement_records' => ['students', 'student_id'],
            'activity_logs' => ['users', 'user_id'],
        ];
        $owner = $owners[$model->getTable()] ?? null;
        if (!$owner || !($model->{$owner[1]} ?? null)) {
            return null;
        }
        [$table, $foreignKey] = $owner;
        $parent = $db->table($table)->where('id', $model->{$foreignKey})->first();
        if (!$parent) {
            return null;
        }
        if (isset($parent->institute_id)) {
            return (int) $parent->institute_id;
        }
        return isset($parent->branch_id)
            ? $db->table('branches')->where('id', $parent->branch_id)->value('institute_id')
            : null;
    }

    private static function enforcePlanLimits($model, int $tenantId): void
    {
        if (!in_array($model->getTable(), ['students', 'branches'], true)
            || !\Illuminate\Support\Facades\Schema::hasTable('subscriptions')) {
            return;
        }
        $db = \Illuminate\Support\Facades\DB::connection($model->getConnectionName());
        $subscription = $db->table('subscriptions')
            ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->where('subscriptions.institute_id', $tenantId)
            ->select(['subscriptions.status', 'subscriptions.trial_ends_at', 'subscriptions.current_period_ends_at', 'plans.max_students', 'plans.max_branches'])
            ->first();
        if (!$subscription) {
            return;
        }
        $now = now();
        $entitled = ($subscription->status === 'trialing' && $subscription->trial_ends_at && \Illuminate\Support\Carbon::parse($subscription->trial_ends_at)->isFuture())
            || ($subscription->status === 'active' && (!$subscription->current_period_ends_at || \Illuminate\Support\Carbon::parse($subscription->current_period_ends_at)->isFuture()));
        if (!$entitled) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'subscription' => 'This institute is in read-only mode. Update billing to continue.',
            ]);
        }

        $limitColumn = $model->getTable() === 'students' ? 'max_students' : 'max_branches';
        $limit = $subscription->{$limitColumn};
        if ($limit !== null) {
            $current = $db->table($model->getTable())->where('institute_id', $tenantId)->count();
            if ($current >= (int) $limit) {
                $label = $model->getTable() === 'students' ? 'student' : 'branch';
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'plan' => 'Your current plan allows up to '.$limit.' '.$label.($limit === 1 ? '' : 's').'. Upgrade the plan to add more.',
                ]);
            }
        }
    }

    private static function validateTenantReferences($model, int $tenantId): void
    {
        $references = [
            'users' => ['role_id' => 'roles', 'branch_id' => 'branches'],
            'course_categories' => [],
            'courses' => ['category_id' => 'course_categories'],
            'subjects' => ['course_id' => 'courses'],
            'classrooms' => ['branch_id' => 'branches'],
            'batches' => ['branch_id' => 'branches', 'course_id' => 'courses', 'academic_session_id' => 'academic_sessions', 'classroom_id' => 'classrooms', 'primary_mentor_id' => 'users'],
            'batch_faculty' => ['batch_id' => 'batches', 'faculty_id' => 'users', 'subject_id' => 'subjects'],
            'timetables' => ['branch_id' => 'branches', 'batch_id' => 'batches', 'subject_id' => 'subjects', 'faculty_id' => 'users', 'classroom_id' => 'classrooms'],
            'enquiries' => ['branch_id' => 'branches', 'interested_course_id' => 'courses', 'enquiry_source_id' => 'enquiry_sources', 'assigned_to' => 'users'],
            'enquiry_followups' => ['enquiry_id' => 'enquiries', 'user_id' => 'users'],
            'counselling_sessions' => ['enquiry_id' => 'enquiries', 'counsellor_id' => 'users'],
            'demo_classes' => ['branch_id' => 'branches', 'enquiry_id' => 'enquiries', 'faculty_id' => 'users'],
            'students' => ['branch_id' => 'branches', 'user_id' => 'users'],
            'admissions' => ['branch_id' => 'branches', 'academic_session_id' => 'academic_sessions', 'student_id' => 'students', 'course_id' => 'courses', 'batch_id' => 'batches', 'enquiry_id' => 'enquiries', 'admitted_by' => 'users'],
            'batch_students' => ['batch_id' => 'batches', 'student_id' => 'students'],
            'student_documents' => ['student_id' => 'students', 'verified_by' => 'users'],
            'student_attendances' => ['branch_id' => 'branches', 'batch_id' => 'batches', 'student_id' => 'students', 'subject_id' => 'subjects', 'marked_by' => 'users'],
            'staff_attendances' => ['branch_id' => 'branches', 'user_id' => 'users'],
            'fee_structures' => ['course_id' => 'courses'],
            'fee_installments' => ['fee_structure_id' => 'fee_structures'],
            'student_fee_dues' => ['branch_id' => 'branches', 'student_id' => 'students', 'admission_id' => 'admissions'],
            'payments' => ['branch_id' => 'branches', 'student_id' => 'students', 'student_fee_due_id' => 'student_fee_dues', 'received_by' => 'users'],
            'expenses' => ['branch_id' => 'branches', 'approved_by' => 'users'],
            'exams' => ['branch_id' => 'branches', 'course_id' => 'courses', 'batch_id' => 'batches', 'subject_id' => 'subjects', 'created_by' => 'users'],
            'exam_questions' => ['exam_id' => 'exams'],
            'student_exam_attempts' => ['exam_id' => 'exams', 'student_id' => 'students'],
            'assignments' => ['branch_id' => 'branches', 'batch_id' => 'batches', 'subject_id' => 'subjects', 'faculty_id' => 'users'],
            'assignment_submissions' => ['assignment_id' => 'assignments', 'student_id' => 'students'],
            'study_materials' => ['branch_id' => 'branches', 'course_id' => 'courses', 'subject_id' => 'subjects', 'uploaded_by' => 'users'],
            'certificates' => ['branch_id' => 'branches', 'student_id' => 'students', 'course_id' => 'courses', 'issued_by' => 'users'],
            'placement_records' => ['branch_id' => 'branches', 'student_id' => 'students'],
            'announcements' => ['branch_id' => 'branches', 'created_by' => 'users'],
        ][$model->getTable()] ?? [];

        $db = \Illuminate\Support\Facades\DB::connection($model->getConnectionName());
        foreach ($references as $attribute => $table) {
            $id = $model->{$attribute} ?? null;
            if (!$id) {
                continue;
            }
            $query = $db->table($table)->where('id', $id);
            if ($table === 'branches') {
                $query->where('institute_id', $tenantId);
            } elseif ($table === 'roles') {
                $query->where(fn ($roles) => $roles->where('institute_id', $tenantId)->orWhereNull('institute_id'));
            } elseif ($table === 'users') {
                $query->where(fn ($users) => $users->where('institute_id', $tenantId)
                    ->orWhere(fn ($global) => $global->whereNull('institute_id')->where('user_type', 'super_admin')));
            } else {
                $query->where('institute_id', $tenantId);
            }
            if (!$query->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $attribute => 'Choose a related record from the same institute.',
                ]);
            }
        }
    }
}
