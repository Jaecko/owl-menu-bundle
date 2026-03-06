/**
 * OWL Menu Bundle — Sidebar, Topbar, Breadcrumb
 * Vanilla JS, zero dependencies, IIFE pattern
 */
(function () {
    'use strict';

    /* ============================================================
       SIDEBAR
       ============================================================ */
    function OwlMenuSidebar(element) {
        this.el = element;
        this.id = element.getAttribute('data-owl-menu-sidebar');
        this.config = JSON.parse(element.getAttribute('data-owl-menu-config') || '{}');
        this.prefix = this.config.prefix || 'owl-menu';
        this.storageKey = 'owl-menu-collapsed-' + this.id;

        this._initCollapse();
        this._initGroups();
        this._initMobile();
    }

    /* ── Collapse ─────────────────────────────────────────── */

    OwlMenuSidebar.prototype._initCollapse = function () {
        if (!this.config.collapsible) return;

        var toggle = document.querySelector('[data-owl-menu-toggle="' + this.id + '"]');
        if (!toggle) return;

        var self = this;

        // Restore state from localStorage
        var collapsed = localStorage.getItem(this.storageKey) === '1';
        if (collapsed) {
            document.documentElement.classList.add(this.prefix + '--collapsed');
        }

        toggle.addEventListener('click', function () {
            self.toggleCollapse();
        });
    };

    OwlMenuSidebar.prototype.toggleCollapse = function () {
        var root = document.documentElement;
        var cls = this.prefix + '--collapsed';
        var isCollapsed = root.classList.toggle(cls);

        localStorage.setItem(this.storageKey, isCollapsed ? '1' : '0');

        // Dispatch event
        document.dispatchEvent(new CustomEvent('owl-menu:collapse', {
            detail: { id: this.id, collapsed: isCollapsed }
        }));
    };

    OwlMenuSidebar.prototype.isCollapsed = function () {
        return document.documentElement.classList.contains(this.prefix + '--collapsed');
    };

    /* ── Groups (accordion) ───────────────────────────────── */

    OwlMenuSidebar.prototype._initGroups = function () {
        var groups = this.el.querySelectorAll('[data-menu-group]');
        var prefix = this.prefix;

        groups.forEach(function (group) {
            var toggle = group.querySelector('.' + prefix + '__group-toggle');
            if (!toggle) return;

            toggle.addEventListener('click', function () {
                var sublist = group.querySelector('.' + prefix + '__sublist');
                if (!sublist) return;

                var isExpanded = toggle.getAttribute('aria-expanded') === 'true';

                if (isExpanded) {
                    // Collapse
                    sublist.classList.add(prefix + '__sublist--collapsed');
                    toggle.setAttribute('aria-expanded', 'false');
                } else {
                    // Expand
                    sublist.classList.remove(prefix + '__sublist--collapsed');
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });
        });
    };

    /* ── Mobile (burger + overlay) ────────────────────────── */

    OwlMenuSidebar.prototype._initMobile = function () {
        var burger = document.querySelector('[data-owl-menu-burger="' + this.id + '"]');
        var overlay = document.querySelector('[data-owl-menu-overlay="' + this.id + '"]');
        if (!burger) return;

        var self = this;
        var openClass = this.prefix + '--open';
        var overlayVisibleClass = this.prefix + '__overlay--visible';

        burger.addEventListener('click', function () {
            var isOpen = document.documentElement.classList.toggle(openClass);
            burger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

            if (overlay) {
                if (isOpen) {
                    overlay.classList.add(overlayVisibleClass);
                } else {
                    overlay.classList.remove(overlayVisibleClass);
                }
            }

            document.dispatchEvent(new CustomEvent('owl-menu:mobile', {
                detail: { id: self.id, open: isOpen }
            }));
        });

        if (overlay) {
            overlay.addEventListener('click', function () {
                document.documentElement.classList.remove(openClass);
                burger.setAttribute('aria-expanded', 'false');
                overlay.classList.remove(overlayVisibleClass);
            });
        }

        // Close on Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.documentElement.classList.contains(openClass)) {
                document.documentElement.classList.remove(openClass);
                burger.setAttribute('aria-expanded', 'false');
                if (overlay) overlay.classList.remove(overlayVisibleClass);
            }
        });
    };


    /* ============================================================
       TOPBAR
       ============================================================ */
    function OwlMenuTopbar(element) {
        this.el = element;
        this.id = element.getAttribute('data-owl-menu-topbar');
        this._initDropdowns();
    }

    OwlMenuTopbar.prototype._initDropdowns = function () {
        var dropdowns = this.el.querySelectorAll('[data-menu-group]');

        dropdowns.forEach(function (dropdown) {
            var toggle = dropdown.querySelector('.owl-menu-topbar__dropdown-toggle');
            if (!toggle) return;

            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                var isExpanded = toggle.getAttribute('aria-expanded') === 'true';

                // Close all other dropdowns first
                dropdowns.forEach(function (d) {
                    var t = d.querySelector('.owl-menu-topbar__dropdown-toggle');
                    if (t && t !== toggle) {
                        t.setAttribute('aria-expanded', 'false');
                    }
                });

                toggle.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
            });
        });

        // Click outside → close all
        document.addEventListener('click', function (e) {
            if (!element.contains(e.target)) {
                dropdowns.forEach(function (d) {
                    var t = d.querySelector('.owl-menu-topbar__dropdown-toggle');
                    if (t) t.setAttribute('aria-expanded', 'false');
                });
            }
        });

        // Escape → close all
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                dropdowns.forEach(function (d) {
                    var t = d.querySelector('.owl-menu-topbar__dropdown-toggle');
                    if (t) t.setAttribute('aria-expanded', 'false');
                });
            }
        });
    };


    /* ============================================================
       AUTO-INIT
       ============================================================ */
    function init() {
        // Init all sidebars
        document.querySelectorAll('[data-owl-menu-sidebar]').forEach(function (el) {
            if (!el._owlMenuInit) {
                el._owlMenuInit = true;
                new OwlMenuSidebar(el);
            }
        });

        // Init all topbars
        document.querySelectorAll('[data-owl-menu-topbar]').forEach(function (el) {
            if (!el._owlMenuInit) {
                el._owlMenuInit = true;
                new OwlMenuTopbar(el);
            }
        });
    }

    // Auto-init on DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    /* ============================================================
       PUBLIC API
       ============================================================ */
    window.OwlMenu = {
        init: init,
        Sidebar: OwlMenuSidebar,
        Topbar: OwlMenuTopbar
    };

})();
