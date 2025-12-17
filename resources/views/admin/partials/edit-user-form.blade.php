@props(['user'])

<form method="POST" action="{{ route('admin.users.update', $user) }}" id="edit-user-form-{{ $user->id }}"
    class="edit-user-form" data-user-id="{{ $user->id }}">
    @csrf
    @method('PATCH')
    <div class="space-y-4">
        <div class="flex flex-col gap-2">
            <label for="edit-username-{{ $user->id }}" class="text-sm font-medium text-gray-700">Username</label>
            <input id="edit-username-{{ $user->id }}" name="username" type="text" required minlength="3"
                maxlength="50" value="{{ $user->username }}"
                class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="john_doe">
            <p class="text-xs text-gray-500">3-50 characters</p>
        </div>

        <div class="flex flex-col gap-2">
            <label for="edit-email-{{ $user->id }}" class="text-sm font-medium text-gray-700">Email Address</label>
            <input id="edit-email-{{ $user->id }}" name="email" type="email" required
                value="{{ $user->email }}"
                class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="you@example.com">
        </div>

        <div class="flex flex-col gap-2">
            <label for="edit-password-{{ $user->id }}" class="text-sm font-medium text-gray-700">Password</label>
            <input id="edit-password-{{ $user->id }}" name="password" type="password" minlength="8"
                autocomplete="new-password"
                class="edit-password-input bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="••••••••">
            <p class="text-xs text-gray-500">Leave blank to keep current password</p>
        </div>

        <div class="flex flex-col gap-2">
            <label for="edit-password-confirmation-{{ $user->id }}"
                class="text-sm font-medium text-gray-700">Confirm Password</label>
            <input id="edit-password-confirmation-{{ $user->id }}" name="password_confirmation" type="password"
                minlength="8" autocomplete="new-password"
                class="edit-password-confirmation-input bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                placeholder="••••••••">
            <p class="edit-password-error text-xs text-red-600 hidden">Passwords do not match</p>
        </div>
    </div>
</form>
