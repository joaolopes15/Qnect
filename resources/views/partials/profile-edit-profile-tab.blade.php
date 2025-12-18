<div class="space-y-3 w-full">
    <div class="bg-white shadow-sm hover:shadow-md rounded-lg border border-gray-200 p-6 transition-shadow">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Profile Picture</h2>

        <form id="profile-picture-form" method="POST" action="{{ route('profile.update.picture') }}"
            enctype="multipart/form-data">
            @csrf
            @method('POST')

            <div class="mb-2">
                <label for="profile_picture" class="block text-sm font-semibold text-gray-700 mb-2">Upload new
                    picture</label>
                <input type="file" name="profile_picture" id="profile_picture"
                    accept="image/png,image/jpg,image/jpeg,image/gif"
                    class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-600 hover:file:bg-brand-100 file:transition-colors file:cursor-pointer">
                <p class="text-xs text-gray-500 mt-2">PNG, JPG, JPEG or GIF (MAX. 2MB)</p>
            </div>
        </form>
    </div>

    <div class="bg-white shadow-sm hover:shadow-md rounded-lg border border-gray-200 p-6 transition-shadow">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Profile Details</h2>

        <form id="profile-form" method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')

            <div class="mb-4">
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <input type="text" name="username" id="username" value="{{ old('username', $user->username) }}"
                    required
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400">
            </div>

            <div class="mb-2">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400">
            </div>
        </form>
    </div>
</div>
