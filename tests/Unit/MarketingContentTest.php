<?php

namespace Tests\Unit;

use App\Support\MarketingContent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MarketingContentTest extends TestCase
{
    #[Test]
    public function docs_navigation_entries_have_unique_slugs_and_seo_metadata(): void
    {
        $nav = MarketingContent::docsNav();
        $seo = MarketingContent::docsSeo();

        $this->assertNotEmpty($nav);
        $this->assertSame(count($nav), count(array_unique(array_column($nav, 'slug'))));

        foreach ($nav as $item) {
            $this->assertNotEmpty($item['slug']);
            $this->assertNotEmpty($item['title']);
            $this->assertNotEmpty($item['group']);
            $this->assertArrayHasKey($item['slug'], $seo);
            $this->assertNotEmpty($seo[$item['slug']]['title']);
            $this->assertNotEmpty($seo[$item['slug']]['description']);
        }
    }

    #[Test]
    public function legal_pages_match_their_navigation_entries(): void
    {
        $nav = MarketingContent::legalNav();
        $seo = MarketingContent::legalSeo();

        $this->assertSame(['privacy', 'terms', 'cookies'], array_column($nav, 'slug'));

        foreach ($nav as $item) {
            $this->assertArrayHasKey($item['slug'], $seo);
            $this->assertSame($item['title'], $seo[$item['slug']]['title']);
            $this->assertNotEmpty($seo[$item['slug']]['meta_title']);
            $this->assertNotEmpty($seo[$item['slug']]['description']);
        }
    }
}
