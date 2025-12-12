{{-- resources/views/admin/partials/nav.blade.php --}}

<div class="mb-6 border-b border-gray-200">
    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
        
        {{-- Aba USERS --}}
        <a href="{{ route('admin.index') }}"
           class="{{ request()->routeIs('admin.index') || request()->routeIs('admin.users.*') 
                    ? 'border-blue-500 text-blue-600' 
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}
                  whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors duration-200">
            Users Management
        </a>

        {{-- Aba TAGS --}}
        <a href="{{ route('admin.tags.index') }}"
           class="{{ request()->routeIs('admin.tags.*') 
                    ? 'border-blue-500 text-blue-600' 
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}
                  whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors duration-200">
            Tags Management
        </a>

    </nav>
</div>