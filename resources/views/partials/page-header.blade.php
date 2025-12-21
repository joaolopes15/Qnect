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
    <div>
        <h1 class="text-3xl font-bold text-gray-900">{{ $title }}</h1>
        @if(!empty($subtitle))
            <p class="text-gray-600 mt-1">{{ $subtitle }}</p>
        @endif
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
