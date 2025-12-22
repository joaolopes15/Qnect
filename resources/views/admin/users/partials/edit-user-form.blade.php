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
        @if (Auth::id() !== $user->id)
            <div class="border-t pt-4 mt-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Role Management</h3>
                <div class="flex flex-col lg:flex-row gap-2">
                    @if (!$user->isModerator())
                        @can('promoteToModerator', $user)
                            <button type="button"
                                class="role-action-btn text-center w-full items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 transition-colors cursor-pointer"
                                data-action="make-moderator" data-url="{{ route('admin.users.make-moderator', $user) }}"
                                data-method="POST"
                                data-message="Are you sure you want to make {{ $user->username }} a moderator?"
                                data-success-message="User promoted to moderator successfully!">
                                Make Moderator
                            </button>
                        @endcan
                    @else
                        @can('demoteFromModerator', $user)
                            <button type="button"
                                class="role-action-btn text-center w-full items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 transition-colors cursor-pointer"
                                data-action="remove-moderator"
                                data-url="{{ route('admin.users.remove-moderator', $user) }}" data-method="DELETE"
                                data-message="Are you sure you want to remove moderator role from {{ $user->username }}?"
                                data-success-message="Moderator role removed successfully!">
                                Remove Moderator
                            </button>
                        @endcan
                    @endif

                    @if (!$user->isAdmin())
                        @can('promoteToAdministrator', $user)
                            <button type="button"
                                class="role-action-btn text-center w-full items-center px-3 py-1.5 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 transition-colors cursor-pointer"
                                data-action="make-admin" data-url="{{ route('admin.users.make-administrator', $user) }}"
                                data-method="POST"
                                data-message="Are you sure you want to make {{ $user->username }} an administrator?"
                                data-success-message="User promoted to administrator successfully!">
                                Make Admin
                            </button>
                        @endcan
                    @else
                        @can('demoteFromAdministrator', $user)
                            <button type="button"
                                class="role-action-btn text-center w-full items-center px-3 py-1.5 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 transition-colors cursor-pointer"
                                data-action="remove-admin"
                                data-url="{{ route('admin.users.remove-administrator', $user) }}" data-method="DELETE"
                                data-message="Are you sure you want to remove administrator role from {{ $user->username }}?"
                                data-success-message="Administrator role removed successfully!">
                                Remove Admin
                            </button>
                        @endcan
                    @endif
                </div>
            </div>
        @endif
    </div>
</form>
