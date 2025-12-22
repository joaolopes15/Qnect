@extends('layouts.app')

@section('title', $user->username . ' - Qnect')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => (Auth::id() === $user->id) ? 'Your Profile' : $user->username . "'s Profile",
        ])
        <div class="flex lg:flex-row flex-col gap-6">
        <div class="flex flex-col lg:max-w-xs w-full space-y-3">
            <div
                class="p-4 flex flex-col items-center text-center bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow space-y-3 z-10">
                <div
                    class="h-48 w-48 rounded-full bg-gray-200 flex items-center justify-center text-2xl font-bold text-gray-600 shadow-sm hover:shadow-md border border-gray-200 transition-shadow overflow-hidden">
                    <img src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}" class="h-full w-full object-cover">
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $user->username }}</h1>
                <div class="flex items-center gap-2 flex-wrap justify-center">
                    <p class="px-2 py-1 rounded-md text-sm bg-gray-100 text-gray-700 border border-gray-200">Member since:
                        {{ \Carbon\Carbon::parse($user->registration_date)->format('d/m/Y') }}</p>
                    @if ($user->isAdmin())
                        <span class="inline-flex items-center px-2 py-1 rounded text-sm font-medium bg-purple-100 text-purple-800">
                            Admin
                        </span>
                    @elseif ($user->isModerator())
                        <span class="inline-flex items-center px-2 py-1 rounded text-sm font-medium bg-blue-100 text-blue-800">
                            Moderator
                        </span>
                    @endif
                </div>
                @auth
                    @if (Auth::id() === $user->id)
                        <div class="px-3 py-2 w-full rounded-md bg-gray-100 text-gray-700 text-left border border-gray-200">
                            <p class="text-xs mb-1">Email</p>
                            <p class="font-semibold">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}"
                            class="bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2 px-3 rounded-md w-full transition-all cursor-pointer text-center block">
                            Edit Profile
                        </a>
                    @endif
                @endauth
            </div>
            @if (Auth::id() === $user->id && $user->isBanned())
                <div
                    class="p-4 bg-red-50 border border-red-200 rounded-lg flex flex-col shadow-sm">
                    <h2 class="text-lg font-semibold text-red-700 mb-1">Your account is currently banned</h2>
                    <p class="text-sm text-red-600 mb-3">You cannot interact with the platform anymore.</p>
                    @php
                        $pendingAppeal = $user->appeals()->where('status', 'pending')->first();
                    @endphp

                    @if ($pendingAppeal)
                        <div class="px-4 py-2 bg-yellow-100 text-yellow-800 rounded-lg text-center text-sm font-medium border border-yellow-200">
                            Appeal Pending
                        </div>
                    @else
                        <button onclick="openAppealModal()" class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors text-sm font-semibold cursor-pointer">
                            Appeal for Unban
                        </button>
                    @endif
                </div>
            @endif
            @php
                $reputation = $user->getReputation();
                $reputationBg = '';
                $reputationText = '';
                $iconBg = '';
                if ($reputation > 0) {
                    $reputationBg = 'bg-gradient-to-r from-green-50 to-emerald-50 border-green-200';
                    $reputationText = 'text-green-600';
                    $iconBg = 'bg-green-100 text-green-600';
                } elseif ($reputation < 0) {
                    $reputationBg = 'bg-gradient-to-r from-red-50 to-rose-50 border-red-200';
                    $reputationText = 'text-red-600';
                    $iconBg = 'bg-red-100 text-red-600';
                } else {
                    $reputationBg = 'bg-gradient-to-r from-gray-50 to-slate-50 border-gray-200';
                    $reputationText = 'text-gray-600';
                    $iconBg = 'bg-gray-100 text-gray-600';
                }
            @endphp
            <div class="p-4 rounded-lg border shadow-sm hover:shadow-md transition-shadow {{ $reputationBg }}">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg {{ $iconBg }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                            <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Reputation</p>
                        <p class="text-xl font-bold {{ $reputationText }}">
                            {{ $reputation >= 0 ? '+' : '' }}{{ number_format($reputation) }}
                        </p>
                    </div>
                </div>
            </div>

            @if(isset($badges) && $badges->isNotEmpty())
                <div class="p-4 bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Badges</h3>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($badges as $badge)
                            <div class="flex items-center gap-2 p-2 bg-gradient-to-r from-yellow-50 to-amber-50 border border-yellow-200 rounded-lg" title="{{ $badge->description }}">
                                <div class="w-8 h-8 flex items-center justify-center bg-yellow-100 rounded-full text-yellow-700">
                                    @switch($badge->name)
                                        @case('Newcomer')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                                            </svg>
                                            @break
                                        @case('Helper')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path fill-rule="evenodd" d="M8.603 3.799A4.49 4.49 0 0112 2.25c1.357 0 2.573.6 3.397 1.549a4.49 4.49 0 013.498 1.307 4.491 4.491 0 011.307 3.497A4.49 4.49 0 0121.75 12a4.49 4.49 0 01-1.549 3.397 4.491 4.491 0 01-1.307 3.497 4.491 4.491 0 01-3.497 1.307A4.49 4.49 0 0112 21.75a4.49 4.49 0 01-3.397-1.549 4.49 4.49 0 01-3.498-1.306 4.491 4.491 0 01-1.307-3.498A4.49 4.49 0 012.25 12c0-1.357.6-2.573 1.549-3.397a4.49 4.49 0 011.307-3.497 4.49 4.49 0 013.497-1.307zm7.007 6.387a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                                            </svg>
                                            @break
                                        @case('Curious')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm11.378-3.917c-.89-.777-2.366-.777-3.255 0a.75.75 0 01-.988-1.129c1.454-1.272 3.776-1.272 5.23 0 1.513 1.324 1.513 3.518 0 4.842a3.75 3.75 0 01-.837.552c-.676.328-1.028.774-1.028 1.152v.75a.75.75 0 01-1.5 0v-.75c0-1.279 1.06-2.107 1.875-2.502.182-.088.351-.199.503-.331.83-.727.83-1.857 0-2.584zM12 18a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                                            </svg>
                                            @break
                                        @case('Expert')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path d="M11.7 2.805a.75.75 0 01.6 0A60.65 60.65 0 0122.83 8.72a.75.75 0 01-.231 1.337 49.949 49.949 0 00-9.902 3.912l-.003.002-.34.18a.75.75 0 01-.707 0A50.009 50.009 0 007.5 12.174v-.224c0-.131.067-.248.172-.311a54.614 54.614 0 014.653-2.52.75.75 0 00-.65-1.352 56.129 56.129 0 00-4.78 2.589 1.858 1.858 0 00-.859 1.228 49.803 49.803 0 00-4.634-1.527.75.75 0 01-.231-1.337A60.653 60.653 0 0111.7 2.805z" />
                                                <path d="M13.06 15.473a48.45 48.45 0 017.666-3.282c.134 1.414.22 2.843.255 4.285a.75.75 0 01-.46.71 47.878 47.878 0 00-8.105 4.342.75.75 0 01-.832 0 47.877 47.877 0 00-8.104-4.342.75.75 0 01-.461-.71c.035-1.442.121-2.87.255-4.286A48.4 48.4 0 016 13.18v1.27a1.5 1.5 0 00-.14 2.508c-.09.38-.222.753-.397 1.11.452.213.901.434 1.346.661a6.729 6.729 0 00.551-1.608 1.5 1.5 0 00.14-2.67v-.645a48.549 48.549 0 013.44 1.668 2.25 2.25 0 002.12 0z" />
                                                <path d="M4.462 19.462c.42-.419.753-.89 1-1.394.453.213.902.434 1.347.661a6.743 6.743 0 01-1.286 1.794.75.75 0 11-1.06-1.06z" />
                                            </svg>
                                            @break
                                        @case('Voter')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" clip-rule="evenodd" />
                                            </svg>
                                            @break
                                        @case('Popular')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.177A7.547 7.547 0 016.648 6.61a.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.545 3.75 3.75 0 013.255 3.717z" clip-rule="evenodd" />
                                            </svg>
                                            @break
                                        @default
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                                                <path fill-rule="evenodd" d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 0 0-.584.859 6.753 6.753 0 0 0 6.138 5.6 6.73 6.73 0 0 0 2.743 1.346A6.707 6.707 0 0 1 9.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 0 0-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 0 1-1.112-3.173 6.73 6.73 0 0 0 2.743-1.347 6.753 6.753 0 0 0 6.139-5.6.75.75 0 0 0-.585-.858 47.077 47.077 0 0 0-3.07-.543V2.62a.75.75 0 0 0-.658-.744 49.22 49.22 0 0 0-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 0 0-.657.744Zm0 2.629c0 1.196.312 2.32.857 3.294A5.266 5.266 0 0 1 3.16 5.337a45.6 45.6 0 0 1 2.006-.343v.256Zm13.5 0v-.256c.674.1 1.343.214 2.006.343a5.265 5.265 0 0 1-2.863 3.207 6.72 6.72 0 0 0 .857-3.294Z" clip-rule="evenodd" />
                                            </svg>
                                    @endswitch
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 truncate">{{ $badge->name }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        @php
            $questionsContent = '';
            if ($questions->isEmpty()) {
                $questionsContent = view('partials.no-content', [
                    'icon' => 'question',
                    'title' => (Auth::check() && $user->id === Auth::id()) ? 'You have not asked any questions yet.' : 'This user has not asked any questions yet.',
                    'class' => 'w-full'
                ])->render();
            } else {
                $questionsContent = '<div class="space-y-3 w-full">';
                foreach ($questions as $question) {
                    $questionsContent .= view('partials.question-card', [
                        'question' => $question,
                        'showAuthor' => false,
                    ])->render();
                }
                $questionsContent .= '</div>';
            }

            $answersContent = '';
            if ($answers->isEmpty()) {
                $answersContent = view('partials.no-content', [
                     'icon' => 'answer',
                     'title' => (Auth::check() && $user->id === Auth::id()) ? 'You have not answered any questions yet.' : 'This user has not answered any questions yet.',
                     'class' => 'w-full'
                ])->render();
            } else {
                $answersContent = '<div class="space-y-3 w-full">';
                foreach ($answers as $answer) {
                    $answersContent .= view('partials.answer-card', [
                        'answer' => $answer,
                        'showAuthor' => false,
                    ])->render();
                }
                $answersContent .= '</div>';
            }

            $tabs = [
                [
                    'id' => 'questions',
                    'label' => 'Questions',
                    'content' => $questionsContent,
                ],
                [
                    'id' => 'answers',
                    'label' => 'Answers',
                    'content' => $answersContent,
                ],
            ];
        @endphp
        @include('partials.tab-list', ['tabs' => $tabs])
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const successMessage = sessionStorage.getItem('profileUpdateSuccess');
            if (successMessage) {
                window.showToast(successMessage, 'success', 3000);
                sessionStorage.removeItem('profileUpdateSuccess');
            }
        });

        function openAppealModal() {
            const content = `
                <form id="appeal-form" action="{{ route('appeals.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">Reason for Appeal</label>
                        <textarea id="reason" name="reason" rows="4" class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400" placeholder="Explain why your ban should be lifted..." required></textarea>
                    </div>
                </form>
            `;

            window.showModal({
                title: 'Appeal Unban',
                content: content,
                buttons: [
                    {
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Submit Appeal',
                        class: 'px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white transition-colors cursor-pointer',
                        onClick: (modal) => {
                            const form = document.getElementById('appeal-form');
                            const formData = new FormData(form);

                            fetch(form.action, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },
                                body: formData
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    window.showToast(data.message || 'Appeal submitted successfully.', 'success');
                                    modal.close();
                                    
                                    // Update UI
                                    const banCard = document.querySelector('.bg-red-50.border-red-200');
                                    if (banCard) {
                                        const button = banCard.querySelector('button');
                                        if (button) {
                                            const badge = document.createElement('div');
                                            badge.className = 'px-4 py-2 bg-yellow-100 text-yellow-800 rounded text-center text-sm font-medium border border-yellow-200';
                                            badge.textContent = 'Appeal Pending';
                                            button.replaceWith(badge);
                                        }
                                    }
                                } else {
                                    window.showToast(data.message || 'Failed to submit appeal.', 'error');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                window.showToast('An error occurred while submitting the appeal.', 'error');
                            });
                        }
                    }
                ]
            });
        }
    </script>
@endsection
