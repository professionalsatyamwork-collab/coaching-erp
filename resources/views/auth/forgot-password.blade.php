<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reset password</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
<main class="w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl">
    <a href="{{ route('login') }}" class="text-sm text-indigo-700">← Back to sign in</a>
    <h1 class="mt-5 text-2xl font-bold">Forgot your password?</h1>
    <p class="mt-2 text-sm text-slate-600">Enter your account email and we’ll send a reset link if email delivery is enabled.</p>
    @if(session('status'))<div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
    @if(session('mail_setup_required'))<div class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Password recovery email is not configured yet. Please contact your institute administrator for help.</div>@endif
    @if($errors->any())<div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        <label class="block text-sm font-medium">Email
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <button class="w-full rounded-lg bg-indigo-700 px-4 py-3 font-semibold text-white">Send reset link</button>
    </form>
</main></body></html>
