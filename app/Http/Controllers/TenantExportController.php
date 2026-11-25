<?php

namespace App\Http\Controllers;

use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantExportController extends Controller
{
    private array $tables = [
        'branches', 'academic_sessions', 'roles', 'users', 'enquiry_sources', 'enquiries',
        'enquiry_followups', 'counselling_sessions', 'demo_classes', 'course_categories',
        'courses', 'subjects', 'classrooms', 'batches', 'batch_faculty', 'timetables',
        'students', 'admissions', 'batch_students', 'student_documents', 'student_attendances',
        'staff_attendances', 'fee_structures', 'fee_installments', 'student_fee_dues',
        'payments', 'expenses', 'exams', 'exam_questions', 'student_exam_attempts',
        'assignments', 'assignment_submissions', 'study_materials', 'certificates',
        'placement_records', 'system_settings', 'activity_logs', 'announcements',
    ];

    public function download()
    {
        $institute = app(TenantContext::class)->institute();
        abort_unless($institute, 404);
        $filename = 'institute-'.$institute->code.'-export-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($institute): void {
            echo '{"format":"webotapp-tenant-export-v1","exported_at":'.json_encode(now()->toIso8601String()).',"institute":';
            echo json_encode($institute->only(['id', 'name', 'code', 'email', 'phone', 'logo', 'website', 'address', 'city', 'state', 'pincode', 'registration_no', 'gstin']), JSON_THROW_ON_ERROR);
            echo ',"company":'.json_encode($institute->company?->only(['name']), JSON_THROW_ON_ERROR);
            $subscription = $institute->subscription()->with('plan')->first();
            $subscriptionExport = $subscription?->only(['status', 'trial_ends_at', 'current_period_ends_at', 'cancelled_at']) ?? [];
            $subscriptionExport['plan'] = $subscription?->plan?->name;
            echo ',"subscription":'.json_encode($subscriptionExport, JSON_THROW_ON_ERROR);
            echo ',"tables":{';
            $firstTable = true;
            foreach ($this->tables as $table) {
                if (!Schema::hasColumn($table, 'institute_id')) {
                    continue;
                }
                if (!$firstTable) {
                    echo ',';
                }
                $firstTable = false;
                echo json_encode($table).':[';
                $firstRow = true;
                $query = DB::table($table)->where('institute_id', $institute->id);
                if ($table === 'roles') {
                    $query->orWhereNull('institute_id');
                }
                foreach ($query->orderBy('id')->cursor() as $row) {
                    $values = (array) $row;
                    if ($table === 'users') {
                        unset($values['password'], $values['remember_token']);
                    }
                    if ($table === 'system_settings' && preg_match('/secret|password|token|api[_-]?key/i', (string) ($values['key'] ?? ''))) {
                        $values['value'] = '[redacted]';
                    }
                    if (!$firstRow) {
                        echo ',';
                    }
                    $firstRow = false;
                    echo json_encode($values, JSON_THROW_ON_ERROR);
                }
                echo ']';
            }
            echo '}}';
        }, $filename, ['Content-Type' => 'application/json; charset=utf-8']);
    }
}
