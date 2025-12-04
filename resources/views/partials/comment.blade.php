@props(['comment'])

{{-- Container do Comentário --}}
<div id="comment-{{ $comment->id }}" class="flex gap-3 text-sm group mt-4 {{ $comment->content->is_deleted ? 'opacity-60' : '' }}">
    
    {{-- Linha Hierárquica --}}
    <div class="w-0.5 bg-gray-300 group-hover:bg-blue-400 transition flex-shrink-0"></div>
    
    <div class="flex-1">
        {{-- Bloco Visual --}}
        <div class="bg-white p-4 rounded border border-gray-300 shadow-sm relative">
            
            {{-- Corpo do Comentário --}}
            <div id="comment-body-{{ $comment->id }}" class="text-gray-900 leading-relaxed mb-3">
                @if($comment->content->is_deleted)
                    <span class="italic text-gray-500">[deleted]</span>
                @else
                    {!! nl2br(e($comment->content->content_body)) !!}
                @endif
            </div>

            {{-- Formulário de Edição (Escondido) --}}
            @can('update', $comment)
                <div id="edit-comment-form-{{ $comment->id }}" class="hidden mb-3">
                    <form action="{{ route('comments.update', $comment->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <textarea name="content_body" rows="2" class="w-full border rounded p-2 text-sm focus:ring-blue-200 focus:border-blue-400 mb-2">{{ $comment->content->content_body }}</textarea>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleEditComment({{ $comment->id }})" class="bg-gray-200 text-gray-700 px-3 py-1 rounded text-xs hover:bg-gray-300 transition">Cancel</button>
                            <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700 transition">Save</button>
                        </div>
                    </form>
                </div>
            @endcan
            
            {{-- Rodapé: Metadados à esquerda, Ações à direita --}}
            <div class="flex items-center justify-between border-t border-gray-100 pt-2">
                
                {{-- Esquerda: Author | Votes --}}
                <div class="flex items-center gap-1 text-xs text-gray-500">
                    <span>
                        Author: <span class="font-medium text-gray-700">{{ $comment->content->author->username ?? 'Unknown' }}</span>
                    </span>
                    
                    <span class="text-gray-300 mx-1">|</span>
                    
                    @php $score = $comment->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1); @endphp
                    <span>
                        Votes: <span class="{{ $score < 0 ? 'text-red-500' : 'text-gray-700' }} font-medium">{{ $score }}</span>
                    </span>
                </div>

                {{-- Direita: Botões --}}
                @if(!$comment->content->is_deleted)
                    <div class="flex gap-2 items-center">
                        @auth
                            {{-- Reply Button --}}
                            <button onclick="toggleReplyForm('reply-form-{{ $comment->id }}')" 
                                    class="bg-blue-600 text-white px-2 py-1 rounded text-xs hover:bg-blue-700 transition">
                                Reply
                            </button>

                            {{-- Edit Button --}}
                            @can('update', $comment)
                                <button onclick="toggleEditComment({{ $comment->id }})" 
                                        class="bg-gray-200 text-gray-700 px-2 py-1 rounded text-xs hover:bg-gray-300 transition">
                                    Edit
                                </button>
                            @endcan

                            {{-- Delete Button --}}
                            @can('delete', $comment)
                                <form action="{{ route('comments.destroy', $comment->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-red-500 text-white px-2 py-1 rounded text-xs hover:bg-red-600 transition">
                                        Delete
                                    </button>
                                </form>
                            @endcan
                        @endauth
                    </div>
                @endif
            </div>
        </div>

        {{-- Formulário de Resposta (Escondido) --}}
        @auth
            @if(!$comment->content->is_deleted)
                <div id="reply-form-{{ $comment->id }}" class="hidden mt-3 ml-2">
                    <form action="{{ route('comments.comments.store', $comment->id) }}" method="POST" class="bg-gray-50 p-3 rounded border border-gray-300">
                        @csrf
                        <textarea name="content_body" rows="2" class="w-full border rounded p-2 text-sm focus:ring-blue-200 focus:border-blue-400" placeholder="Write a reply..." required></textarea>
                        <div class="flex justify-end mt-2 gap-2">
                            <button type="button" onclick="toggleReplyForm('reply-form-{{ $comment->id }}')" class="bg-gray-200 text-gray-700 px-3 py-1 rounded text-xs hover:bg-gray-300 transition">Cancel</button>
                            <button type="submit" class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 transition">Post Reply</button>
                        </div>
                    </form>
                </div>
            @endif
        @endauth

        {{-- Recursividade: Filhos --}}
        @if($comment->replies && $comment->replies->count() > 0)
            <div class="ml-4 pl-2 border-l border-gray-200 mt-2">
                @foreach($comment->replies as $reply)
                    @include('partials.comment', ['comment' => $reply])
                @endforeach
            </div>
        @endif
    </div>
</div>