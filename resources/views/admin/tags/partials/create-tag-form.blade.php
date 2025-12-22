<form method="POST" action="{{ route('admin.tags.store') }}" id="create-tag-form" class="space-y-4">
    @csrf
    <div>
        <label for="tag-name" class="block text-sm font-medium text-gray-700">Tag Name</label>
        <input type="text" id="tag-name" name="name" placeholder="Enter tag name" required
            class="mt-1 block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow">
    </div>
</form>
