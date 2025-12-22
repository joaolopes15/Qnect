
@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">

        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Notifications</h1>
            @if ($unreadCount > 0)
                <form action="{{ route('notifications.readAll') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded transition text-sm">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-12 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class="w-16 h-16 mx-auto text-gray-400 mb-4">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                <p class="text-gray-600 text-lg">You don't have any notifications yet</p>
                <p class="text-gray-500 text-sm mt-2">When someone interacts with your content, you'll see it here</p>
            </div>
        @else
            <div class="bg-white rounded-lg border border-gray-200 divide-y divide-gray-200">
                @foreach ($notifications as $notification)
                    <div class="p-4 hover:bg-gray-50 transition {{ $notification->is_read ? 'opacity-75' : 'bg-blue-50' }} cursor-pointer"
                         onclick="window.location.href='{{ $notification->data['link_url'] ?? '#' }}'">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3 flex-1">
                                @if ($notification->type === 'answer' && isset($notification->data['message']))
                                    <!-- Profile Picture - Clickable -->
                                    <a href="{{ $notification->data['author_url'] ?? '#' }}" 
                                       class="flex-shrink-0 relative hover:ring-2 hover:ring-blue-400 rounded-full transition"
                                       onclick="event.stopPropagation();">
                                        <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center overflow-hidden">
                                            <img src="{{ $notification->data['author_picture'] ?? '' }}"
                                                alt="{{ $notification->data['author'] ?? '' }}"
                                                class="h-full w-full object-cover">
                                        </div>
                                    </a>
                                    
                                    <!-- Notification Content -->
                                    <div class="flex-1">
                                        <p class="text-gray-900">
                                            <a href="{{ $notification->data['author_url'] ?? '#' }}" 
                                               class="font-semibold hover:text-blue-600 hover:underline"
                                               onclick="event.stopPropagation();">
                                                {{ $notification->data['author'] ?? 'Someone' }}
                                            </a>
                                            @php
                                                // Extract the action text from the message (remove the username part)
                                                $message = $notification->data['message'] ?? 'answered your question';
                                                $author = $notification->data['author'] ?? 'Someone';
                                                $actionText = preg_replace('/^' . preg_quote($author, '/') . '\s*/', '', $message);
                                                $actionText = trim($actionText);
                                            @endphp
                                            {{ $actionText }}
                                            @if (isset($notification->data['question_title']))
                                                <span class="text-blue-600 font-medium">
                                                    "{{ Str::limit($notification->data['question_title'], 50) }}"
                                                </span>
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            {{ $notification->date->diffForHumans() }}
                                        </p>
                                    </div>
                                    
                                @elseif ($notification->type === 'vote' && isset($notification->data['message']))
                                    <!-- Profile Picture - Clickable -->
                                    <a href="{{ $notification->data['voter_url'] ?? '#' }}" 
                                       class="flex-shrink-0 relative hover:ring-2 hover:ring-blue-400 rounded-full transition"
                                       onclick="event.stopPropagation();">
                                        <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center overflow-hidden">
                                            <img src="{{ $notification->data['voter_picture'] ?? '' }}"
                                                alt="{{ $notification->data['voter'] ?? '' }}"
                                                class="h-full w-full object-cover">
                                        </div>
                                    </a>
                                    
                                    <!-- Notification Content -->
                                    <div class="flex-1">
                                        <p class="text-gray-900">
                                            <a href="{{ $notification->data['voter_url'] ?? '#' }}" 
                                               class="font-semibold hover:text-blue-600 hover:underline"
                                               onclick="event.stopPropagation();">
                                                {{ $notification->data['voter'] ?? 'Someone' }}
                                            </a>
                                            @if (isset($notification->data['vote_value']) && $notification->data['vote_value'] > 0)
                                                <span class="text-green-600">upvoted</span>
                                            @else
                                                <span class="text-red-600">downvoted</span>
                                            @endif
                                            your
                                            {{ isset($notification->data['answer_id']) ? 'answer' : 'question' }}
                                            @if (isset($notification->data['question_title']))
                                                on
                                                <span class="text-blue-600 font-medium">
                                                    "{{ Str::limit($notification->data['question_title'], 50) }}"
                                                </span>
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            {{ $notification->date->diffForHumans() }}
                                        </p>
                                    </div>
                                @elseif ($notification->type === 'badge' && isset($notification->data['message']))
                                    <!-- Badge Icon -->
                                    <div class="flex-shrink-0">
                                        <div class="h-10 w-10 rounded-full bg-gradient-to-br from-yellow-400 to-amber-500 flex items-center justify-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                <path fill-rule="evenodd" d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 0 0-.584.859 6.753 6.753 0 0 0 6.138 5.6 6.73 6.73 0 0 0 2.743 1.346A6.707 6.707 0 0 1 9.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 0 0-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 0 1-1.112-3.173 6.73 6.73 0 0 0 2.743-1.347 6.753 6.753 0 0 0 6.139-5.6.75.75 0 0 0-.585-.858 47.077 47.077 0 0 0-3.07-.543V2.62a.75.75 0 0 0-.658-.744 49.22 49.22 0 0 0-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 0 0-.657.744Zm0 2.629c0 1.196.312 2.32.857 3.294A5.266 5.266 0 0 1 3.16 5.337a45.6 45.6 0 0 1 2.006-.343v.256Zm13.5 0v-.256c.674.1 1.343.214 2.006.343a5.265 5.265 0 0 1-2.863 3.207 6.72 6.72 0 0 0 .857-3.294Z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                    </div>
                                    
                                    <!-- Notification Content -->
                                    <div class="flex-1">
                                        <p class="text-gray-900">
                                            🎉 <span class="font-semibold text-amber-600">{{ $notification->data['badge_name'] ?? 'Badge' }}</span> badge earned!
                                        </p>
                                        <p class="text-sm text-gray-600 mt-1">
                                            {{ $notification->data['badge_description'] ?? 'You earned a new badge!' }}
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            {{ $notification->date->diffForHumans() }}
                                        </p>
                                    </div>
                                @endif
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex items-start gap-2" onclick="event.stopPropagation();">
                                @if (!$notification->is_read)
                                    <form action="{{ route('notifications.read', $notification) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            class="text-blue-600 hover:text-blue-800 text-sm font-medium"
                                            title="Mark as read">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('notifications.destroy', $notification) }}" method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this notification?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium"
                                        title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
@endsection