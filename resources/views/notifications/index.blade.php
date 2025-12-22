@extends('layouts.app')

@section('title', 'Notifications - Qnect')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @php
            $actionSlot = '';
            if ($unreadCount > 0 && !$notifications->isEmpty()) {
                $actionSlot = '<form action="' . route('notifications.readAll') . '" method="POST">' .
                    csrf_field() .
                    '<button type="submit" class="px-6 py-2.5 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition-all shadow-sm hover:shadow-md whitespace-nowrap cursor-pointer">Mark all as read</button></form>';
            }
        @endphp
        @include('partials.page-header', [
            'title' => 'Notifications',
            'subtitle' => 'Stay updated on your activity',
            'actionSlot' => $actionSlot,
        ])

        @if ($notifications->isEmpty())
            @include('partials.no-content', [
                'icon' => 'notification',
                'title' => "You don't have any notifications yet",
                'description' => "When someone interacts with your content, you'll see it here"
            ])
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
                                            @switch($notification->data['badge_name'] ?? '')
                                                @case('Newcomer')
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                                                    </svg>
                                                    @break
                                                @case('Helper')
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path fill-rule="evenodd" d="M8.603 3.799A4.49 4.49 0 0112 2.25c1.357 0 2.573.6 3.397 1.549a4.49 4.49 0 013.498 1.307 4.491 4.491 0 011.307 3.497A4.49 4.49 0 0121.75 12a4.49 4.49 0 01-1.549 3.397 4.491 4.491 0 01-1.307 3.497 4.491 4.491 0 01-3.497 1.307A4.49 4.49 0 0112 21.75a4.49 4.49 0 01-3.397-1.549 4.49 4.49 0 01-3.498-1.306 4.491 4.491 0 01-1.307-3.498A4.49 4.49 0 012.25 12c0-1.357.6-2.573 1.549-3.397a4.49 4.49 0 011.307-3.497 4.49 4.49 0 013.497-1.307zm7.007 6.387a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                                                    </svg>
                                                    @break
                                                @case('Curious')
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm11.378-3.917c-.89-.777-2.366-.777-3.255 0a.75.75 0 01-.988-1.129c1.454-1.272 3.776-1.272 5.23 0 1.513 1.324 1.513 3.518 0 4.842a3.75 3.75 0 01-.837.552c-.676.328-1.028.774-1.028 1.152v.75a.75.75 0 01-1.5 0v-.75c0-1.279 1.06-2.107 1.875-2.502.182-.088.351-.199.503-.331.83-.727.83-1.857 0-2.584zM12 18a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                                                    </svg>
                                                    @break
                                                @case('Expert')
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path d="M11.7 2.805a.75.75 0 01.6 0A60.65 60.65 0 0122.83 8.72a.75.75 0 01-.231 1.337 49.949 49.949 0 00-9.902 3.912l-.003.002-.34.18a.75.75 0 01-.707 0A50.009 50.009 0 007.5 12.174v-.224c0-.131.067-.248.172-.311a54.614 54.614 0 014.653-2.52.75.75 0 00-.65-1.352 56.129 56.129 0 00-4.78 2.589 1.858 1.858 0 00-.859 1.228 49.803 49.803 0 00-4.634-1.527.75.75 0 01-.231-1.337A60.653 60.653 0 0111.7 2.805z" />
                                                        <path d="M13.06 15.473a48.45 48.45 0 017.666-3.282c.134 1.414.22 2.843.255 4.285a.75.75 0 01-.46.71 47.878 47.878 0 00-8.105 4.342.75.75 0 01-.832 0 47.877 47.877 0 00-8.104-4.342.75.75 0 01-.461-.71c.035-1.442.121-2.87.255-4.286A48.4 48.4 0 016 13.18v1.27a1.5 1.5 0 00-.14 2.508c-.09.38-.222.753-.397 1.11.452.213.901.434 1.346.661a6.729 6.729 0 00.551-1.608 1.5 1.5 0 00.14-2.67v-.645a48.549 48.549 0 013.44 1.668 2.25 2.25 0 002.12 0z" />
                                                        <path d="M4.462 19.462c.42-.419.753-.89 1-1.394.453.213.902.434 1.347.661a6.743 6.743 0 01-1.286 1.794.75.75 0 11-1.06-1.06z" />
                                                    </svg>
                                                    @break
                                                @case('Voter')
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" clip-rule="evenodd" />
                                                    </svg>
                                                    @break
                                                @case('Popular')
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />
                                                    </svg>
                                                    @break
                                                @default
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                                        <path fill-rule="evenodd" d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 0 0-.584.859 6.753 6.753 0 0 0 6.138 5.6 6.73 6.73 0 0 0 2.743 1.346A6.707 6.707 0 0 1 9.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 0 0-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 0 1-1.112-3.173 6.73 6.73 0 0 0 2.743-1.347 6.753 6.753 0 0 0 6.139-5.6.75.75 0 0 0-.585-.858 47.077 47.077 0 0 0-3.07-.543V2.62a.75.75 0 0 0-.658-.744 49.22 49.22 0 0 0-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 0 0-.657.744Zm0 2.629c0 1.196.312 2.32.857 3.294A5.266 5.266 0 0 1 3.16 5.337a45.6 45.6 0 0 1 2.006-.343v.256Zm13.5 0v-.256c.674.1 1.343.214 2.006.343a5.265 5.265 0 0 1-2.863 3.207 6.72 6.72 0 0 0 .857-3.294Z" clip-rule="evenodd" />
                                                    </svg>
                                            @endswitch
                                        </div>
                                    </div>
                                    
                                    <!-- Notification Content -->
                                    <div class="flex-1">
                                        <p class="text-gray-900">
                                            <span class="font-semibold text-amber-600">{{ $notification->data['badge_name'] ?? 'Badge' }}</span> badge earned!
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
                                            class="text-blue-600 hover:text-blue-800 text-sm font-medium cursor-pointer"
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
                                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium cursor-pointer"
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