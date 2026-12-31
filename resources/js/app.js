/**
 * Marketing site interactions — keep light for SEO pages.
 */
document.documentElement.classList.add('js');

function setupMobileNav() {
    const toggle = document.getElementById('mobile-nav-toggle');
    const panel = document.getElementById('mobile-nav');
    const backdrop = document.getElementById('mobile-nav-backdrop');
    const header = toggle?.closest('header');

    if (!(toggle instanceof HTMLButtonElement) || !(panel instanceof HTMLElement)) {
        return;
    }

    const setOpen = (open) => {
        panel.hidden = !open;
        panel.classList.toggle('hidden', !open);
        if (backdrop instanceof HTMLElement) {
            backdrop.hidden = !open;
            backdrop.classList.toggle('hidden', !open);
        }
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };

    setOpen(false);

    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(panel.hidden);
    });

    panel.querySelectorAll('.mobile-nav-link').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    if (backdrop instanceof HTMLElement) {
        backdrop.addEventListener('click', () => setOpen(false));
    }

    document.addEventListener('click', (event) => {
        if (panel.hidden) {
            return;
        }

        const target = event.target;
        if (!(target instanceof Node)) {
            return;
        }

        if (header instanceof HTMLElement && header.contains(target)) {
            return;
        }

        setOpen(false);
    });

    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
}

setupMobileNav();

function setupThemeToggle() {
    const toggle = document.getElementById('mkt-theme-toggle');
    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    const apply = (theme) => {
        const dark =
            theme === 'dark' ||
            (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    };

    const current = () => localStorage.getItem('authzio-mkt-theme') || 'system';

    toggle.addEventListener('click', () => {
        const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
        localStorage.setItem('authzio-mkt-theme', next);
        apply(next);
        toggle.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (current() === 'system') {
            apply('system');
        }
    });
}

setupThemeToggle();

function setupDocsThemeToggle() {
    const apply = (theme) => {
        const dark =
            theme === 'dark' ||
            (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const toggle = target.closest('[data-docs-theme-toggle]');
        if (!(toggle instanceof HTMLButtonElement)) {
            return;
        }

        const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
        localStorage.setItem('authzio-mkt-theme', next);
        apply(next);
        toggle.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if ((localStorage.getItem('authzio-mkt-theme') || 'system') === 'system') {
            apply('system');
        }
    });
}

setupDocsThemeToggle();

function slugifyHeading(text) {
    return text
        .toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-');
}

let docsTocState = null;
let docsScrollBound = false;
let docsScrollTarget = null;
let docsScrollTicking = false;
let docsShortcutBound = false;
let docsNavigationBound = false;
let docsNavigationId = 0;
const docsPrefetchedPages = new Map();
let docsSearchDebounce = null;
let docsSearchRequestId = 0;

function getDocsScroller() {
    const scroller = document.querySelector('.docs-content-area');
    return scroller instanceof HTMLElement ? scroller : null;
}

function updateDocsToc() {
    if (!docsTocState) {
        return;
    }

    const { headings, entries, tocLinks } = docsTocState;
    const scroller = getDocsScroller();
    const atBottom = scroller
        ? scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - 8
        : window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 8;
    let current = entries[0];

    if (atBottom) {
        current = entries[entries.length - 1];
    } else {
        const threshold = scroller ? scroller.getBoundingClientRect().top + 140 : 140;
        headings.forEach((heading, index) => {
            if (heading.getBoundingClientRect().top <= threshold) {
                current = entries[index];
            }
        });
    }

    if (!current) {
        return;
    }

    const activeId = current.id;
    tocLinks.forEach((link) => {
        const active = link.dataset.target === activeId;
        link.classList.toggle('is-active', active);
        if (active) {
            link.setAttribute('aria-current', 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

function scheduleDocsTocUpdate() {
    if (docsScrollTicking) {
        return;
    }
    docsScrollTicking = true;
    window.requestAnimationFrame(() => {
        updateDocsToc();
        docsScrollTicking = false;
    });
}

function bindDocsScroll() {
    if (!docsScrollBound) {
        docsScrollBound = true;
        window.addEventListener('scroll', scheduleDocsTocUpdate, { passive: true });
    }

    const target = getDocsScroller();
    if (target && target !== docsScrollTarget) {
        docsScrollTarget = target;
        target.addEventListener('scroll', scheduleDocsTocUpdate, { passive: true });
    }
}

function setupDocsArticle() {
    const article = document.getElementById('docs-article');
    if (!(article instanceof HTMLElement)) {
        docsTocState = null;
        return;
    }

    const headings = Array.from(article.querySelectorAll('h2, h3')).filter(
        (heading) => !heading.hasAttribute('data-docs-toc-skip'),
    );

    const usedIds = new Set();
    const entries = headings.map((heading) => {
        const text = (heading.textContent || '').trim();
        let id = heading.id;

        if (!id) {
            const base = slugifyHeading(text) || 'section';
            id = base;
            let suffix = 2;
            while (usedIds.has(id) || document.getElementById(id)) {
                id = `${base}-${suffix}`;
                suffix += 1;
            }
            heading.id = id;
        }

        usedIds.add(id);

        const anchor = document.createElement('a');
        anchor.href = `#${id}`;
        anchor.className = 'docs-heading-anchor';
        anchor.setAttribute('aria-label', `Link to ${text}`);
        anchor.textContent = '#';
        heading.appendChild(anchor);

        return { id, text, level: Number(heading.tagName.substring(1)) };
    });

    if (entries.length > 0) {
        document.querySelectorAll('[data-docs-toc]').forEach((container) => {
            if (!(container instanceof HTMLElement)) {
                return;
            }

            container.innerHTML = '';
            entries.forEach((entry) => {
                const link = document.createElement('a');
                link.href = `#${entry.id}`;
                link.textContent = entry.text;
                link.dataset.level = String(entry.level);
                link.dataset.target = entry.id;
                container.appendChild(link);
            });

            const wrap = container.closest('[data-docs-toc-wrap]');
            if (wrap instanceof HTMLElement) {
                wrap.classList.remove('hidden');
            }
        });

        docsTocState = {
            headings,
            entries,
            tocLinks: Array.from(document.querySelectorAll('[data-docs-toc] a')),
        };
    } else {
        docsTocState = null;
    }

    bindDocsScroll();
    updateDocsToc();

    article.querySelectorAll('pre').forEach((pre) => {
        if (pre.querySelector('.docs-copy-btn')) {
            return;
        }

        const codeElement = pre.querySelector('code');
        const source = codeElement instanceof HTMLElement ? codeElement : pre;
        const codeText = (source.textContent || '').replace(/\n$/, '');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'docs-copy-btn';
        button.textContent = 'Copy';
        button.setAttribute('aria-label', 'Copy code');

        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(codeText);
            } catch {
                const textarea = document.createElement('textarea');
                textarea.value = codeText;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                } catch {
                    // Clipboard is unavailable; leave the selection in place.
                }
                textarea.remove();
            }

            button.textContent = 'Copied';
            window.setTimeout(() => {
                button.textContent = 'Copy';
            }, 1400);
        });

        pre.appendChild(button);
    });
}

function renderDocsSearchResults(query, results) {
    document.querySelectorAll('[data-docs-search-results]').forEach((container) => {
        if (!(container instanceof HTMLElement)) {
            return;
        }

        container.innerHTML = '';

        if (query.trim().length < 2) {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');

        if (results.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'docs-search-empty';
            empty.textContent = 'No pages found.';
            container.appendChild(empty);
            return;
        }

        results.forEach((result) => {
            const link = document.createElement('a');
            link.href = String(result.url ?? '#');

            const meta = document.createElement('span');
            meta.className = 'docs-search-result-meta';
            meta.textContent = String(result.group ?? 'Docs');

            const title = document.createElement('span');
            title.className = 'docs-search-result-title';
            title.textContent = String(result.title ?? '');

            const snippet = document.createElement('span');
            snippet.className = 'docs-search-result-snippet';
            snippet.textContent = String(result.snippet ?? result.description ?? '');

            link.append(meta, title, snippet);
            container.appendChild(link);
        });
    });
}

function queueDocsSearch(value) {
    if (docsSearchDebounce !== null) {
        window.clearTimeout(docsSearchDebounce);
    }

    const query = value.trim();
    if (query.length < 2) {
        docsSearchRequestId += 1;
        renderDocsSearchResults('', []);
        return;
    }

    docsSearchDebounce = window.setTimeout(async () => {
        const requestId = ++docsSearchRequestId;
        try {
            const response = await fetch(`/docs/search.json?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                return;
            }
            const payload = await response.json();
            if (requestId !== docsSearchRequestId) {
                return;
            }
            renderDocsSearchResults(query, Array.isArray(payload.results) ? payload.results : []);
        } catch {
            // Keep the sidebar navigation filter usable if search is unavailable.
        }
    }, 140);
}

function setupDocsSearch() {
    const inputs = Array.from(document.querySelectorAll('.docs-search-input')).filter(
        (input) => input instanceof HTMLInputElement,
    );

    if (inputs.length === 0) {
        return;
    }

    const applyFilter = (value) => {
        const term = value.trim().toLowerCase();

        document.querySelectorAll('[data-docs-nav]').forEach((nav) => {
            if (!(nav instanceof HTMLElement)) {
                return;
            }

            let totalVisible = 0;

            nav.querySelectorAll('[data-docs-nav-group]').forEach((group) => {
                if (!(group instanceof HTMLElement)) {
                    return;
                }

                let groupVisible = 0;
                group.querySelectorAll('[data-docs-nav-item]').forEach((item) => {
                    if (!(item instanceof HTMLElement)) {
                        return;
                    }

                    const haystack = (item.dataset.search || item.textContent || '').toLowerCase();
                    const match = term === '' || haystack.includes(term);
                    item.classList.toggle('hidden', !match);
                    if (match) {
                        groupVisible += 1;
                        totalVisible += 1;
                    }
                });

                group.classList.toggle('hidden', groupVisible === 0);
            });

            nav.querySelectorAll('[data-docs-search-empty]').forEach((empty) => {
                empty.classList.toggle('hidden', totalVisible !== 0);
            });
        });
    };

    inputs.forEach((input) => {
        input.addEventListener('input', () => {
            const value = input.value;
            inputs.forEach((other) => {
                if (other !== input) {
                    other.value = value;
                }
            });
            applyFilter(value);
            queueDocsSearch(value);
        });
    });

    if (docsShortcutBound) {
        return;
    }

    docsShortcutBound = true;
    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey) {
            return;
        }

        const target = event.target;
        if (
            target instanceof HTMLElement &&
            (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))
        ) {
            return;
        }

        if (event.key !== '/') {
            return;
        }

        const currentInputs = Array.from(document.querySelectorAll('.docs-search-input')).filter(
            (input) => input instanceof HTMLInputElement,
        );
        if (currentInputs.length === 0) {
            return;
        }

        event.preventDefault();
        currentInputs[0].focus();
        currentInputs[0].select();
    });
}

function isDocsPageUrl(url) {
    if (url.origin !== window.location.origin) {
        return false;
    }

    if (url.pathname === '/docs') {
        return true;
    }

    return url.pathname.startsWith('/docs/') && !url.pathname.startsWith('/docs/api');
}

function syncDocsHead(doc) {
    document.title = doc.title;

    const metaMap = [
        ['meta[name="description"]', doc.querySelector('meta[name="description"]')?.content],
        ['meta[property="og:title"]', doc.querySelector('meta[property="og:title"]')?.content],
        [
            'meta[property="og:description"]',
            doc.querySelector('meta[property="og:description"]')?.content,
        ],
        ['meta[name="twitter:title"]', doc.querySelector('meta[name="twitter:title"]')?.content],
        [
            'meta[name="twitter:description"]',
            doc.querySelector('meta[name="twitter:description"]')?.content,
        ],
    ];

    metaMap.forEach(([selector, value]) => {
        const element = document.head.querySelector(selector);
        if (element && typeof value === 'string' && value !== '') {
            element.setAttribute('content', value);
        }
    });

    const canonicalSource = doc.head.querySelector('link[rel="canonical"]')?.getAttribute('href');
    const canonicalTarget = document.head.querySelector('link[rel="canonical"]');
    if (canonicalTarget && canonicalSource) {
        canonicalTarget.setAttribute('href', canonicalSource);
    }

    const newSchema = Array.from(doc.querySelectorAll('script[type="application/ld+json"]')).find(
        (script) => (script.textContent || '').includes('BreadcrumbList'),
    );
    const oldSchema = Array.from(
        document.querySelectorAll('script[type="application/ld+json"]'),
    ).find((script) => (script.textContent || '').includes('BreadcrumbList'));
    if (newSchema && oldSchema && newSchema.textContent) {
        oldSchema.textContent = newSchema.textContent;
    }
}

async function loadDocsPage(url, push = true) {
    const target = new URL(url, window.location.href);
    const navigationId = ++docsNavigationId;

    try {
        const key = target.pathname + target.search;
        const prefetched = docsPrefetchedPages.get(key);
        let html = '';

        if (prefetched) {
            docsPrefetchedPages.delete(key);
            html = await prefetched;
        }

        if (!html) {
            const response = await fetch(target.href, {
                headers: { Accept: 'text/html' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Docs request failed with ${response.status}`);
            }
            html = await response.text();
        }

        if (navigationId !== docsNavigationId) {
            return;
        }

        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextRoot = doc.querySelector('[data-docs-root]');
        const currentRoot = document.querySelector('[data-docs-root]');

        if (!nextRoot || !currentRoot) {
            window.location.href = target.href;
            return;
        }

        const apply = () => {
            const liveRoot = document.querySelector('[data-docs-root]');
            if (!liveRoot) {
                window.location.href = target.href;
                return;
            }

            liveRoot.replaceWith(document.importNode(nextRoot, true));
            if (push) {
                window.history.pushState({ docs: true }, '', target.href);
            }

            syncDocsHead(doc);
            setupDocsArticle();
            setupDocsSearch();

            const hashId = target.hash ? decodeURIComponent(target.hash.slice(1)) : '';
            const hashTarget = hashId ? document.getElementById(hashId) : null;
            const scroller = getDocsScroller();
            if (hashTarget) {
                hashTarget.scrollIntoView();
            } else if (scroller) {
                scroller.scrollTop = 0;
            } else {
                window.scrollTo(0, 0);
            }
        };

        if ('startViewTransition' in document) {
            document.startViewTransition(apply);
        } else {
            apply();
        }
    } catch {
        window.location.href = target.href;
    }
}

function prefetchDocsPage(link) {
    if (!(link instanceof HTMLAnchorElement) || link.target === '_blank') {
        return;
    }

    const url = new URL(link.href, window.location.href);
    if (!isDocsPageUrl(url)) {
        return;
    }

    const key = url.pathname + url.search;
    if (key === window.location.pathname + window.location.search || docsPrefetchedPages.has(key)) {
        return;
    }

    const request = fetch(url.href, {
        headers: { Accept: 'text/html' },
        credentials: 'same-origin',
    })
        .then((response) => (response.ok ? response.text() : ''))
        .catch(() => '');

    docsPrefetchedPages.set(key, request);
    window.setTimeout(() => docsPrefetchedPages.delete(key), 30000);
}

function setupDocsNavigation() {
    if (docsNavigationBound || !document.querySelector('[data-docs-root]')) {
        return;
    }

    docsNavigationBound = true;

    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const link = target.closest('a[href]');
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        if ((link.target && link.target !== '_self') || link.hasAttribute('download')) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        if (!isDocsPageUrl(url)) {
            return;
        }

        if (url.pathname === window.location.pathname && url.search === window.location.search) {
            return;
        }

        event.preventDefault();
        loadDocsPage(url);
    });

    document.addEventListener('pointerover', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const link = target.closest('a[href]');
        if (link instanceof HTMLAnchorElement) {
            prefetchDocsPage(link);
        }
    });

    window.addEventListener('popstate', () => {
        if (!document.querySelector('[data-docs-root]')) {
            return;
        }

        const url = new URL(window.location.href);
        if (isDocsPageUrl(url)) {
            loadDocsPage(url, false);
        }
    });
}

setupDocsArticle();
setupDocsSearch();
setupDocsNavigation();
