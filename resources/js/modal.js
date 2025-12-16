const modal = {
    el: null,
    titleEl: null,
    bodyEl: null,
    footerEl: null,
    containerEl: null,

    init() {
        this.el = document.getElementById('global-modal');
        if (!this.el) return;

        this.titleEl = document.getElementById('modal-title');
        this.bodyEl = document.getElementById('modal-body');
        this.footerEl = document.getElementById('modal-footer');
        this.containerEl = this.el.querySelector('.relative');

        window.showModal = this.show.bind(this);
        window.closeModal = this.close.bind(this);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !this.el.classList.contains('invisible')) {
                this.close();
            }
        });
    },

    show({ title = '', content = '', buttons = [] } = {}) {
        if (!this.el) return;

        this.titleEl.textContent = title;
        if (!title) this.titleEl.parentElement.classList.add('hidden');
        else this.titleEl.parentElement.classList.remove('hidden');

        if (typeof content === 'string') {
            this.bodyEl.innerHTML = content;
        } else if (content instanceof HTMLElement) {
            this.bodyEl.innerHTML = '';
            this.bodyEl.appendChild(content);
        }

        this.footerEl.innerHTML = '';
        if (buttons.length === 0) {
            this.footerEl.classList.add('hidden');
        } else {
            this.footerEl.classList.remove('hidden');
            buttons.forEach(btnConfig => {
                const btn = document.createElement('button');
                btn.textContent = btnConfig.text;
                btn.className = btnConfig.class || 'px-4 py-2 rounded bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors';

                if (btnConfig.onClick) {
                    btn.addEventListener('click', () => btnConfig.onClick(this));
                }

                this.footerEl.appendChild(btn);
            });
        }

        this.el.classList.remove('invisible', 'opacity-0', 'backdrop-blur-0');
        this.el.classList.add('backdrop-blur-xs');
        this.containerEl.classList.remove('scale-95');
        this.containerEl.classList.add('scale-100');

        document.body.style.overflow = 'hidden';
    },

    close() {
        if (!this.el) return;

        this.el.classList.add('opacity-0', 'backdrop-blur-0');
        this.el.classList.remove('backdrop-blur-xs');
        this.containerEl.classList.remove('scale-100');
        this.containerEl.classList.add('scale-95');

        setTimeout(() => {
            this.el.classList.add('invisible');
            this.bodyEl.innerHTML = '';
            document.body.style.overflow = '';
        }, 300);
    }
};

document.addEventListener('DOMContentLoaded', () => modal.init());
