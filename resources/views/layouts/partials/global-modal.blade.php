<div id="global-modal"
    class="fixed inset-0 z-50 flex items-center justify-center invisible opacity-0 transition-all duration-300">
    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-xs transition-all" onclick="window.closeModal()"></div>

    <div
        class="relative bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 transform scale-95 transition-all duration-300 overflow-hidden flex flex-col max-h-[90vh]">

        <div id="modal-header" class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 id="modal-title" class="text-xl font-bold text-gray-800"></h3>
        </div>

        <div id="modal-body" class="px-6 py-6 overflow-y-auto text-gray-600"></div>

        <div id="modal-footer" class="px-6 py-4 bg-gray-50 flex justify-end gap-3 border-t border-gray-100"></div>
    </div>
</div>
