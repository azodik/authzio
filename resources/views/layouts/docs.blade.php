@extends('layouts.marketing')

@section('title', $docsMetaTitle ?? (($docsTitle ?? 'Documentation').' — Authzio Docs'))
@section('meta_description', $docsMetaDescription ?? 'Authzio documentation: install, configure, authenticate users, OAuth 2.1, OpenID Connect, organizations, billing, and community support.')
@section('og_title', $docsMetaTitle ?? (($docsTitle ?? 'Documentation').' — Authzio Docs'))
@section('og_description', $docsMetaDescription ?? 'Authzio documentation for open-source identity, OAuth 2.1, and OpenID Connect.')
@section('canonical', $docsCanonical ?? url()->current())
@section('body_class', 'docs-page')

@push('head')
@if (! empty($docsBreadcrumbSchema))
<script type="application/ld+json">
{!! json_encode($docsBreadcrumbSchema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) !!}
</script>
@endif
@endpush

@section('content')
@php
    $groups = collect($docsNav)->groupBy('group');
    $navItems = collect($docsNav)->values();
    $currentIndex = $navItems->search(fn ($item) => $item['slug'] === $docsSlug);
    $previous = $currentIndex !== false && $currentIndex > 0 ? $navItems->get($currentIndex - 1) : null;
    $next = $currentIndex !== false && $currentIndex < $navItems->count() - 1 ? $navItems->get($currentIndex + 1) : null;
    $isIndex = $docsSlug === 'index';
    $docsVersion = \App\Support\BuildInfo::version();
@endphp

<div id="docs-root" data-docs-root>
    <header class="docs-header">
        <div class="docs-header-inner">
            <div class="flex min-w-0 items-center">
                <a href="{{ route('home') }}" class="docs-brand" aria-label="Authzio home">
                    <img src="{{ asset('images/logo.svg') }}" alt="" width="40" height="40">
                    <span>Authzio</span>
                </a>
                <span class="docs-brand-divider" aria-hidden="true">/</span>
                <a href="{{ route('docs') }}" class="docs-brand-section">Docs</a>

                <nav class="docs-header-nav" aria-label="Documentation sections">
                    <a
                        href="{{ route('docs') }}"
                        @class(['is-active' => $isIndex || $docsSlug === 'installation' || $docsSlug === 'configuration' || $docsSlug === 'docker'])
                    >Documentation</a>
                    <a
                        href="{{ route('docs', ['page' => 'quickstarts']) }}"
                        @class(['is-active' => $docsSlug === 'quickstarts'])
                    >Quickstarts</a>
                    <a
                        href="{{ route('docs', ['page' => 'api']) }}"
                        @class(['is-active' => $docsSlug === 'api'])
                    >API reference</a>
                </nav>
            </div>

            <div class="docs-header-actions">
                <span class="docs-version">v{{ $docsVersion }}</span>
                <button
                    type="button"
                    class="docs-icon-button"
                    data-docs-theme-toggle
                    aria-label="Toggle dark mode"
                    title="Toggle dark mode"
                >
                    <svg class="docs-theme-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>
                    </svg>
                    <svg class="docs-theme-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                    </svg>
                </button>
                <x-github-link class="docs-icon-button" icon-class="size-[1.05rem]" />
                <a href="{{ route('console') }}" class="docs-console-link">Console</a>
            </div>
        </div>
    </header>

    <div class="docs-body">
        <aside class="docs-sidebar" aria-label="Documentation navigation">
            <div class="docs-sidebar-scroll">
                <div class="docs-search-wrap">
                    <svg class="docs-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>
                    <input type="search" class="docs-search-input" placeholder="Search docs…" aria-label="Search documentation" autocomplete="off">
                    <kbd class="docs-search-kbd" aria-hidden="true">/</kbd>
                </div>
                <div class="docs-search-results hidden" data-docs-search-results></div>

                <nav class="docs-nav" data-docs-nav aria-label="Documentation">
                    @foreach ($groups as $group => $items)
                        <div class="docs-nav-group" data-docs-nav-group>
                            <p class="docs-nav-group-title">{{ $group }}</p>
                            <ul class="docs-nav-list">
                                @foreach ($items as $item)
                                    @php
                                        $href = $item['slug'] === 'index' ? route('docs') : route('docs', ['page' => $item['slug']]);
                                        $active = $docsSlug === $item['slug'];
                                    @endphp
                                    <li data-docs-nav-item data-search="{{ strtolower($item['title'].' '.$group) }}">
                                        <a href="{{ $href }}" @class(['is-active' => $active]) @if ($active) aria-current="page" @endif>
                                            <span>{{ $item['title'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                    <p class="docs-nav-empty hidden" data-docs-search-empty>No pages match that search.</p>
                </nav>

                <div class="docs-sidebar-footer">
                    <a href="https://github.com/azodik/authzio/issues/new/choose" rel="noopener">Raise an issue</a>
                    <a href="https://github.com/sponsors/azodik" rel="noopener">Sponsor Azodik</a>
                </div>
            </div>
        </aside>

        <div class="docs-content-area">
            <div class="docs-content-wrap">
                <details class="docs-mobile-nav mb-5 overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card lg:hidden" id="docs-mobile-nav">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-ink">
                        <span>Browse documentation</span>
                        <span class="text-lg leading-none text-ink-soft/50 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <div class="border-t border-mist p-4">
                        <div class="docs-search-wrap mb-4">
                            <svg class="docs-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                            </svg>
                            <input type="search" class="docs-search-input" placeholder="Search docs…" aria-label="Search documentation" autocomplete="off">
                        </div>
                        <div class="docs-search-results hidden" data-docs-search-results></div>
                        <nav class="docs-nav" data-docs-nav aria-label="Documentation mobile">
                            @foreach ($groups as $group => $items)
                                <div class="docs-nav-group" data-docs-nav-group>
                                    <p class="docs-nav-group-title">{{ $group }}</p>
                                    <ul class="docs-nav-list">
                                        @foreach ($items as $item)
                                            @php
                                                $href = $item['slug'] === 'index' ? route('docs') : route('docs', ['page' => $item['slug']]);
                                                $active = $docsSlug === $item['slug'];
                                            @endphp
                                            <li data-docs-nav-item data-search="{{ strtolower($item['title'].' '.$group) }}">
                                                <a href="{{ $href }}" @class(['is-active' => $active]) @if ($active) aria-current="page" @endif>
                                                    <span>{{ $item['title'] }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                            <p class="docs-nav-empty hidden" data-docs-search-empty>No pages match that search.</p>
                        </nav>
                    </div>
                </details>

                <details class="docs-mobile-toc mb-6 hidden overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card xl:hidden" data-docs-toc-wrap>
                    <summary class="cursor-pointer list-none px-4 py-3 text-sm font-semibold text-ink">On this page</summary>
                    <nav class="docs-toc border-t border-mist p-4" data-docs-toc aria-label="On this page mobile"></nav>
                </details>

                <div class="docs-breadcrumb">
                    <a href="{{ route('docs') }}">Docs</a>
                    @if (! $isIndex)
                        <span aria-hidden="true">/</span>
                        <span>{{ $docsTitle }}</span>
                    @endif
                </div>

                <article id="docs-article" @class(['docs-prose min-w-0', 'docs-index' => $isIndex])>
                    @yield('docs')
                </article>

                @if ($previous || $next)
                    <nav class="mt-12 grid gap-3 border-t border-mist pt-6 sm:grid-cols-2" aria-label="Documentation pagination">
                        @if ($previous)
                            @php $prevHref = $previous['slug'] === 'index' ? route('docs') : route('docs', ['page' => $previous['slug']]); @endphp
                            <a href="{{ $prevHref }}" class="docs-pagination-card">
                                <span class="docs-pagination-label">Previous</span>
                                <span class="docs-pagination-title">← {{ $previous['title'] }}</span>
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($next)
                            @php $nextHref = $next['slug'] === 'index' ? route('docs') : route('docs', ['page' => $next['slug']]); @endphp
                            <a href="{{ $nextHref }}" class="docs-pagination-card sm:text-right">
                                <span class="docs-pagination-label">Next</span>
                                <span class="docs-pagination-title">{{ $next['title'] }} →</span>
                            </a>
                        @endif
                    </nav>
                @endif
            </div>
        </div>

        <aside class="docs-toc-rail" aria-label="On this page">
            <div class="docs-toc-inner">
                <div class="hidden" data-docs-toc-wrap>
                    <p class="docs-toc-label">On this page</p>
                    <nav class="docs-toc mt-3" data-docs-toc aria-label="On this page"></nav>
                </div>
                <div class="docs-toc-help">
                    <p>Need a hand?</p>
                    <a href="https://github.com/azodik/authzio/issues" rel="noopener">GitHub Issues →</a>
                </div>
            </div>
        </aside>
    </div>

    <footer class="docs-footer">
        <div class="docs-footer-inner">
            <p>© {{ date('Y') }} Azodik Consulting Private Limited · MIT licensed</p>
            <nav class="docs-footer-links" aria-label="Legal">
                <a href="{{ route('privacy') }}">Privacy</a>
                <a href="{{ route('terms') }}">Terms</a>
                <a href="{{ route('cookies') }}">Cookies</a>
            </nav>
        </div>
    </footer>
</div>
@endsection
