<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminSetupController extends Controller
{
    public function create()
    {
        abort_unless($this->setupIsAvailable(), 404);

        return view('auth.super-admin-setup');
    }

    public function store(Request $request)
    {
        abort_unless($this->setupIsAvailable(), 404);

        $data = $request->validate([
            'setup_key' => ['required', 'string', 'max:200'],
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:12'],
        ]);
        $expectedKey = (string) config('app.super_admin_setup_key');
        abort_unless($expectedKey !== '' && hash_equals($expectedKey, $data['setup_key']), 403, 'Invalid setup key.');

        DB::transaction(function () use ($data): void {
            abort_if($this->globalSuperAdminExists(), 409, 'The superadmin account has already been set up.');

            $role = Role::withoutGlobalScopes()
                ->whereNull('institute_id')
                ->where('slug', 'super_admin')
                ->first();

            if (!$role) {
                $role = Role::create([
                    'name' => 'Super Administrator',
                    'slug' => 'super_admin',
                    'description' => 'Global DSE Education ERP owner',
                    'is_system' => true,
                ]);
            }

            User::create([
                'company_id' => null,
                'institute_id' => null,
                'branch_id' => null,
                'role_id' => $role->id,
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'user_type' => 'super_admin',
                'status' => 'active',
                'password' => Hash::make($data['password']),
            ]);
        });

        return redirect()->route('login')->with('info', 'Superadmin account created. You can now sign in with your email and password.');
    }

    private function setupIsAvailable(): bool
    {
        return (string) config('app.super_admin_setup_key') !== '' && !$this->globalSuperAdminExists();
    }

    private function globalSuperAdminExists(): bool
    {
        return User::withoutGlobalScopes()
            ->where('user_type', 'super_admin')
            ->whereNull('institute_id')
            ->exists();
    }
}
