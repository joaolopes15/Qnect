@if($tags->isEmpty())
    <div class="text-center py-12">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
        </svg>
        <p class="text-gray-600 text-lg">No tags found</p>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($tags as $tag)
            <article class="flex flex-col h-full bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow duration-200 p-5">
                <header class="mb-4">
                    <h2 class="text-xl font-bold flex items-center">
                        <a href="{{ route('search.results', ['q' => '[' . $tag->name . ']']) }}" 
                           class="group flex items-center text-gray-900 hover:text-brand-600 transition-colors">
                            <span class="text-brand-500 mr-1 opacity-70 group-hover:opacity-100 transition-opacity">#</span>
                            {{ $tag->name }}
                        </a>
                    </h2>
                </header>
                
                <div class="mt-auto pt-4 border-t border-gray-100 flex items-center justify-between">
                    <div class="flex items-center gap-4 text-sm text-gray-500">
                        <div class="flex items-center gap-1.5" title="{{ $tag->content_count }} questions">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="font-medium">{{ $tag->content_count }}</span>
                        </div>
                        <div class="flex items-center gap-1.5" title="{{ $tag->followers_count }} followers">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span class="font-medium">{{ $tag->followers_count }}</span>
                        </div>
                    </div>

                    @auth
                        <button 
                            type="button"
                            class="follow-tag-btn flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold uppercase tracking-wide transition-all cursor-pointer border {{ $tag->is_following ? 'bg-brand-50 border-brand-200 text-brand-700 hover:bg-brand-100' : 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100 hover:border-gray-300' }}"
                            data-tag-id="{{ $tag->id }}"
                            data-following="{{ $tag->is_following ? 'true' : 'false' }}"
                        >
                            <span class="following-text" style="{{ $tag->is_following ? '' : 'display: none;' }}">
                                Following
                            </span>
                            <span class="follow-text" style="{{ $tag->is_following ? 'display: none;' : '' }}">
                                Follow
                            </span>
                        </button>
                    @endauth
                </div>
            </article>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div id="tags-pagination" class="mt-8">
        {{ $tags->links() }}
    </div>
@endif
