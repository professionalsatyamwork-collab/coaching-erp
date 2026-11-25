<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Choose a new password</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
<main class="w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl">
    <h1 class="text-2xl font-bold">Choose a new password</h1>
    @if($errors->any())<div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="block text-sm font-medium">Email
            <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium">New password
            <input type="password" name="password" required minlength="10" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium">Confirm new password
            <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <button class="w-full rounded-lg bg-indigo-700 px-4 py-3 font-semibold text-white">Update password</button>
    </form>
</main></body></html>
