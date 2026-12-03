// Mismo bootstrap que Tickets y Dashboard: Alpine compatible con CSP (@alpinejs/csp, sin eval), tipografia del
// ecosistema empaquetada por Vite (mismo origen), tema claro/oscuro y panel de accesibilidad.
import Alpine from '@alpinejs/csp';
import '@fontsource/figtree/400.css';
import '@fontsource/figtree/500.css';
import '@fontsource/figtree/600.css';
import '@fontsource/figtree/700.css';
import '@fontsource/poppins/600.css';
import '@fontsource/poppins/700.css';
import { installGlobalUi, registerUi } from './ui.js';
import { registrar as registrarPantalla } from './pantalla-carga.js';
import { registerTheme } from './theme.js';
import { registrarAccesibilidad } from './accesibilidad.js';
import { iniciarAccesibilidad } from './accesibilidad-base.js';
import '../css/accesibilidad.css';
import { iniciarTemayin } from './temayin.js';

window.Alpine = Alpine;

const FOCUSABLE_SELECTOR = "a, button, input:not([type='hidden']), textarea, select, details, [tabindex]:not([tabindex='-1'])";

// Barra lateral responsiva (menu movil).
Alpine.data('sidebar', () => ({
    menuOpen: false,
    escritorio: null,

    init() {
        this.escritorio = window.matchMedia('(min-width: 1024px)');
        this.escritorio.addEventListener('change', () => {
            this.menuOpen = false;
            this.aplicarInert();
        });
        this.aplicarInert();
    },

    openMenu() {
        this.menuOpen = true;
        this.aplicarInert();
        setTimeout(() => this.$refs.cerrarMenu?.focus(), 50);
    },

    closeMenu() {
        if (!this.menuOpen) {
            return;
        }

        this.menuOpen = false;
        this.aplicarInert();
        this.$refs.abrirMenu?.focus();
    },

    // En celular, el menu cerrado no recibe el foco; abierto, no lo recibe el resto de la pagina.
    aplicarInert() {
        const movil = !this.escritorio?.matches;

        if (this.$refs.menu) {
            this.$refs.menu.inert = movil && !this.menuOpen;
        }
        if (this.$refs.resto) {
            this.$refs.resto.inert = movil && this.menuOpen;
        }
    },

    menuExpanded() {
        return this.menuOpen ? 'true' : 'false';
    },

    panelClass() {
        return this.menuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0';
    },
}));

// Modal accesible: data-name (identificador), data-show="1" para abrirlo al cargar, data-focusable="1".
Alpine.data('modal', () => ({
    show: false,
    name: '',
    focusable: false,

    init() {
        this.name = this.$el.dataset.name ?? '';
        this.focusable = this.$el.dataset.focusable === '1';
        this.show = this.$el.dataset.show === '1';
        // Reabierta por el servidor tras un error: al cerrarla, el foco vuelve al boton que la abre.
        let reopened = this.show;
        document.body.classList.toggle('overflow-y-hidden', this.show);

        this.$watch('show', (value) => {
            document.body.classList.toggle('overflow-y-hidden', value);

            if (!value && reopened) {
                reopened = false;
                const trigger = `[data-modal="${CSS.escape(this.name)}"]`;
                setTimeout(() => document.querySelector(trigger)?.focus(), 50);
            }

            if (value && this.focusable) {
                setTimeout(() => this.firstFocusable()?.focus(), 100);
            }
        });
    },

    open() {
        this.show = true;
    },

    close() {
        this.show = false;
    },

    onOpenModal(event) {
        if (event.detail === this.name) {
            this.show = true;
        }
    },

    onCloseModal(event) {
        if (event.detail === this.name) {
            this.show = false;
        }
    },

    focusables() {
        return [...this.$el.querySelectorAll(FOCUSABLE_SELECTOR)].filter((el) => !el.hasAttribute('disabled'));
    },

    firstFocusable() {
        return this.focusables()[0];
    },

    lastFocusable() {
        return this.focusables().slice(-1)[0];
    },

    onTab(event) {
        const items = this.focusables();
        if (items.length === 0) {
            return;
        }

        event.preventDefault();
        const index = items.indexOf(document.activeElement);
        const next = event.shiftKey ? items[index - 1] ?? this.lastFocusable() : items[index + 1] ?? this.firstFocusable();
        next.focus();
    },
}));

// Boton que abre un modal por nombre (data-modal="nombre").
Alpine.data('modalTrigger', () => ({
    open() {
        this.$dispatch('open-modal', this.$el.dataset.modal ?? '');
    },
}));

registerUi(Alpine);
installGlobalUi();
registrarPantalla(document, window);
registerTheme(Alpine);
registrarAccesibilidad(Alpine);

Alpine.start();
iniciarAccesibilidad(document, window);
iniciarTemayin();
