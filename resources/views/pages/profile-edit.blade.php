@extends('layouts.app')

@section('content')
    <div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-4">

        <div id="js-success-message" class="hidden mb-6 rounded-md bg-green-50 p-4 border border-green-200">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p id="js-success-text" class="text-sm font-medium text-green-800"></p>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Profile Picture</h2>

            <form id="profile-picture-form" method="POST" action="{{ route('profile.update.picture') }}"
                enctype="multipart/form-data">
                @csrf
                @method('POST')

                <div class="mb-4 flex items-center gap-6">
                    <div
                        class="h-24 w-24 rounded-full bg-gray-300 flex items-center justify-center text-2xl font-bold text-gray-600 overflow-hidden border border-gray-400">
                        <img id="preview-image" src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}"
                            class="h-full w-full object-cover">
                    </div>
                    <div class="flex-1">
                        <label for="profile_picture" class="block text-sm font-medium text-gray-700 mb-2">Upload new
                            picture</label>
                        <input type="file" name="profile_picture" id="profile_picture"
                            accept="image/png,image/jpg,image/jpeg,image/gif"
                            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        @error('profile_picture')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">PNG, JPG, JPEG or GIF (MAX. 2MB)</p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4">
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition">
                        Upload Picture
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Edit Profile Details</h2>

            <form id="profile-form" method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <div class="mb-4">
                    <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                    <input type="text" name="username" id="username" value="{{ old('username', $user->username) }}"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    @error('username')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('profile.show') }}" class="text-gray-600 hover:text-gray-900 font-medium">Cancel</a>
                    <button type="submit"
                        class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">{{ $user->password ? 'Change password' : 'Set password' }}
            </h2>

            <form id="password-form" method="POST" action="{{ route('profile.update.password') }}">
                @csrf
                @method('PUT')

                @if ($user->password)
                    <div class="mb-4">
                        <label for="current_password" class="block text-sm font-medium text-gray-700">Current
                            Password</label>
                        <input type="password" name="current_password" id="current_password" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                        @error('current_password')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="mb-4">
                    <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                    <input type="password" name="new_password" id="new_password" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    @error('new_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label for="new_password_confirmation" class="block text-sm font-medium text-gray-700">Confirm New
                        Password</label>
                    <input type="password" name="new_password_confirmation" id="new_password_confirmation" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                </div>

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('profile.show') }}" class="text-gray-600 hover:text-gray-900 font-medium">Cancel</a>
                    <button type="submit"
                        class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition">
                        {{ $user->password ? 'Change Password' : 'Set Password' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Sign in methods</h2>
            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 border border-gray-300 rounded-md">
                    <div class="flex items-center gap-4">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="lucide lucide-key-round-icon lucide-key-round h-8 w-8">
                            <path
                                d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z" />
                            <circle cx="16.5" cy="7.5" r=".5" fill="currentColor" />
                        </svg>
                        <span class="font-medium text-gray-900">Password</span>
                    </div>
                    @if ($user->password)
                        <a href="#password-form"
                            class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition">
                            Change Password
                        </a>
                    @else
                        <a href="#password-form"
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition">
                            Set Password
                        </a>
                    @endif
                </div>
            </div>
            <div class="space-y-4 mt-2">
                @if ($user->id_oauth)
                    <div class="flex items-center justify-between p-4 border border-gray-300 rounded-md">
                        <div class="flex items-center gap-4">
                            <img src="{{ asset('images/google-logo.png') }}" alt="Google Logo"
                                class="h-8 w-8 drop-shadow-md">
                            <span class="font-medium text-gray-900">Signed in with Google</span>
                        </div>
                        <form method="POST" action="{{ route('google.disconnect') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded transition">
                                Disconnect
                            </button>
                        </form>
                    </div>
                @else
                    <div class="flex items-center justify-between p-4 border border-gray-300 rounded-md">
                        <div class="flex items-center gap-4">
                            <img src="{{ asset('images/google-logo.png') }}" alt="Google Logo"
                                class="h-8 w-8 drop-shadow-md">
                            <span class="font-medium text-gray-900">Sign in with Google</span>
                        </div>
                        <a href="{{ route('google-auth') }}"
                            class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition">
                            Connect
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- AJAX SCRIPT --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            // Profile picture preview
            const profilePictureInput = document.getElementById('profile_picture');
            const previewImage = document.getElementById('preview-image');

            if (profilePictureInput && previewImage) {
                profilePictureInput.addEventListener('change', (e) => {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            previewImage.src = e.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            async function handleFormSubmit(e) {
                e.preventDefault();

                const form = e.target;
                const formData = new FormData(form);
                const url = form.action;

                const successBox = document.getElementById('js-success-message');
                const successText = document.getElementById('js-success-text');


                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    });

                    if (!response.ok) {
                        const errorData = await response.json();
                        alert(errorData.message || 'Error updating data.');
                        return;
                    }

                    const data = await response.json();

                    if (data.success) {
                        successText.textContent = data.message;
                        successBox.classList.remove('hidden');
                        window.scrollTo({
                            top: 0,
                            behavior: 'smooth'
                        });

                        if (form.id === 'password-form') {
                            form.reset();
                        }
                    }
                } catch (error) {
                    console.error(error);
                    alert('An unexpected error occurred.');
                }
            }

            const profileForm = document.getElementById('profile-form');
            const passwordForm = document.getElementById('password-form');

            if (profileForm) profileForm.addEventListener('submit', handleFormSubmit);
            if (passwordForm) passwordForm.addEventListener('submit', handleFormSubmit);
        });
    </script>
@endsection
