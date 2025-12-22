@extends('layouts.app')

@section('title', 'Appeals Management')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
    @include('partials.page-header', [
        'title' => 'Appeals Management',
        'subtitle' => 'Review and manage user unban appeals',
    ])

    <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th scope="col" class="px-6 py-3">User</th>
                        <th scope="col" class="px-6 py-3">Date</th>
                        <th scope="col" class="px-6 py-3">Reason</th>
                        <th scope="col" class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($appeals as $appeal)
                        <tr id="appeal-row-{{ $appeal->id }}" class="bg-white hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 font-medium text-gray-900">
                                <a href="{{ route('users.show', $appeal->user) }}" class="hover:underline text-brand-600">
                                    {{ $appeal->user->username }}
                                </a>
                            </td>
                            <td class="px-6 py-4">
                                {{ $appeal->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 max-w-xs truncate" title="{{ $appeal->reason }}">
                                {{ \Illuminate\Support\Str::limit($appeal->reason, 50) }}
                            </td>
                            <td class="px-6 py-4 text-right flex justify-end gap-2">
                                <button onclick="openReviewModal('{{ $appeal->id }}', '{{ e($appeal->user->username) }}', '{{ e($appeal->reason) }}')"
                                    class="text-blue-600 hover:text-blue-900 font-medium cursor-pointer">
                                    Review
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="no-appeals-row">
                            <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                No pending appeals found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function openReviewModal(appealId, username, reason) {
        const content = `
            <div class="space-y-4">
                <div>
                    <h3 class="text-sm font-medium text-gray-700 mb-1">User</h3>
                    <p class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 text-gray-900">${username}</p>
                </div>
                <div>
                    <h3 class="text-sm font-medium text-gray-700 mb-1">Reason for Appeal</h3>
                    <div class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 text-gray-900 whitespace-pre-wrap max-h-60 overflow-y-auto">${reason}</div>
                </div>
            </div>
        `;

        const handleAppeal = (action, modal) => {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('action', action);

            fetch(`/admin/appeals/${appealId}/handle`, {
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
                    window.showToast(data.message || 'Appeal processed successfully.', 'success');
                    modal.close();
                    
                    const row = document.getElementById(`appeal-row-${appealId}`);
                    if (row) {
                        row.remove();
                        
                        const tbody = document.querySelector('tbody');
                        if (tbody && tbody.children.length === 0) {
                            tbody.innerHTML = `
                                <tr id="no-appeals-row">
                                    <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                        No pending appeals found.
                                    </td>
                                </tr>
                            `;
                        }
                    }
                } else {
                    window.showToast(data.message || 'Failed to process appeal.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                window.showToast('An error occurred while processing the appeal.', 'error');
            });
        };

        window.showModal({
            title: `Review Appeal`,
            content: content,
            buttons: [
                {
                    text: 'Cancel',
                    class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                    onClick: (modal) => modal.close()
                },
                {
                    text: 'Reject',
                    class: 'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer',
                    onClick: (modal) => handleAppeal('reject', modal)
                },
                {
                    text: 'Accept',
                    class: 'px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white transition-colors cursor-pointer',
                    onClick: (modal) => handleAppeal('accept', modal)
                }
            ]
        });
    }
</script>
@endsection
