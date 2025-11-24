@extends('layouts.app')

@section('content')
    <div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-4">
        
        {{-- AJAX SUCCESS BOX (hidden) --}}
        <div id="js-success-message" class="hidden mb-6 rounded-md bg-green-50 p-4 border border-green-200">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p id="js-success-text" class="text-sm font-medium text-green-800"></p>
                </div>
            </div>
        </div>

        {{-- PROFILE FORM --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Editar Perfil</h2>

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
                    <a href="{{ route('profile.show') }}" class="text-gray-600 hover:text-gray-900 font-medium">Cancelar</a>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition">
                        Guardar Alterações
                    </button>
                </div>
            </form>
        </div>

        {{-- PASSWORD FORM --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Change password</h2>

            <form id="password-form" method="POST" action="{{ route('profile.update.password') }}">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                    <input type="password" name="current_password" id="current_password" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    @error('current_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                    <input type="password" name="new_password" id="new_password" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                    @error('new_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label for="new_password_confirmation" class="block text-sm font-medium text-gray-700">Confirm New Password</label>
                    <input type="password" name="new_password_confirmation" id="new_password_confirmation" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border p-2">
                </div>

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('profile.show') }}" class="text-gray-600 hover:text-gray-900 font-medium">Cancel</a>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition">
                        Change Password
                    </button>
                </div>
            </form>
        </div>
    </div>

{{-- AJAX SCRIPT --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
    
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
                window.scrollTo({ top: 0, behavior: 'smooth' });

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