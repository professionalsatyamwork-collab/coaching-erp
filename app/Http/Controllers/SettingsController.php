<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function index()
    {
        $tenant = app(TenantContext::class)->institute();
        $institute = $tenant ?? Institute::with('company')->firstOrFail();
        $company = $institute->company;
        $branches = Branch::where('institute_id', $institute->id)->get();
        $users = User::with(['role', 'branch'])->where('institute_id', $institute->id)->paginate(15);
        $roles = Role::all();
        $settings = SystemSetting::where('institute_id', $institute->id)->get()->pluck('value', 'key');

        return view('settings.index', compact('company', 'institute', 'branches', 'users', 'roles', 'settings'));
    }

    public function storeBranch(Request $request)
    {
        $tenant = app(TenantContext::class)->institute();
        $instituteId = $tenant?->id ?? $request->input('institute_id');
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:50|unique:branches,code',
            'email' => 'nullable|email|max:191',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
        ]);
        if (!$instituteId || !Institute::whereKey($instituteId)->exists()) {
            abort(422, 'Select a valid institute.');
        }
        Branch::create($validated + ['institute_id' => $instituteId, 'status' => 'active']);
        return back()->with('success', 'New campus branch added successfully.');
    }

    public function storeUser(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasRole('institute_admin'), 403);
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'role_id' => 'required|exists:roles,id',
            'branch_id' => 'required|exists:branches,id',
            'designation' => 'nullable|string|max:100',
            'password' => 'required|string|min:10',
        ]);
        $role = Role::findOrFail($validated['role_id']);
        abort_if($role->slug === 'super_admin', 403, 'Super admin accounts cannot be created from institute settings.');
        $branch = Branch::findOrFail($validated['branch_id']);
        abort_unless((int) $role->institute_id === (int) $branch->institute_id || $role->institute_id === null, 422, 'Choose a role and branch from the same institute.');
        User::create([
            'company_id' => $branch->institute->company_id,
            'institute_id' => $branch->institute_id,
            'branch_id' => $branch->id,
            'role_id' => $role->id,
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'user_type' => $role->slug,
            'designation' => $validated['designation'] ?? null,
            'status' => 'active',
            'password' => Hash::make($validated['password']),
        ]);
        return back()->with('success', 'User account created successfully.');
    }

    public function updateSettings(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasRole('institute_admin'), 403);
        $tenant = app(TenantContext::class)->institute();
        $institute = $tenant ?? Institute::firstOrFail();
        $data = $request->validate([
            'institute_name' => 'sometimes|required|string|max:191',
            'institute_tagline' => 'nullable|string|max:191',
            'institute_code' => 'sometimes|required|string|max:50|unique:institutes,code,'.$institute->id,
            'institute_email' => 'nullable|email|max:191',
            'institute_phone' => 'nullable|string|max:30',
            'institute_website' => 'nullable|url|max:191',
            'institute_address' => 'nullable|string|max:2000',
            'institute_city' => 'nullable|string|max:100',
            'institute_state' => 'nullable|string|max:100',
            'institute_pincode' => 'nullable|string|max:20',
            'registration_no' => 'nullable|string|max:100',
            'gstin' => 'nullable|string|max:30',
            'logo' => 'nullable|image|max:2048',
            'currency_symbol' => 'nullable|string|max:10',
            'currency_code' => 'nullable|string|max:10',
            'academic_session_current' => 'nullable|string|max:100',
            'tax_name' => 'nullable|string|max:50',
            'default_tax_rate' => 'nullable|numeric|min:0|max:100',
            'attendance_threshold_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        $instituteFields = [
            'institute_name' => 'name', 'institute_tagline' => 'tagline', 'institute_code' => 'code',
            'institute_email' => 'email', 'institute_phone' => 'phone', 'institute_website' => 'website',
            'institute_address' => 'address', 'institute_city' => 'city', 'institute_state' => 'state',
            'institute_pincode' => 'pincode', 'registration_no' => 'registration_no', 'gstin' => 'gstin',
        ];
        $instituteUpdates = [];
        foreach ($instituteFields as $input => $column) {
            if (array_key_exists($input, $data)) {
                $instituteUpdates[$column] = $data[$input];
            }
        }
        if ($request->hasFile('logo')) {
            $oldLogo = $institute->logo;
            $instituteUpdates['logo'] = $request->file('logo')->store('institutes/'.$institute->id, 'public');
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
        }
        if ($instituteUpdates) {
            $institute->update($instituteUpdates);
        }

        $settingKeys = [
            'currency_symbol', 'currency_code', 'academic_session_current', 'tax_name',
            'default_tax_rate', 'attendance_threshold_percentage',
        ];
        foreach ($settingKeys as $key) {
            if (array_key_exists($key, $data)) {
                SystemSetting::updateOrCreate(
                    ['institute_id' => $institute->id, 'key' => $key],
                    ['value' => (string) $data[$key], 'group' => 'general']
                );
            }
        }
        foreach (['email_alerts_enabled', 'sms_gateway_enabled', 'whatsapp_alerts_enabled'] as $key) {
            SystemSetting::updateOrCreate(
                ['institute_id' => $institute->id, 'key' => $key],
                ['value' => $request->boolean($key) ? '1' : '0', 'group' => 'general']
            );
        }

        Cache::forget('system_settings_dict_'.$institute->id);
        Cache::forget('default_institute');
        Cache::forget('default_company');
        return back()->with('success', 'Institute profile and branding settings updated successfully.');
    }
}
