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
