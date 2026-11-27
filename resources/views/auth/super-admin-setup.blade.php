<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Set up ERP owner</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
<main class="w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl">
    <img src="{{ asset('images/dse-education-erp-logo.jpeg') }}" alt="DSE Education ERP logo" class="mx-auto mb-4 h-20 w-20 rounded-xl object-contain">
    <h1 class="text-2xl font-bold text-slate-900">Set up the ERP owner</h1>
    <p class="mt-2 text-sm text-slate-600">Create the one global superadmin account. This setup closes automatically after the account is created.</p>
    @if($errors->any())<div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('super-admin-setup.store') }}" class="mt-6 space-y-4">
        @csrf
        <label class="block text-sm font-medium text-slate-700">One-time setup key
            <input type="password" name="setup_key" required autocomplete="off" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium text-slate-700">Your name
            <input name="name" value="{{ old('name') }}" required maxlength="191" autocomplete="name" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium text-slate-700">Login email
            <input type="email" name="email" value="{{ old('email', request('email')) }}" required maxlength="191" autocomplete="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium text-slate-700">Choose a strong password (12+ characters)
            <input type="password" name="password" required minlength="12" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium text-slate-700">Confirm password
            <input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <button class="w-full rounded-lg bg-indigo-700 px-4 py-3 font-semibold text-white">Create superadmin account</button>
    </form>
</main></body></html>
