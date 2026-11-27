<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create your institute workspace</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
    <main class="w-full max-w-xl rounded-2xl bg-white p-8 shadow-2xl">
        <a href="{{ route('login') }}" class="text-sm text-indigo-700">← Back to sign in</a>
        <h1 class="mt-5 text-2xl font-bold text-slate-900">Start your coaching institute</h1>
        <p class="mt-2 text-sm text-slate-600">We’ll set up your workspace, main branch, default roles, first batch and a 14-day free trial. After signup, you’ll see your trial and plan details before heading to the dashboard. No payment is due to start the trial.</p>
        @if($errors->any())
            <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('institute-signup.store') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block text-sm font-medium text-slate-700">Institute name
                <input name="institute_name" value="{{ old('institute_name') }}" required maxlength="191" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" />
            </label>
            <label class="block text-sm font-medium text-slate-700">Your name
                <input name="name" value="{{ old('name') }}" required maxlength="191" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" />
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">Work email
                    <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" />
                </label>
                <label class="block text-sm font-medium text-slate-700">Phone (optional)
                    <input name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" />
                </label>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">Password
                    <input type="password" name="password" required minlength="10" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" />
                </label>
                <label class="block text-sm font-medium text-slate-700">Confirm password
                    <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" />
                </label>
            </div>
            <button class="w-full rounded-lg bg-indigo-700 px-4 py-3 font-semibold text-white hover:bg-indigo-800">Create institute and start trial</button>
        </form>
    </main>
</body>
</html>
