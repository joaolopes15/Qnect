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
                                <div>
                                    <a href="{{ route('users.show', $user) }}"
                                        class="text-sm font-semibold text-brand-600 hover:text-brand-700 transition-colors">
                                        {{ $user->username }}
                                    </a>
                                    @if ($user->is_banned)
                                        <span
                                            class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">
                                            Banned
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
                                @if ($user->is_banned)
                                    @can('unban', $user)
                                        <form method="POST" action="{{ route('admin.users.unban', $user) }}"
                                            class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 bg-green-100 text-green-700 rounded-md hover:bg-green-200 transition-colors"
                                                onclick="return confirm('Are you sure you want to unban {{ $user->username }}?')">
                                                Unban
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    @can('ban', $user)
                                        <form method="POST" action="{{ route('admin.users.ban', $user) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 transition-colors"
                                                onclick="return confirm('Are you sure you want to ban {{ $user->username }}?')">
                                                Ban
                                            </button>
                                        </form>
                                    @endcan
                                @endif

                                @if (!$user->isModerator())
                                    @can('promoteToModerator', $user)
                                        <form method="POST" action="{{ route('admin.users.make-moderator', $user) }}"
                                            class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 transition-colors"
                                                onclick="return confirm('Are you sure you want to make {{ $user->username }} a moderator?')">
                                                Make Moderator
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    @can('demoteFromModerator', $user)
                                        <form method="POST" action="{{ route('admin.users.remove-moderator', $user) }}"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 transition-colors"
                                                onclick="return confirm('Are you sure you want to remove moderator role from {{ $user->username }}?')">
                                                Remove Moderator
                                            </button>
                                        </form>
                                    @endcan
                                @endif

                                @if (!$user->isAdmin())
                                    @can('promoteToAdministrator', $user)
                                        <form method="POST" action="{{ route('admin.users.make-administrator', $user) }}"
                                            class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 transition-colors"
                                                onclick="return confirm('Are you sure you want to make {{ $user->username }} an administrator?')">
                                                Make Admin
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    @can('demoteFromAdministrator', $user)
                                        <form method="POST"
                                            action="{{ route('admin.users.remove-administrator', $user) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 transition-colors"
                                                onclick="return confirm('Are you sure you want to remove administrator role from {{ $user->username }}?')">
                                                Remove Admin
                                            </button>
                                        </form>
                                    @endcan
                                @endif

                                <button type="button"
                                    class="edit-user-btn inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 transition-colors cursor-pointer"
                                    data-user-id="{{ $user->id }}" data-user-username="{{ $user->username }}"
                                    data-user-email="{{ $user->email }}">
                                    Edit
                                </button>

                                <div style="display: none;">
                                    @include('admin.partials.edit-user-form', ['user' => $user])
                                </div>

                                @can('delete', $user)
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center px-3 py-1.5 bg-red-50 text-red-700 rounded-md hover:bg-red-100 transition-colors cursor-pointer"
                                            onclick="return confirm('Are you sure you want to delete {{ $user->username }}? This action cannot be undone.')">
                                            Delete
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <p class="text-gray-500 font-medium">No users found</p>
                                <p class="text-sm text-gray-400 mt-1">Try adjusting your search</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
