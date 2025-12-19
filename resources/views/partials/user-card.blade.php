@props(['user'])

<article class="p-4 block group relative bg-white rounded-lg border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <a href="{{ route('users.show', $user->username) }}" class="flex items-center gap-4">
        <img src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}" 
             class="w-12 h-12 rounded-full object-cover bg-gray-200 flex-shrink-0">
        <div class="flex-1 min-w-0">
            <h3 class="text-lg font-semibold text-gray-900 truncate">{{ $user->username }}</h3>
            <p class="text-sm text-gray-500">Member since {{ $user->registration_date->format('M Y') }}</p>
        </div>
        <svg class="w-5 h-5 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </a>
</article>
