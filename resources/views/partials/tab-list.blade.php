@props(['tabs' => []])

<div class="flex flex-col w-full">
    <div class="mb-4 border border-gray-200 rounded-lg bg-white shadow-sm hover:shadow-md transition-shadow">
        <ul class="flex flex-row -mb-px text-sm font-medium text-center w-full relative" role="tablist">
            <div class="absolute bg-brand-600 rounded-md transition-all duration-300 ease-in-out z-0" id="tab-indicator">
            </div>
            @foreach ($tabs as $index => $tab)
                <li class="m-1 w-full">
                    <button
                        class="cursor-pointer relative z-10 w-full inline-block px-3 py-2 rounded-md transition-colors duration-300 {{ $index === 0 ? 'text-white' : 'text-brand-600' }}"
                        id="{{ $tab['id'] }}-tab" data-tab="{{ $tab['id'] }}" type="button" role="tab">
                        {{ $tab['label'] }}
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    @foreach ($tabs as $index => $tab)
        <div id="{{ $tab['id'] }}-panel" class="tab-panel {{ $index !== 0 ? 'hidden' : '' }}">
            {!! $tab['content'] !!}
        </div>
    @endforeach

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = @json(array_column($tabs, 'id'));
            const indicator = document.getElementById('tab-indicator');

            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('tab') || tabs[0];

            function activateTab(tabId, updateUrl = false) {
                const tabButton = document.getElementById(tabId + '-tab');
                const tabPanel = document.getElementById(tabId + '-panel');

                if (!tabButton || !tabPanel) return;

                indicator.style.width = tabButton.offsetWidth + 'px';
                indicator.style.height = tabButton.offsetHeight + 'px';
                indicator.style.left = tabButton.parentElement.offsetLeft + 'px';
                indicator.style.top = tabButton.parentElement.offsetTop + 'px';

                tabs.forEach(function(id) {
                    const btn = document.getElementById(id + '-tab');
                    const panel = document.getElementById(id + '-panel');
                    btn.classList.remove('text-white', 'active');
                    btn.classList.add('text-brand-600');
                    panel.classList.add('hidden');
                });

                tabButton.classList.add('text-white', 'active');
                tabButton.classList.remove('text-brand-600');
                tabPanel.classList.remove('hidden');

                if (updateUrl) {
                    const url = new URL(window.location);
                    url.searchParams.set('tab', tabId);
                    window.history.pushState({}, '', url);
                }
            }

            activateTab(activeTab);

            tabs.forEach(function(tabId) {
                const tabButton = document.getElementById(tabId + '-tab');
                tabButton.addEventListener('click', function() {
                    activateTab(tabId, true);
                });
            });

            let resizeTimeout;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(function() {
                    const activeTabButton = document.querySelector('.active[role="tab"]');
                    if (activeTabButton) {
                        const activeTabId = activeTabButton.getAttribute('data-tab');
                        activateTab(activeTabId, false);
                    }
                }, 100);
            });
        });
    </script>
</div>
