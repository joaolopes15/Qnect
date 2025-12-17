<div class="space-y-3 w-full">
    <div class="bg-white shadow-sm hover:shadow-md rounded-lg border border-gray-200 p-6 transition-shadow">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Sign-in Methods</h2>
        <div class="space-y-3">
            <div
                class="flex items-center justify-between p-4 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="lucide lucide-key-round-icon lucide-key-round h-6 w-6 text-gray-600">
                        <path
                            d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z" />
                        <circle cx="16.5" cy="7.5" r=".5" fill="currentColor" />
                    </svg>
                    <span class="font-semibold text-gray-900 text-sm">Password</span>
                </div>
                @if ($user->password)
                    <span class="px-3 py-1.5 bg-brand-50 text-brand-600 text-xs font-semibold rounded-md">Active</span>
                @else
                    <span class="px-3 py-1.5 bg-gray-200 text-gray-600 text-xs font-semibold rounded-md">Not Set</span>
                @endif
            </div>
            @if ($user->id_oauth)
                <div
                    class="flex items-center justify-between p-4 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/google-logo.png') }}" alt="Google Logo"
                            class="h-6 w-6 drop-shadow-sm">
                        <span class="font-semibold text-gray-900 text-sm">Google</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            class="px-3 py-1.5 bg-brand-50 text-brand-600 text-xs font-semibold rounded-md">Connected</span>
                        <form method="POST" action="{{ route('google.disconnect') }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-700 font-semibold text-xs rounded-md transition-colors">
                                Disconnect
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div
                    class="flex items-center justify-between p-4 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/google-logo.png') }}" alt="Google Logo"
                            class="h-6 w-6 drop-shadow-sm">
                        <span class="font-semibold text-gray-900 text-sm">Google</span>
                    </div>
                    <a href="{{ route('google-auth') }}"
                        class="px-3 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-600 hover:text-brand-700 font-semibold text-xs rounded-md transition-colors">
                        Connect
                    </a>
                </div>
            @endif
        </div>
    </div>
    <div class="bg-white shadow-sm hover:shadow-md rounded-lg border border-gray-200 p-6 transition-shadow">
        <h2 class="text-xl font-bold text-gray-900 mb-4">
            {{ $user->password ? 'Change Password' : 'Set Password' }}
        </h2>

        <form id="password-form" method="POST" action="{{ route('profile.update.password') }}">
            @csrf
            @method('PUT')

            @if ($user->password)
                <div class="mb-4">
                    <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">Current
                        Password</label>
                    <input type="password" name="current_password" id="current_password" required
                        autocomplete="current-password"
                        class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                        placeholder="••••••••">
                </div>
            @endif

            <div class="mb-4">
                <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                <input type="password" name="new_password" id="new_password" required autocomplete="new-password"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="••••••••">
            </div>

            <div class="mb-2">
                <label for="new_password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">Confirm
                    New
                    Password</label>
                <input type="password" name="new_password_confirmation" id="new_password_confirmation" required
                    autocomplete="new-password"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="••••••••">
            </div>
        </form>
    </div>

    <div
        class="flex flex-row items-center bg-red-50 shadow-sm hover:shadow-md rounded-lg border border-red-200 p-6 transition-shadow justify-between">
        <div>
            <h2 class="text-xl font-bold text-red-600 mb-2">Danger Zone</h2>
            <p class="text-sm text-gray-600">Once you delete your account, there is no going back. Please be
                certain.
            </p>
        </div>
        <button type="button" id="delete-account-btn"
            class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-semibold text-sm rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
            Delete Account
        </button>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const deleteBtn = document.getElementById('delete-account-btn');

        deleteBtn.addEventListener('click', function() {
            showModal({
                title: 'Delete Account',
                content: 'Are you sure you want to delete your account? This action cannot be undone.',
                buttons: [{
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Delete Account',
                        class: 'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer',
                        onClick: () => {
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = '{{ route('profile.destroy') }}';
                            form.innerHTML = '@csrf @method('DELETE')';
                            document.body.appendChild(form);
                            form.submit();
                        }
                    }
                ]
            });
        });
    });
</script>
