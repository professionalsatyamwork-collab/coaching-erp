<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('institute_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
        });
        DB::table('users')->whereNull('institute_id')->whereNotNull('branch_id')->orderBy('id')->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                $instituteId = DB::table('branches')->where('id', $user->branch_id)->value('institute_id');
                if ($instituteId) {
                    DB::table('users')->where('id', $user->id)->update(['institute_id' => $instituteId]);
                }
            }
        });

        Schema::table('system_settings', function (Blueprint $table): void {
            $table->foreignId('institute_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('institute_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('institute_id');
        });
    }
};
