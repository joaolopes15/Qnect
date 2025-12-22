@extends('layouts.app')

@section('title', 'Edit Profile - Qnect')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => 'Your Profile',
        ])
        <div class="flex lg:flex-row flex-col gap-6">
        <div
            class="p-4 flex flex-col items-center text-center bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow lg:max-w-xs w-full h-fit space-y-3 z-10">
            <div
                class="h-48 w-48 rounded-full bg-gray-200 flex items-center justify-center text-2xl font-bold text-gray-600 shadow-sm hover:shadow-md border border-gray-200 transition-shadow overflow-hidden">
                <img id="preview-image" src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}"
                    class="h-full w-full object-cover">
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $user->username }}</h1>
            <p class="px-2 py-1 rounded-md text-sm bg-gray-100 text-gray-700 border border-gray-200">Member since:
                {{ \Carbon\Carbon::parse($user->registration_date)->format('d/m/Y') }}</p>
            <div class="px-3 py-2 w-full rounded-md bg-gray-100 text-gray-700 text-left border border-gray-200">
                <p class="text-xs mb-1">Email</p>
                <p class="font-semibold">{{ $user->email }}</p>
            </div>
            <div class="flex lg:flex-row flex-col gap-2 w-full">
                <a href="{{ route('profile.show') }}"
                    class="bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-3 rounded-md w-full transition-all cursor-pointer text-center block">
                    Discard
                </a>
                <button id="save-button" type="button"
                    class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-3 rounded-md w-full transition-all cursor-pointer text-center">
                    Save
                </button>
            </div>
        </div>

        <div class="flex-1 w-full">
            @php
                $tabs = [
                    [
                        'id' => 'profile',
                        'label' => 'Profile',
                        'content' => view('profile.partials.edit-profile-tab', ['user' => $user])->render(),
                    ],
                    [
                        'id' => 'security',
                        'label' => 'Security',
                        'content' => view('profile.partials.edit-security-tab', ['user' => $user])->render(),
                    ],
                ];
            @endphp
        @include('partials.tab-list', ['tabs' => $tabs])
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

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

            const saveButton = document.getElementById('save-button');
            if (saveButton) {
                saveButton.addEventListener('click', async () => {
                    const profilePictureForm = document.getElementById('profile-picture-form');
                    const profileForm = document.getElementById('profile-form');
                    const passwordForm = document.getElementById('password-form');

                    let hasChanges = false;
                    let errors = [];

                    if (profilePictureInput && profilePictureInput.files.length > 0) {
                        hasChanges = true;
                        const result = await submitForm(profilePictureForm);
                        if (!result.success) {
                            errors.push(result.message || 'Error updating profile picture.');
                        }
                    }

                    const usernameInput = document.getElementById('username');
                    const emailInput = document.getElementById('email');
                    if (usernameInput && emailInput) {
                        const usernameChanged = usernameInput.value !== usernameInput.defaultValue;
                        const emailChanged = emailInput.value !== emailInput.defaultValue;

                        if (usernameChanged || emailChanged) {
                            hasChanges = true;
                            const result = await submitForm(profileForm);
                            if (!result.success) {
                                errors.push(result.message || 'Error updating profile.');
                            }
                        }
                    }

                    const newPasswordInput = document.getElementById('new_password');
                    if (newPasswordInput && newPasswordInput.value) {
                        hasChanges = true;
                        const result = await submitForm(passwordForm);
                        if (result.success) {
                            passwordForm.reset();
                        } else {
                            errors.push(result.message || 'Error updating password.');
                        }
                    }

                    if (errors.length > 0) {
                        errors.forEach(error => {
                            window.showToast(error, 'error', 5000);
                        });
                    } else if (hasChanges) {
                        sessionStorage.setItem('profileUpdateSuccess', 'Profile updated successfully!');
                        window.location.href = '{{ route('profile.show') }}';
                    } else {
                        window.showToast('No changes to save.', 'error', 3000);
                    }
                });
            }

            async function submitForm(form) {
                if (!form) return {
                    success: false,
                    message: 'Form not found'
                };

                const formData = new FormData(form);
                const url = form.action;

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
                        return {
                            success: false,
                            message: errorData.message || 'Error occurred'
                        };
                    }

                    const data = await response.json();
                    return {
                        success: data.success || false,
                        message: data.message || ''
                    };
                } catch (error) {
                    console.error(error);
                    return {
                        success: false,
                        message: 'An unexpected error occurred.'
                    };
                }
            }
        });
    </script>
@endsection
