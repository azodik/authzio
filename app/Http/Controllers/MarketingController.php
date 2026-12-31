<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use App\Support\MarketingContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MarketingController extends Controller
{
    public function home(): View
    {
        $base = rtrim((string) config('marketing.url'), '/');

        return view('marketing.home', [
            'softwareSchema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        '@id' => $base.'/#organization',
                        'name' => config('marketing.organization'),
                        'url' => config('marketing.organization_url'),
                        'logo' => [
                            '@type' => 'ImageObject',
                            'url' => $base.'/images/logo-mark.png',
                        ],
                        'sameAs' => array_values(array_filter([
                            config('marketing.github'),
                            config('marketing.organization_url'),
                            config('marketing.linkedin'),
                            config('marketing.instagram'),
                        ])),
                    ],
                    [
                        '@type' => 'WebSite',
                        '@id' => $base.'/#website',
                        'url' => $base.'/',
                        'name' => config('marketing.brand'),
                        'description' => config('marketing.tagline'),
                        'publisher' => ['@id' => $base.'/#organization'],
                        'inLanguage' => 'en-US',
                    ],
                    [
                        '@type' => 'SoftwareApplication',
                        '@id' => $base.'/#software',
                        'name' => 'Authzio',
                        'applicationCategory' => 'SecurityApplication',
                        'applicationSubCategory' => 'Identity and Access Management',
                        'operatingSystem' => 'Any',
                        'description' => 'Open-source identity and access management focused on people and the apps they use — OAuth 2.1, OpenID Connect, organizations, passkeys, MFA, and RBAC. Self-host or use Authzio Cloud.',
                        'url' => $base.'/',
                        'downloadUrl' => config('marketing.github'),
                        'offers' => [
                            '@type' => 'Offer',
                            'price' => '0',
                            'priceCurrency' => 'USD',
                            'description' => 'Free to self-host. Authzio Cloud billed by MAU.',
                            'url' => $base.'/pricing',
                        ],
                        'creator' => ['@id' => $base.'/#organization'],
                        'codeRepository' => config('marketing.github'),
                        'license' => 'https://opensource.org/licenses/MIT',
                        'image' => $base.config('marketing.og_image'),
                        'screenshot' => $base.'/images/screenshots/console-overview.png',
                        'featureList' => [
                            'OAuth 2.1 and OpenID Connect',
                            'Hosted login, passkeys, and MFA',
                            'Enterprise SSO and organization RBAC',
                            'API request tracing and usage billing',
                            'End-user lifecycle automation',
                            'Self-host or managed Authzio Cloud',
                        ],
                        'keywords' => implode(', ', config('marketing.keywords', [])),
                    ],
                    [
                        '@type' => 'FAQPage',
                        '@id' => $base.'/#faq',
                        'mainEntity' => [
                            [
                                '@type' => 'Question',
                                'name' => 'Is self-hosting free?',
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => 'Yes. Self-hosting is free forever under MIT. Set AUTHZIO_BILLING_ENABLED=false when you run your own infrastructure. Authzio Cloud is optional and billed by monthly active users (MAU).',
                                ],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'Does Authzio support OAuth 2.1 and OpenID Connect?',
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => 'Yes. Authzio provides OAuth 2.1 and OpenID Connect for applications, including discovery endpoints, clients, PKCE, and hosted login.',
                                ],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'Is Authzio an Auth0 or Keycloak alternative?',
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => 'Authzio is an open-source identity provider you can self-host or run as managed Authzio Cloud — built for teams that want OIDC and access control without a proprietary black box.',
                                ],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'What is an MAU on Authzio Cloud?',
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => 'A monthly active user is a distinct person with a qualifying auth event in the calendar month (console login, end-user authenticate, or token issued), deduped per user per day.',
                                ],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'Will I know before I hit my MAU limit?',
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => 'Yes. Owners and admins get emails at 80%, 90%, and 100% of the MAU limit — once each per calendar month by default. Application and platform email quotas use the same thresholds.',
                                ],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => 'Can I try Authzio before installing?',
                                'acceptedAnswer' => [
                                    '@type' => 'Answer',
                                    'text' => 'Yes. Use the shared read-only demo console at '.$base.'/demo to explore organizations, applications, and OIDC settings — no install required.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function pricing(): View
    {
        $base = rtrim((string) config('marketing.url'), '/');

        return view('marketing.pricing', [
            'plans' => $this->pricingPlans(),
            'productSchema' => [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => 'Authzio Cloud',
                'description' => 'Managed Authzio identity platform billed monthly by MAU. Self-host remains free.',
                'brand' => [
                    '@type' => 'Brand',
                    'name' => 'Authzio',
                ],
                'url' => $base.'/pricing',
                'offers' => [
                    [
                        '@type' => 'Offer',
                        'name' => 'Self-hosted',
                        'price' => '0',
                        'priceCurrency' => 'USD',
                        'description' => 'Run Authzio on your infrastructure at no cost.',
                    ],
                    [
                        '@type' => 'Offer',
                        'name' => 'Authzio Cloud Free',
                        'price' => '0',
                        'priceCurrency' => 'USD',
                        'description' => '1,000 MAU · 1 application · managed JWKS.',
                    ],
                    [
                        '@type' => 'Offer',
                        'name' => 'Authzio Cloud Starter',
                        'price' => '5',
                        'priceCurrency' => 'USD',
                        'description' => '5,000 MAU · 5 apps · custom domains · BYO email.',
                    ],
                    [
                        '@type' => 'Offer',
                        'name' => 'Authzio Cloud Growth',
                        'price' => '20',
                        'priceCurrency' => 'USD',
                        'description' => '50,000 MAU · unlimited apps · OIDC enterprise SSO.',
                    ],
                    [
                        '@type' => 'Offer',
                        'name' => 'Authzio Cloud Scale',
                        'price' => '99',
                        'priceCurrency' => 'USD',
                        'description' => '250,000 MAU · custom JWKS · onboarding / SLA options.',
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return list<array{slug: string, name: string, description: string, price: string, suffix: string, mau_limit: int, features: list<string>, is_self_serve: bool, popular: bool}>
     */
    private function pricingPlans(): array
    {
        try {
            $plans = BillingPlan::query()
                ->where('is_public', true)
                ->orderBy('sort_order')
                ->get();
        } catch (\Throwable) {
            $plans = collect();
        }

        if ($plans->isEmpty()) {
            return [
                [
                    'slug' => 'free',
                    'name' => 'Free',
                    'description' => 'For evaluation and small projects.',
                    'price' => '$0',
                    'suffix' => '',
                    'mau_limit' => 1_000,
                    'features' => ['1,000 MAU', '1 application', 'Managed OIDC JWKS (auto-generated)', 'Authzio subdomain only'],
                    'is_self_serve' => true,
                    'popular' => false,
                ],
                [
                    'slug' => 'starter',
                    'name' => 'Starter',
                    'description' => 'Ship production login with custom domains and branded email.',
                    'price' => '$5',
                    'suffix' => '/mo',
                    'mau_limit' => 5_000,
                    'features' => ['5,000 MAU', '5 applications', 'Custom domains', 'Email customization + BYO email'],
                    'is_self_serve' => true,
                    'popular' => false,
                ],
                [
                    'slug' => 'growth',
                    'name' => 'Growth',
                    'description' => 'Higher MAU ceilings and enterprise OIDC SSO for multi-product teams.',
                    'price' => '$20',
                    'suffix' => '/mo',
                    'mau_limit' => 50_000,
                    'features' => ['50,000 MAU', 'Unlimited applications', 'Everything in Starter', 'Usage analytics', 'OIDC enterprise SSO'],
                    'is_self_serve' => true,
                    'popular' => true,
                ],
                [
                    'slug' => 'scale',
                    'name' => 'Scale',
                    'description' => 'Large tenants with custom signing keys and onboarding.',
                    'price' => '$99',
                    'suffix' => '/mo',
                    'mau_limit' => 250_000,
                    'features' => ['250,000 MAU', 'Everything in Growth', 'Import custom JWKS / signing keys', 'Dedicated onboarding', 'SLA options'],
                    'is_self_serve' => true,
                    'popular' => false,
                ],
                [
                    'slug' => 'enterprise',
                    'name' => 'Enterprise',
                    'description' => 'Custom MAU, contracts, and support.',
                    'price' => 'Custom',
                    'suffix' => '',
                    'mau_limit' => 1_000_000,
                    'features' => ['Custom MAU', 'Bring-your-own JWKS', 'SAML / OIDC federation', 'Contact sales'],
                    'is_self_serve' => false,
                    'popular' => false,
                ],
            ];
        }

        $result = [];
        foreach ($plans as $plan) {
            $dollars = $plan->price_cents_monthly / 100;
            $amount = number_format($dollars, 2, '.', '');
            $amount = rtrim(rtrim($amount, '0'), '.');
            $custom = $plan->slug === 'enterprise' || ! $plan->is_self_serve;
            $features = is_array($plan->features) ? $plan->features : [];

            $result[] = [
                'slug' => $plan->slug,
                'name' => $plan->name,
                'description' => (string) $plan->description,
                'price' => $custom ? 'Custom' : '$'.$amount,
                'suffix' => $custom || $plan->price_cents_monthly === 0 ? '' : '/mo',
                'mau_limit' => (int) $plan->mau_limit,
                'features' => array_values(array_filter($features, 'is_string')),
                'is_self_serve' => (bool) $plan->is_self_serve,
                'popular' => $plan->slug === 'growth',
            ];
        }

        return $result;
    }

    public function demo(): View
    {
        return view('marketing.demo', [
            'demoEmail' => 'demo@authzio.com',
            'demoPassword' => 'AuthzioDemo2026!',
        ]);
    }

    public function privacy(): View
    {
        return $this->legal('privacy');
    }

    public function terms(): View
    {
        return $this->legal('terms');
    }

    public function cookies(): View
    {
        return $this->legal('cookies');
    }

    private function legal(string $slug): View
    {
        $seo = MarketingContent::legalSeo()[$slug] ?? null;
        if ($seo === null) {
            throw new NotFoundHttpException;
        }

        return view('marketing.legal.'.$slug, [
            'legalNav' => MarketingContent::legalNav(),
            'legalSlug' => $slug,
            'legalTitle' => $seo['title'],
            'legalMetaTitle' => $seo['meta_title'],
            'legalMetaDescription' => $seo['description'],
            'legalCanonical' => route($slug),
            'legalUpdated' => 'July 29, 2026',
        ]);
    }

    public function docsSearch(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['query' => $query, 'results' => []]);
        }

        $terms = array_values(array_filter(
            preg_split('/\s+/', mb_strtolower($query)) ?: [],
            static fn (string $term): bool => $term !== '',
        ));
        $nav = MarketingContent::docsNav();
        $seo = MarketingContent::docsSeo();
        $results = [];

        foreach ($nav as $item) {
            $slug = $item['slug'];
            $title = $item['title'];
            $description = $seo[$slug]['description'] ?? '';
            $body = '';
            $viewPath = resource_path('views/marketing/docs/'.($slug === 'index' ? 'index' : $slug).'.blade.php');

            if (is_file($viewPath)) {
                $body = $this->plainDocText((string) file_get_contents($viewPath));
            }

            $titleLower = mb_strtolower($title.' '.$item['group']);
            $bodyLower = mb_strtolower($description.' '.$body);
            $score = 0;
            $allMatched = true;

            foreach ($terms as $term) {
                $titleHits = substr_count($titleLower, $term);
                $bodyHits = substr_count($bodyLower, $term);
                if ($titleHits === 0 && $bodyHits === 0) {
                    $allMatched = false;
                    break;
                }
                $score += $titleHits * 8 + min($bodyHits, 5);
            }

            if (! $allMatched) {
                continue;
            }

            $snippetSource = $description !== '' ? $description : $body;
            $results[] = [
                'slug' => $slug,
                'title' => $title,
                'group' => $item['group'],
                'description' => $description,
                'snippet' => Str::limit($snippetSource, 150),
                'url' => $slug === 'index' ? route('docs') : route('docs', ['page' => $slug]),
                'score' => $score,
            ];
        }

        usort($results, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $results = array_map(
            static function (array $result): array {
                unset($result['score']);

                return $result;
            },
            array_slice($results, 0, 8),
        );

        return response()->json([
            'query' => $query,
            'results' => $results,
        ])->header('Cache-Control', 'public, max-age=60');
    }

    private function plainDocText(string $source): string
    {
        $text = preg_replace('/@[a-zA-Z]+[^\n]*/', ' ', $source) ?? '';
        $text = preg_replace('/\{\{.*?\}\}/s', ' ', $text) ?? '';
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    public function docs(?string $page = null): View
    {
        $slug = $page === null || $page === '' ? 'index' : $page;
        $nav = MarketingContent::docsNav();
        $allowed = array_column($nav, 'slug');

        if (! in_array($slug, $allowed, true)) {
            throw new NotFoundHttpException;
        }

        $view = $slug === 'index' ? 'marketing.docs.index' : 'marketing.docs.'.$slug;

        if (! view()->exists($view)) {
            throw new NotFoundHttpException;
        }

        $current = collect($nav)->firstWhere('slug', $slug);
        $seo = MarketingContent::docsSeo()[$slug] ?? [
            'title' => ($current['title'] ?? 'Documentation').' — Authzio Docs',
            'description' => 'Authzio documentation for open-source identity, OAuth 2.1, and OpenID Connect.',
        ];

        $canonical = $slug === 'index'
            ? route('docs')
            : route('docs', ['page' => $slug]);

        $base = rtrim((string) config('marketing.url'), '/');
        $breadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => $base.'/',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Docs',
                    'item' => $base.'/docs',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $current['title'] ?? 'Documentation',
                    'item' => $canonical,
                ],
            ],
        ];

        return view($view, [
            'docsNav' => $nav,
            'docsSlug' => $slug,
            'docsTitle' => $current['title'] ?? 'Documentation',
            'docsMetaTitle' => $seo['title'],
            'docsMetaDescription' => $seo['description'],
            'docsCanonical' => $canonical,
            'docsBreadcrumbSchema' => $breadcrumb,
        ]);
    }
}
