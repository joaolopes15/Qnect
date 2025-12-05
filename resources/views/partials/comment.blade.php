{{-- resources/views/partials/comment.blade.php --}}
@php
    $voteCount = $comment->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
    $userVote = auth()->check() ? $comment->votes->firstWhere('id_voter', auth()->id())?->value : null;
@endphp

<div id="comment-{{ $comment->id }}" class="mt-4">
    <div class="bg-white p-4 rounded border border-gray-300 shadow-sm">
        <div class="mb-2">
            <span class="text-xs text-gray-600">{{ $comment->content->author->username ?? 'Unknown' }}</span>
        </div>
        
        <p class="text-gray-900 text-sm leading-relaxed mb-3">{!! nl2br(e($comment->content->content_body)) !!}</p>
        
        {{-- Action buttons at bottom --}}
        <div class="flex items-center gap-4 text-xs text-gray-600 pt-2 border-t border-gray-100">
            @auth
                <button 
                    class="vote-btn comment-upvote-btn {{ $userVote === '+1' ? 'text-green-600 font-semibold' : 'hover:text-green-600' }} transition"
                    data-comment-id="{{ $comment->id }}"
                    data-vote-value="+1"
                >
                    Upvote
                </button>
                
                <button 
                    class="vote-btn comment-downvote-btn {{ $userVote === '-1' ? 'text-red-600 font-semibold' : 'hover:text-red-600' }} transition"
                    data-comment-id="{{ $comment->id }}"
                    data-vote-value="-1"
                >
                    Downvote
                </button>
            @else
                <span class="text-gray-400">Upvote</span>
                <span class="text-gray-400">Downvote</span>
            @endauth
            
            <button onclick="toggleReplyForm('reply-form-{{ $comment->id }}')" class="hover:text-blue-600 transition">
                Reply
            </button>
            
            <span class="ml-auto">
                <span id="vote-count-comment-{{ $comment->id }}" class="font-semibold">{{ $voteCount }}</span> votes
            </span>
        </div>
    </div>

    {{-- Reply Form --}}
    @auth
        <div id="reply-form-{{ $comment->id }}" class="hidden mt-2 ml-4 border p-3 rounded bg-gray-50">
            <form action="{{ route('comments.comments.store', $comment->id) }}" method="POST">
                @csrf
                <textarea name="content_body" rows="2" class="w-full border rounded p-2 text-sm" placeholder="Write a reply..."></textarea>
                <div class="flex justify-end mt-2 gap-2">
                    <button type="button" onclick="toggleReplyForm('reply-form-{{ $comment->id }}')" class="text-xs text-gray-500">Cancel</button>
                    <button type="submit" class="bg-blue-600 text-white text-xs px-3 py-1 rounded hover:bg-blue-700">Reply</button>
                </div>
            </form>
        </div>
    @endauth

    {{-- Nested Replies --}}
    @if($comment->replies && $comment->replies->count() > 0)
        <div class="ml-8 mt-2 space-y-2 pl-4 border-l-2 border-gray-200">
            @foreach($comment->replies as $reply)
                @include('partials.comment', ['comment' => $reply])
            @endforeach
        </div>
    @endif
</div>