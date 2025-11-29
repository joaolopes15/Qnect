{{-- resources/views/partials/comment.blade.php --}}

<div id="comment-{{ $comment->id }}" class="flex gap-3 text-sm group mt-4">
    {{-- Hierarchy --}}
    <div class="w-0.5 bg-gray-300 group-hover:bg-blue-400 transition flex-shrink-0"></div>
    
    <div class="flex-1">
        {{-- Body --}}
        <div class="bg-white p-4 rounded border border-gray-400 shadow-sm">
            <p class="text-gray-900 leading-relaxed">{!! nl2br(e($comment->content->content_body)) !!}</p>
            
            <div class="mt-3 flex items-center justify-between">
                {{-- Metadata --}}
                <div class="flex items-center gap-1 text-xs text-gray-500">
                    <span>
                        Author: <span class="text-gray-500">
                            {{ $comment->content->author->username ?? 'Unknown' }}
                        </span>
                    </span>

                    <span class="text-gray-300">|</span>

                    @php
                        $score = $comment->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
                    @endphp
                    <span>
                        Votes: <span class="{{ $score < 0 ? 'text-gray-500' : 'text-gray-500' }}">
                            {{ $score }}
                        </span>
                    </span>
                </div>

                {{-- Reply --}}
                @auth
                    <button onclick="toggleReplyForm('reply-form-{{ $comment->id }}')" 
                            class="bg-blue-600 text-white px-2 py-1 rounded text-xs hover:bg-blue-700 transition">
                        Reply
                    </button>
                @endauth
            </div>
        </div>

        {{-- Answer Form --}}
        @auth
            <div id="reply-form-{{ $comment->id }}" class="hidden mt-3 ml-1">
                <form action="{{ route('comments.comments.store', $comment->id) }}" method="POST" class="bg-gray-50 p-3 rounded border border-gray-300">
                    @csrf
                    <textarea name="content_body" rows="2" class="w-full border rounded p-2 text-sm focus:ring-blue-200 focus:border-blue-400" placeholder="Write a reply..."></textarea>
                    <div class="flex justify-end mt-2 gap-2">
                        <button type="button" onclick="toggleReplyForm('reply-form-{{ $comment->id }}')" class="text-xs text-gray-600 font-medium hover:text-gray-800">Cancel</button>
                        <button type="submit" class="bg-blue-600 text-white text-xs px-3 py-1 rounded hover:bg-blue-700">Reply</button>
                    </div>
                </form>
            </div>
        @endauth

        {{-- RECURSIVIDADE --}}
        @if($comment->replies && $comment->replies->count() > 0)
            <div class="ml-4 pl-2">
                @foreach($comment->replies as $reply)
                    @include('partials.comment', ['comment' => $reply])
                @endforeach
            </div>
        @endif
    </div>
</div>