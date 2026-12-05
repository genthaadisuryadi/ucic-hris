export default function sidebarLayout() {
    return {
        mobileMenuOpen: false,
        isDesktop: window.innerWidth >= 1024,
        sidebarCollapsed: localStorage.getItem('ucic_sidebar_collapsed') === '1',

        get isMini() {
            return this.isDesktop && this.sidebarCollapsed;
        },

        handleResize() {
            this.isDesktop = window.innerWidth >= 1024;
        },

        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('ucic_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        },

        openSearchFromMini() {
            this.sidebarCollapsed = false;
            localStorage.setItem('ucic_sidebar_collapsed', '0');
            this.$nextTick(() => this.$refs.sidebarSearch?.focus());
        },

        handleSearchShortcut(event) {
            const activeTag = document.activeElement?.tagName ?? '';
            if (event.key !== '/' || ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag)) {
                return;
            }

            event.preventDefault();
            if (this.isMini) {
                this.openSearchFromMini();
            } else {
                this.$refs.sidebarSearch?.focus();
            }
        },
    };
}