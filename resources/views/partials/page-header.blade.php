{{--
    Page Header Partial
    
    Usage:
    @include('partials.page-header', [
        'title' => 'Page Title',
        'subtitle' => 'Optional subtitle text',  // optional
    ])
    
    With standardized action button:
    @include('partials.page-header', [
        'title' => 'Page Title',
        'actionText' => 'Create Item',      // Button text
        'actionId' => 'create-item-btn',    // Button ID for JS
    ])
    
    Or with custom action slot (for complex actions like forms):
    @include('partials.page-header', [
        'title' => 'Page Title',
        'actionSlot' => '<form>...</form>',  // Raw HTML
    ])
--}}

<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-4">
        <button id="sidebarOpen" class="md:hidden p-2 -ml-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
        </button>
        <div>
            <h1 class="text-xl md:text-3xl font-bold text-gray-900">{{ $title }}</h1>
        @if(!empty($subtitle))
            <p class="hidden md:block text-gray-600 mt-1">{{ $subtitle }}</p>
        @endif
    </div>
    </div>
    @if(!empty($actionText) && !empty($actionId))
        <button type="button" id="{{ $actionId }}"
            class="px-6 py-2.5 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition-all shadow-sm hover:shadow-md whitespace-nowrap cursor-pointer">
            {{ $actionText }}
        </button>
    @elseif(!empty($actionSlot))
        <div>
            {!! $actionSlot !!}
        </div>
    @endif
</div>
