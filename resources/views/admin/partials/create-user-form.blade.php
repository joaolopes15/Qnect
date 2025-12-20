<form method="POST" action="{{ route('admin.users.store') }}" id="create-user-form">
    @csrf
    <div class="space-y-4">
        <div class="flex flex-col gap-2">
            <label for="username" class="text-sm font-medium text-gray-700">Username</label>
            <input id="username" name="username" type="text" required minlength="3" maxlength="50"
                class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="john_doe">
        </div>

        <div class="flex flex-col gap-2">
            <label for="email" class="text-sm font-medium text-gray-700">Email Address</label>
            <input id="email" name="email" type="email" required
                class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="you@example.com">
        </div>

        <div class="flex flex-col gap-2">
            <label for="password" class="text-sm font-medium text-gray-700">Password</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="••••••••">
        </div>

        <div class="flex flex-col gap-2">
            <label for="password_confirmation" class="text-sm font-medium text-gray-700">Confirm Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                autocomplete="new-password"
                class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="••••••••">
            <p id="password-error" class="text-xs text-red-600 hidden">Passwords do not match</p>
        </div>
    </div>
</form>
