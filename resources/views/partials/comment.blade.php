{{-- resources/views/partials/comment.blade.php --}}
<div id="comment-{{ $comment->id }}" class="mt-4">
    <div class="bg-white p-4 rounded border border-gray-300 shadow-sm">
        {{-- Author + Metadata Header --}}
        <div class="mb-2 flex items-center justify-between">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <img 
                    src="{{ $comment->content->author->getProfilePicture() }}" 
                    alt="{{ $comment->content->author->username ?? 'Unknown' }}" 
                    class="w-5 h-5 rounded-full object-cover"
                >
                <a href="{{ url('/users/' . ($comment->content->author->username ?? '')) }}" class="text-xs text-gray-600 hover:text-blue-600 transition truncate">
                    {{ $comment->content->author->username ?? 'Unknown' }}
                </a>
            </div>
            {{-- Metadata Right --}}
            <div class="text-xs text-gray-500 text-right flex whitespace-nowrap overflow-hidden text-ellipsis flex-shrink-0">
                <span>Commented {{ \Carbon\Carbon::parse($comment->content->creation_date)->diffForHumans() }}</span>
                @if($comment->content->last_edited_date && (string)$comment->content->last_edited_date !== (string)$comment->content->creation_date)
                    <span class="ml-2">/&nbsp;&nbsp;Edited {{ \Carbon\Carbon::parse($comment->content->last_edited_date)->diffForHumans() }} by <a href="{{ url('/users/' . ($comment->content->lastEditor->username ?? '')) }}" class="text-blue-500 hover:text-blue-700">{{ $comment->content->lastEditor->username ?? 'Unknown' }}</a></span>
                @endif
            </div>
        </div>
        {{-- Displayed comment text --}}
        <p id="display-comment-{{ $comment->id }}"
           class="text-gray-900 text-sm leading-relaxed mb-3">
            {!! nl2br(e($comment->content->content_body)) !!}
        </p>

        {{-- Edit form --}}
        <div id="edit-comment-container-{{ $comment->id }}" class="hidden mb-3">
            <form id="edit-comment-form-{{ $comment->id }}"
                  action="{{ route('comments.update', $comment->id) }}"
                  method="POST">
                @csrf
                @method('PATCH')

                <textarea name="content_body"
                          rows="3"
                          class="w-full border rounded p-2 text-sm">{{ $comment->content->content_body }}</textarea>
            </form>
        </div>

        {{-- Action row --}}
        <div class="flex items-center gap-4 text-xs text-gray-600 pt-2 border-t border-gray-100">

            {{-- Reply --}}
            @can('reply', $comment)
            <button onclick="toggleReplyForm('reply-form-{{ $comment->id }}')"
                    class="hover:text-blue-600 transition">
                Reply
            </button>
            @endcan

            {{-- Edit --}}
            @can('update', $comment)
                <button id="edit-comment-btn-{{ $comment->id }}"
                        onclick="showCommentEditForm({{ $comment->id }})"
                        class="hover:text-yellow-500 transition">
                    Edit
                </button>

                {{-- Save --}}
                <button id="save-comment-btn-{{ $comment->id }}"
                        onclick="submitCommentEdit({{ $comment->id }})"
                        class="hidden hover:text-blue-600 transition">
                    Save
                </button>

                {{-- Cancel --}}
                <button id="cancel-comment-btn-{{ $comment->id }}"
                        onclick="cancelCommentEdit({{ $comment->id }})"
                        class="hidden hover:text-yellow-500 transition">
                    Cancel
                </button>
            @endcan

            {{-- Delete --}}
            @can('delete', $comment)
                <form action="{{ route('comments.destroy', $comment->id) }}"
                      method="POST"
                      class="inline-block"
                      data-type="comment-delete">
                    @csrf
                    @method('DELETE')
                    <button id="delete-comment-btn-{{ $comment->id }}" class="text-red-600 hover:text-red-800 transition">
                        Delete
                    </button>
                </form>
            @endcan

        </div>
    </div>

    {{-- Reply Form --}}
    @auth
        <div id="reply-form-{{ $comment->id }}" class="hidden mt-4 ml-4">
            <div class="bg-white p-4 rounded border border-gray-300 shadow-sm">
                {{-- Author info (current user) --}}
                <div class="mb-2">
                    <span class="text-xs text-gray-600">
                        {{ auth()->user()->username ?? 'You' }}
                    </span>
                </div>

                {{-- Reply textarea --}}
                <form action="{{ route('comments.comments.store', $comment->id) }}"
                    method="POST"
                    class="reply-form">
                    @csrf
                    <textarea name="content_body"
                            rows="3"
                            class="w-full border rounded p-2 text-sm"
                            placeholder="Write a reply..."></textarea>

                    {{-- Unified action row --}}
                    <div class="flex items-center gap-4 text-xs text-gray-600 pt-2 border-t border-gray-100 mt-2">
                        {{-- Post --}}
                        <button type="submit"
                                class="px-3 py-1 rounded hover:text-blue-600 transition">
                            Post
                        </button>

                        {{-- Cancel --}}
                        <button type="button"
                                onclick="toggleReplyForm('reply-form-{{ $comment->id }}')"
                                class="hover:text-yellow-500 transition">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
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