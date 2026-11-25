<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('parent_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_no', 24)->unique();
            $table->unsignedBigInteger('institute_id')->index();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->text('description');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 32)->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reviewer_remarks')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['institute_id', 'student_id', 'status']);
            $table->index(['parent_user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_requests');
    }
};
