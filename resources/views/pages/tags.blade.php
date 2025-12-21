@extends('layouts.app')

@section('title', 'Tags - ' . config('app.name'))

@section('content')
    <div class="py-6 px-4 max-w-7xl mx-auto">
        {{-- Header --}}
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-1">Tags</h1>
                    <p class="text-gray-600">Follow tags to see questions about topics you're interested in</p>
                </div>
            </div>

            {{-- Search --}}
            <div class="mt-6">
                <form method="GET" action="{{ route('tags.index') }}" class="relative max-w-md">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ $search ?? '' }}"
                        placeholder="Search tags..."
                        class="w-full px-4 py-2.5 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                    >
                    <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-brand-600 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>

        {{-- Tags Grid --}}
        @if($tags->isEmpty())
            <div class="text-center py-12">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <p class="text-gray-600 text-lg">No tags found</p>
                @if($search)
                    <a href="{{ route('tags.index') }}" class="inline-block mt-4 text-brand-600 hover:text-brand-700 font-medium">
                        Clear search
                    </a>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($tags as $tag)
                    <div class="bg-white border border-gray-200 rounded-lg p-5 hover:shadow-md transition-shadow">
                        <div class="flex items-start justify-between mb-3">
                            <a href="{{ route('questions.popular', ['search' => '[' . $tag->name . ']']) }}" 
                               class="inline-block px-3 py-1.5 bg-brand-100 text-brand-700 rounded-md font-medium hover:bg-brand-200 transition-colors">
                                {{ $tag->name }}
                            </a>
                            @auth
                                <button 
                                    type="button"
                                    class="follow-tag-btn ml-2 px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer {{ $tag->is_following ? 'bg-brand-600 text-white hover:bg-brand-700' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}"
                                    data-tag-id="{{ $tag->id }}"
                                    data-following="{{ $tag->is_following ? 'true' : 'false' }}"
                                >
                                    <span class="following-text" style="{{ $tag->is_following ? '' : 'display: none;' }}">Following</span>
                                    <span class="follow-text" style="{{ $tag->is_following ? 'display: none;' : '' }}">Follow</span>
                                </button>
                            @endauth
                        </div>
                        <div class="flex items-center gap-4 text-sm text-gray-600">
                            <div class="flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z" />
                                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ $tag->content_count }} {{ Str::plural('question', $tag->content_count) }}</span>
                            </div>
                            <div class="flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
                                </svg>
                                <span>{{ $tag->followers_count }} {{ Str::plural('follower', $tag->followers_count) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="mt-8">
                {{ $tags->links() }}
            </div>
        @endif
    </div>

    @auth
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const followButtons = document.querySelectorAll('.follow-tag-btn');
            
            followButtons.forEach(button => {
                button.addEventListener('click', async function() {
                    const tagId = this.dataset.tagId;
                    const isFollowing = this.dataset.following === 'true';
                    
                    try {
                        const response = await fetch(`/tags/${tagId}/follow`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            }
                        });
                        
                        const data = await response.json();
                        
                        if (data.success) {
                            // Toggle button state
                            const followingText = this.querySelector('.following-text');
                            const followText = this.querySelector('.follow-text');
                            
                            if (data.is_following) {
                                this.classList.remove('bg-gray-200', 'text-gray-700', 'hover:bg-gray-300');
                                this.classList.add('bg-brand-600', 'text-white', 'hover:bg-brand-700');
                                followingText.style.display = '';
                                followText.style.display = 'none';
                                this.dataset.following = 'true';
                            } else {
                                this.classList.remove('bg-brand-600', 'text-white', 'hover:bg-brand-700');
                                this.classList.add('bg-gray-200', 'text-gray-700', 'hover:bg-gray-300');
                                followingText.style.display = 'none';
                                followText.style.display = '';
                                this.dataset.following = 'false';
                            }
                            
                            // Show toast notification
                            if (window.showToast) {
                                window.showToast(data.message, 'success');
                            }
                        } else {
                            throw new Error(data.message || 'Failed to update follow status');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        if (window.showToast) {
                            window.showToast('Failed to update follow status. Please try again.', 'error');
                        }
                    }
                });
            });
        });
    </script>
    @endpush
    @endauth
@endsection
