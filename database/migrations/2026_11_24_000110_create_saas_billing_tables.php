<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('monthly_price', 10, 2)->default(0);
            $table->unsignedInteger('max_students')->nullable();
            $table->unsignedInteger('max_branches')->nullable();
            $table->string('razorpay_plan_id')->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institute_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('trialing')->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('razorpay_subscription_id')->nullable()->unique();
            $table->string('razorpay_customer_id')->nullable();
            $table->text('checkout_url')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider_event_id')->unique();
            $table->string('event_name');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('plans')->insertOrIgnore([
            ['name' => 'Existing Institute', 'slug' => 'legacy', 'monthly_price' => 0, 'max_students' => null, 'max_branches' => null, 'is_active' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Trial', 'slug' => 'trial', 'monthly_price' => 0, 'max_students' => 100, 'max_branches' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Growth', 'slug' => 'growth', 'monthly_price' => 1499, 'max_students' => 500, 'max_branches' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Scale', 'slug' => 'scale', 'monthly_price' => 3999, 'max_students' => 2500, 'max_branches' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $legacyPlan = DB::table('plans')->where('slug', 'legacy')->value('id');
        if ($legacyPlan) {
            DB::table('institutes')->orderBy('id')->chunkById(200, function ($institutes) use ($legacyPlan): void {
                foreach ($institutes as $institute) {
                    DB::table('subscriptions')->insertOrIgnore([
                        'institute_id' => $institute->id,
                        'plan_id' => $legacyPlan,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_webhook_events');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
