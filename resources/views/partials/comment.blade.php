{{-- resources/views/partials/comment.blade.php --}}
<div id="comment-{{ $comment->id }}">
    <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow transition-shadow overflow-hidden">
        <div class="bg-white p-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0 flex-1">
                    <img src="{{ $comment->content->author->getProfilePicture() }}"
                        alt="{{ $comment->content->author->username ?? 'Unknown' }}"
                        class="w-7 h-7 rounded-full object-cover ring-2 ring-white shadow-sm">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ url('/users/' . ($comment->content->author->username ?? '')) }}"
                                class="text-sm font-medium text-gray-900 hover:text-brand-600 transition truncate">
                                {{ $comment->content->author->username ?? 'Unknown' }}
                            </a>
                            <span class="text-xs text-gray-500">commented
                                {{ \Carbon\Carbon::parse($comment->content->creation_date)->diffForHumans() }}</span>
                        </div>
                        @if (
                            $comment->content->last_edited_date &&
                                (string) $comment->content->last_edited_date !== (string) $comment->content->creation_date)
                            <span class="text-xs text-gray-400 flex items-center gap-1 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="w-3 h-3">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                </svg>
                                edited {{ \Carbon\Carbon::parse($comment->content->last_edited_date)->diffForHumans() }}
                                @if ($comment->content->lastEditor)
                                    by <a href="{{ url('/users/' . ($comment->content->lastEditor->username ?? '')) }}"
                                        class="text-brand-600 hover:text-brand-700 font-medium">{{ $comment->content->lastEditor->username }}</a>
                                @endif
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="px-4">
            <p id="display-comment-{{ $comment->id }}" class="text-gray-800 text-sm leading-relaxed">
                {!! nl2br(e($comment->content->content_body)) !!}
            </p>

            <div id="edit-comment-container-{{ $comment->id }}" class="hidden mt-3">
                <form id="edit-comment-form-{{ $comment->id }}" action="{{ route('comments.update', $comment->id) }}"
                    method="POST">
                    @csrf
                    @method('PATCH')
                    <label class="block text-sm font-medium text-gray-700 mb-2">Edit your comment</label>
                    <textarea name="content_body" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500 text-sm">{{ $comment->content->content_body }}</textarea>
                </form>
            </div>
        </div>

        <div class="p-4 bg-white">
            <div class="flex items-center gap-2 text-xs flex-wrap">
                @can('reply', $comment)
                    <button onclick="toggleReplyForm('reply-form-{{ $comment->id }}')"
                        class="px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                        </svg>
                        Reply
                    </button>
                @endcan

                @can('update', $comment)
                    <button id="edit-comment-btn-{{ $comment->id }}" onclick="showCommentEditForm({{ $comment->id }})"
                        class="px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                        </svg>
                        Edit
                    </button>
                    <button id="save-comment-btn-{{ $comment->id }}" onclick="submitCommentEdit({{ $comment->id }})"
                        class="hidden px-2 py-1 rounded-md items-center gap-1 bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700 font-medium transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                        Save
                    </button>
                    <button id="cancel-comment-btn-{{ $comment->id }}" onclick="cancelCommentEdit({{ $comment->id }})"
                        class="hidden px-2 py-1 rounded-md items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                        Cancel
                    </button>
                @endcan

                @can('delete', $comment)
                    <button id="delete-comment-btn-{{ $comment->id }}"
                        class="px-2 py-1 rounded-md flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 transition-colors cursor-pointer delete-comment-btn"
                        data-comment-id="{{ $comment->id }}"
                        data-delete-url="{{ route('comments.destroy', $comment->id) }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                            <polyline points="3 6 5 6 21 6" />
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                        </svg>
                        Delete
                    </button>
                @endcan
            </div>
        </div>
    </div>

    @auth
        <div id="reply-form-{{ $comment->id }}" class="hidden mt-4">
            <div class="bg-linear-to-r from-green-50 to-teal-50 p-4 rounded-lg border border-green-200">
                <div class="flex items-center gap-2 mb-3">
                    <img src="{{ auth()->user()->getProfilePicture() }}" alt="{{ auth()->user()->username }}"
                        class="w-7 h-7 rounded-full object-cover ring-2 ring-white shadow-sm">
                    <span class="text-sm font-medium text-green-900">{{ auth()->user()->username ?? 'You' }}</span>
                </div>

                <form action="{{ route('comments.comments.store', $comment->id) }}" method="POST" class="reply-form">
                    @csrf
                    <textarea name="content_body" rows="3"
                        class="w-full px-3 py-2 border border-green-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500 text-sm bg-white"
                        placeholder="Write your reply..."></textarea>
                    <div class="flex justify-end gap-2 mt-3">
                        <button type="button" onclick="toggleReplyForm('reply-form-{{ $comment->id }}')"
                            class="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Cancel</button>
                        <button type="submit"
                            class="px-4 py-2 text-sm bg-brand-600 text-white rounded-lg hover:bg-brand-700 shadow-sm transition-colors">Post
                            Reply</button>
                    </div>
                </form>
            </div>
        </div>
    @endauth

    @if ($comment->replies && $comment->replies->count() > 0)
        <div class="ml-8 mt-3 space-y-3 pl-4 border-l-2 border-gray-100">
            @foreach ($comment->replies as $reply)
                @include('partials.comment', ['comment' => $reply])
            @endforeach
        </div>
    @endif
</div>
