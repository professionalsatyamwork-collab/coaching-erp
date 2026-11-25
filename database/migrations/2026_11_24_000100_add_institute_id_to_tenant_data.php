<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $owners = [
        'subjects' => ['courses', 'course_id', 'institute_id'],
        'batch_faculty' => ['batches', 'batch_id', 'branch_id'],
        'batch_students' => ['batches', 'batch_id', 'branch_id'],
        'enquiry_followups' => ['enquiries', 'enquiry_id', 'branch_id'],
        'counselling_sessions' => ['enquiries', 'enquiry_id', 'branch_id'],
        'fee_installments' => ['fee_structures', 'fee_structure_id', 'institute_id'],
        'exam_questions' => ['exams', 'exam_id', 'branch_id'],
        'student_exam_attempts' => ['exams', 'exam_id', 'branch_id'],
        'student_documents' => ['students', 'student_id', 'branch_id'],
        'assignment_submissions' => ['assignments', 'assignment_id', 'branch_id'],
        'placement_records' => ['students', 'student_id', 'branch_id'],
        'activity_logs' => ['users', 'user_id', 'institute_id'],
    ];

    private array $branchTables = [
        'enquiries', 'demo_classes', 'classrooms', 'batches', 'timetables',
        'students', 'admissions', 'student_attendances', 'staff_attendances',
        'student_fee_dues', 'payments', 'expenses', 'exams', 'assignments',
        'study_materials', 'certificates', 'announcements',
    ];

    private array $instituteTables = [
        'academic_sessions', 'course_categories', 'courses', 'fee_structures',
        'users', 'system_settings', 'roles',
    ];

    public function up(): void
    {
        $tables = array_unique(array_merge($this->branchTables, $this->instituteTables, array_keys($this->owners), ['enquiry_sources']));
        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'institute_id')) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('institute_id')->nullable()->index();
            });
        }

        foreach ($this->branchTables as $tableName) {
            $this->backfillFromBranch($tableName);
        }
        foreach ($this->owners as $tableName => [$ownerTable, $foreignKey, $ownerKey]) {
            $this->backfillFromOwner($tableName, $ownerTable, $foreignKey, $ownerKey);
        }
        if (Schema::hasColumn('users', 'branch_id')) {
            $this->backfillFromBranch('users');
            DB::table('users')->where('user_type', 'super_admin')->update(['institute_id' => null]);
        }

        $firstInstituteId = DB::table('institutes')->orderBy('id')->value('id');
        if ($firstInstituteId) {
            foreach (['enquiry_sources', 'system_settings'] as $tableName) {
                if (Schema::hasColumn($tableName, 'institute_id')) {
                    DB::table($tableName)->whereNull('institute_id')->update(['institute_id' => $firstInstituteId]);
                }
            }
        }

        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropUnique(['slug']);
                $table->unique(['institute_id', 'slug']);
            });
            DB::table('roles')->whereNull('institute_id')->update(['is_system' => true]);
        }
        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table): void {
                $table->dropUnique(['key']);
                $table->unique(['institute_id', 'key']);
            });
        }
    }

    private function backfillFromBranch(string $tableName): void
    {
        if (!Schema::hasColumn($tableName, 'branch_id')) {
            return;
        }
        DB::table($tableName)->whereNull('institute_id')->whereNotNull('branch_id')
            ->select(['id', 'branch_id'])->orderBy('id')->chunkById(500, function ($rows) use ($tableName): void {
                $branches = DB::table('branches')->whereIn('id', $rows->pluck('branch_id')->unique())->pluck('institute_id', 'id');
                foreach ($rows as $row) {
                    if (isset($branches[$row->branch_id])) {
                        DB::table($tableName)->where('id', $row->id)->update(['institute_id' => $branches[$row->branch_id]]);
                    }
                }
            });
    }

    private function backfillFromOwner(string $tableName, string $ownerTable, string $foreignKey, string $ownerKey): void
    {
        if (!Schema::hasColumn($tableName, $foreignKey)) {
            return;
        }
        DB::table($tableName)->whereNull('institute_id')->whereNotNull($foreignKey)
            ->select(['id', $foreignKey])->orderBy('id')->chunkById(500, function ($rows) use ($tableName, $ownerTable, $foreignKey, $ownerKey): void {
                $owners = DB::table($ownerTable)->whereIn('id', $rows->pluck($foreignKey)->unique())->get(['id', $ownerKey])->keyBy('id');
                $branchIds = $ownerKey === 'branch_id' ? $owners->pluck('branch_id')->filter()->unique() : collect();
                $branches = $branchIds->isEmpty() ? collect() : DB::table('branches')->whereIn('id', $branchIds)->pluck('institute_id', 'id');
                foreach ($rows as $row) {
                    $owner = $owners->get($row->{$foreignKey});
                    $instituteId = $owner ? ($ownerKey === 'branch_id' ? $branches->get($owner->branch_id) : $owner->institute_id) : null;
                    if ($instituteId) {
                        DB::table($tableName)->where('id', $row->id)->update(['institute_id' => $instituteId]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table): void {
                $table->dropUnique(['institute_id', 'key']);
                $table->unique('key');
            });
        }
        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropUnique(['institute_id', 'slug']);
                $table->unique('slug');
            });
        }
        $tables = array_unique(array_merge($this->branchTables, $this->instituteTables, array_keys($this->owners), ['enquiry_sources']));
        foreach ($tables as $tableName) {
            if (Schema::hasColumn($tableName, 'institute_id') && !in_array($tableName, ['users', 'system_settings'], true)) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn('institute_id'));
            }
        }
    }
};
