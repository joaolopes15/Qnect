<div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col"
                        class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        ID
                    </th>
                    <th scope="col"
                        class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        User
                    </th>
                    <th scope="col"
                        class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Email
                    </th>
                    <th scope="col"
                        class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Registered
                    </th>
                    <th scope="col"
                        class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Actions
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($users as $user)
                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-sm font-medium text-gray-900">{{ $user->id }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <img src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}"
                                    class="w-8 h-8 rounded-full object-cover mr-3">
                                <div class="flex flex-col">
                                    <a href="{{ route('users.show', $user) }}"
                                        class="text-sm font-semibold text-brand-600 hover:text-brand-700 transition-colors">
                                        {{ $user->username }}
                                    </a>
                                    @if ($user->isBanned())
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-orange-100 text-orange-800">
                                            Banned
                                        </span>
                                    @endif
                                    @if ($user->isAdmin())
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800 mt-1">
                                            Admin
                                        </span>
                                    @elseif ($user->isModerator())
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 mt-1">
                                            Moderator
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-sm text-gray-600">{{ $user->email }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex flex-col">
                                <span
                                    class="text-sm text-gray-900">{{ $user->registration_date->format('M d, Y') }}</span>
                                <span
                                    class="text-xs text-gray-500">{{ $user->registration_date->diffForHumans() }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button"
                                    class="edit-user-btn inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 transition-colors cursor-pointer"
                                    data-user-id="{{ $user->id }}" data-user-username="{{ $user->username }}"
                                    data-user-email="{{ $user->email }}">
                                    Edit
                                </button>

                                @if ($user->is_banned)
                                    @can('unban', $user)
                                        <button type="button"
                                            class="ban-action-btn inline-flex items-center px-3 py-1.5 bg-green-100 text-green-700 rounded-md hover:bg-green-200 transition-colors cursor-pointer"
                                            data-user-id="{{ $user->id }}" data-user-username="{{ $user->username }}"
                                            data-action="unban" data-url="{{ route('admin.users.unban', $user) }}">
                                            Unban
                                        </button>
                                    @endcan
                                @else
                                    @can('ban', $user)
                                        <button type="button"
                                            class="ban-action-btn inline-flex items-center px-3 py-1.5 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 transition-colors cursor-pointer"
                                            data-user-id="{{ $user->id }}" data-user-username="{{ $user->username }}"
                                            data-action="ban" data-url="{{ route('admin.users.ban', $user) }}">
                                            Ban
                                        </button>
                                    @endcan
                                @endif

                                <div style="display: none;">
                                    @include('admin.users.partials.edit-user-form', ['user' => $user])
                                </div>

                                @can('delete', $user)
                                    <button type="button"
                                        class="delete-user-btn inline-flex items-center px-3 py-1.5 bg-red-50 text-red-700 rounded-md hover:bg-red-100 transition-colors cursor-pointer"
                                        data-user-id="{{ $user->id }}" data-user-username="{{ $user->username }}"
                                        data-delete-url="{{ route('admin.users.destroy', $user) }}">
                                        Delete
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12">
                            @include('partials.no-content', [
                                'icon' => 'user',
                                'title' => 'No users found',
                                'description' => 'Try adjusting your search',
                                'class' => 'bg-transparent border-0 py-0'
                            ])
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
