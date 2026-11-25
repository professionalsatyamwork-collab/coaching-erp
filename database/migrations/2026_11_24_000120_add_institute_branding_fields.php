<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->string('logo')->nullable();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('pincode')->nullable();
            $table->string('registration_no')->nullable();
            $table->string('gstin')->nullable();
        });
        DB::table('institutes')->orderBy('id')->chunkById(200, function ($institutes): void {
            foreach ($institutes as $institute) {
                $company = DB::table('companies')->where('id', $institute->company_id)->first();
                if (!$company) {
                    continue;
                }
                DB::table('institutes')->where('id', $institute->id)->update([
                    'website' => $company->website,
                    'address' => $company->address,
                    'city' => $company->city,
                    'state' => $company->state,
                    'pincode' => $company->pincode,
                    'registration_no' => $company->registration_no,
                    'gstin' => $company->gstin,
                    'logo' => $company->logo,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->dropColumn(['logo', 'website', 'address', 'city', 'state', 'pincode', 'registration_no', 'gstin']);
        });
    }
};
