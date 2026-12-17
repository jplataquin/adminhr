import {Template, $q} from '/adarna.js';

export default function(root){
    let tabs = $q('c-tab', root).items();
    let tab_scope = root.getAttribute('tab-scope');
    let tabItems = [];

    function getSlug(tab, targetSelector) {
        let explicit = tab.getAttribute('tab-id') || tab.getAttribute('data-tab') || tab.getAttribute('name');
        if (explicit) return explicit.toLowerCase();

        if (targetSelector) {
            let s = targetSelector.replace(/^#/, '');
            s = s.replace(/^employee_/, '').replace(/_display_view$/, '');
            return s.toLowerCase();
        }
        return '';
    }

    function resolveInitialTab(items) {
        let requested = null;

        // 1. URL hash
        if (window.location.hash) {
            requested = window.location.hash.replace(/^#/, '').toLowerCase();
        }

        // 2. Query param ?tab=...
        if (!requested) {
            try {
                const params = new URLSearchParams(window.location.search);
                const q = params.get('tab');
                if (q) requested = q.toLowerCase();
            } catch (e) {}
        }

        // 3. SessionStorage on reload
        if (!requested) {
            try {
                const navEntries = performance?.getEntriesByType?.('navigation');
                const isReload = (navEntries && navEntries[0]?.type === 'reload') || performance?.navigation?.type === 1;
                if (isReload) {
                    const stored = sessionStorage.getItem('active_tab_' + window.location.pathname);
                    if (stored) requested = stored.replace(/^#/, '').toLowerCase();
                } else {
                    sessionStorage.removeItem('active_tab_' + window.location.pathname);
                }
            } catch (e) {}
        }

        if (requested) {
            const found = items.find(item => {
                if (item.tabId && item.tabId.toLowerCase() === requested) return true;
                if (item.cleanSlug && item.cleanSlug.toLowerCase() === requested) return true;
                if (item.targetSelector.replace(/^#/, '').toLowerCase() === requested) return true;
                if (item.targetSelector.toLowerCase() === ('#' + requested)) return true;
                return false;
            });
            if (found) return found;
        }

        return items.find(item => item.isDefault) || items[0] || null;
    }

    function activateTab(tabItem, updateUrl = true) {
        if (!tabItem) return;

        tabItems.forEach(item => {
            item.anchor.classList.remove('active');
            item.anchor.setAttribute('aria-selected', 'false');
        });

        tabItem.anchor.classList.add('active');
        tabItem.anchor.setAttribute('aria-selected', 'true');

        $q(tab_scope).apply(target => {
            target.classList.add('d-none');
        });

        $q(tabItem.targetSelector).apply(target => {
            target.classList.remove('d-none');
        });

        const slug = tabItem.tabId || tabItem.cleanSlug || tabItem.targetSelector.replace(/^#/, '');

        if (updateUrl) {
            const hash = '#' + slug;
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', window.location.pathname + window.location.search + hash);
            } else {
                window.location.hash = hash;
            }
        }

        try {
            sessionStorage.setItem('active_tab_' + window.location.pathname, slug);
        } catch (e) {}

        root.dispatchEvent(new CustomEvent('tab-change', {
            detail: {
                tabId: slug,
                targetSelector: tabItem.targetSelector
            },
            bubbles: true
        }));
    }

    tabs.forEach(tab => {
        let isDefault = tab.hasAttribute('default');
        let targetSelector = tab.getAttribute('target');
        let tabId = tab.getAttribute('tab-id') || tab.getAttribute('data-tab') || tab.getAttribute('name') || '';
        let cleanSlug = getSlug(tab, targetSelector);
        let classes = tab.getAttribute('class') || '';
        let baseClasses = classes.replace(/\bactive\b/g, '').trim();

        let a = document.createElement('a');
        a.href = '#' + (tabId || cleanSlug || targetSelector.replace(/^#/, ''));
        a.className = baseClasses;
        a.innerHTML = tab.innerHTML;
        a.setAttribute('role', 'tab');
        a.setAttribute('data-target', targetSelector);
        if (tabId) a.setAttribute('data-tab-id', tabId);

        let item = {
            tab,
            anchor: a,
            isDefault,
            targetSelector,
            tabId,
            cleanSlug
        };

        tabItems.push(item);

        a.onclick = (e) => {
            e.preventDefault();
            activateTab(item, true);
        };

        tab.parentNode.replaceChild(a, tab);
    });

    const initialTab = resolveInitialTab(tabItems);
    if (initialTab) {
        const hasHashOrQuery = Boolean(window.location.hash || new URLSearchParams(window.location.search).get('tab'));
        activateTab(initialTab, hasHashOrQuery);
    }

    window.addEventListener('hashchange', () => {
        const hash = window.location.hash.replace(/^#/, '').toLowerCase();
        if (!hash) return;
        const match = tabItems.find(item => {
            if (item.tabId && item.tabId.toLowerCase() === hash) return true;
            if (item.cleanSlug && item.cleanSlug.toLowerCase() === hash) return true;
            if (item.targetSelector.replace(/^#/, '').toLowerCase() === hash) return true;
            if (item.targetSelector.toLowerCase() === ('#' + hash)) return true;
            return false;
        });
        if (match) {
            activateTab(match, false);
        }
    });
}
