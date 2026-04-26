// ============================================================
//  assets/js/layout.js
//  Sidebar Collapse, Header Interactions — Duty Roster System
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // --- Vipengele vikuu vya layout ---
    const sidebar        = document.getElementById('sidebar');
    const mainContent    = document.getElementById('mainContent');
    const btnCollapse    = document.getElementById('btnCollapse');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    // FIX: angalia kama vipengele vipo kabla ya kuvitumia
    if (!sidebar || !mainContent) return;

    // Fungua hali ya sidebar iliyohifadhiwa kwenye localStorage (desktop tu)
    if (window.innerWidth > 768) {
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('collapsed');
        }
    }

    // -------------------------------------------------------
    //  Kitufe cha kufunga/kufungua sidebar
    // -------------------------------------------------------
    if (btnCollapse) {
        btnCollapse.addEventListener('click', function () {
            const isMobile = window.innerWidth <= 768;

            if (isMobile) {
                // Mobile: fungua sidebar na onyesha overlay
                const isOpen = sidebar.classList.contains('mobile-open');
                if (isOpen) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            } else {
                // Desktop: collapse au expand
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('collapsed');

                const nowCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', nowCollapsed);
            }
        });
    }

    // -------------------------------------------------------
    //  Fungua sidebar kwenye mobile
    // -------------------------------------------------------
    function openMobileSidebar() {
        sidebar.classList.add('mobile-open');
        if (sidebarOverlay) sidebarOverlay.classList.add('show');
        document.body.style.overflow = 'hidden'; // zuia scroll ya background
    }

    // -------------------------------------------------------
    //  Funga sidebar kwenye mobile
    // -------------------------------------------------------
    function closeMobileSidebar() {
        sidebar.classList.remove('mobile-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('show');
        document.body.style.overflow = ''; // rudisha scroll
    }

    // -------------------------------------------------------
    //  Overlay — bonyeza nje ya sidebar ifunge
    // -------------------------------------------------------
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function () {
            closeMobileSidebar();
        });
    }

    // -------------------------------------------------------
    //  Submenus — menu zinazopanuka na kufunga
    // -------------------------------------------------------
    const menuToggles = document.querySelectorAll('.menu-item[data-toggle="submenu"]');

    menuToggles.forEach(function (toggle) {
        toggle.addEventListener('click', function (e) {
            e.preventDefault();

            const targetID = this.getAttribute('data-target');
            const submenu  = document.getElementById(targetID);
            if (!submenu) return;

            const isOpen = submenu.classList.contains('open');

            // Funga submenus zote nyingine
            document.querySelectorAll('.submenu.open').forEach(function (sm) {
                if (sm.id !== targetID) sm.classList.remove('open');
            });
            document.querySelectorAll('.menu-item.open').forEach(function (mi) {
                if (mi !== toggle) mi.classList.remove('open');
            });

            // Fungua au funga ile iliyobonyezwa
            submenu.classList.toggle('open', !isOpen);
            this.classList.toggle('open', !isOpen);
        });
    });

    // -------------------------------------------------------
    //  Weka menu item inayofanya kazi iwe active
    // -------------------------------------------------------
    const currentPath = window.location.pathname;
    const menuLinks   = document.querySelectorAll('.menu-item[href], .submenu .menu-item[href]');

    menuLinks.forEach(function (link) {
        const href = link.getAttribute('href');
        if (href && href !== '#' && currentPath.includes(href)) {
            link.classList.add('active');

            // Kama iko ndani ya submenu, fungua submenu hiyo
            const parentSubmenu = link.closest('.submenu');
            if (parentSubmenu) {
                parentSubmenu.classList.add('open');
                const parentToggle = document.querySelector(`[data-target="${parentSubmenu.id}"]`);
                if (parentToggle) parentToggle.classList.add('open');
            }
        }
    });

    // -------------------------------------------------------
    //  Tooltips kwa sidebar iliyofungwa (desktop tu)
    // -------------------------------------------------------
    function initTooltips() {
        const menuItems = document.querySelectorAll('.sidebar .menu-item');
        menuItems.forEach(function (item) {
            const label = item.querySelector('.menu-label');
            if (!label) return;

            item.addEventListener('mouseenter', function () {
                if (!sidebar.classList.contains('collapsed')) return;
                if (window.innerWidth <= 768) return;

                const rect    = item.getBoundingClientRect();
                const tooltip = document.createElement('div');
                tooltip.className   = 'sidebar-tooltip';
                tooltip.textContent = label.textContent.trim();
                tooltip.style.cssText = `
                    position: fixed;
                    left: ${rect.right + 8}px;
                    top: ${rect.top + rect.height / 2}px;
                    transform: translateY(-50%);
                    background: #1e293b;
                    color: white;
                    padding: 6px 12px;
                    border-radius: 6px;
                    font-size: 0.8rem;
                    font-weight: 600;
                    white-space: nowrap;
                    z-index: 9999;
                    pointer-events: none;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                `;
                document.body.appendChild(tooltip);
                item._tooltip = tooltip;
            });

            item.addEventListener('mouseleave', function () {
                if (item._tooltip) {
                    item._tooltip.remove();
                    item._tooltip = null;
                }
            });
        });
    }

    initTooltips();

    // -------------------------------------------------------
    //  Auto-close sidebar kwenye mobile ukibadilisha ukubwa
    // -------------------------------------------------------
    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            closeMobileSidebar();
            // Rudisha collapsed state ya desktop
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('collapsed');
            }
        }
    });

    // -------------------------------------------------------
    //  Funga sidebar ukibonyeza link yoyote kwenye mobile
    // -------------------------------------------------------
    document.querySelectorAll('.sidebar .menu-item[href]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 768) {
                const href = this.getAttribute('href');
                if (href && href !== '#') {
                    closeMobileSidebar();
                }
            }
        });
    });

});