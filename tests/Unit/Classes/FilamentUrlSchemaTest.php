<?php

declare(strict_types=1);

namespace Zoker\FilamentStaticPages\Tests\Unit\Classes;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Zoker\FilamentMultisite\Facades\SiteManager;
use Zoker\FilamentMultisite\Models\Site;
use Zoker\FilamentStaticPages\Classes\FilamentUrlSchema;
use Zoker\FilamentStaticPages\Models\Page;
use Zoker\FilamentStaticPages\Tests\TestCase;

class FilamentUrlSchemaTest extends TestCase
{
    /**
     * filament-multisite validates each language of a menu with the current site switched to a site of
     * that language: options built with the schema would hold the pages of the first site only.
     */
    public function test_the_page_options_are_those_of_the_site_current_when_they_are_read(): void
    {
        $en = Site::factory()->create(['is_active' => true, 'prefix' => null, 'locale' => 'en', 'is_default' => true]);
        $ru = Site::factory()->create(['is_active' => true, 'prefix' => 'ru', 'locale' => 'ru']);
        $this->pageOn($en, 'about');
        $this->pageOn($ru, 'o-nas');

        SiteManager::setCurrentSite($en);
        $select = $this->pageSelect();

        $this->assertSame(['about'], array_keys($select->getOptions()));

        SiteManager::setCurrentSite($ru);

        $this->assertSame(['o-nas'], array_keys($select->getOptions()));
    }

    private function pageSelect(): Select
    {
        /** @var Block $block */
        $block = collect(FilamentUrlSchema::getSchema())->first(fn (Block $block): bool => $block->getName() === 'fsp');

        /** @var Select */
        return collect($block->getDefaultChildComponents())->sole();
    }

    private function pageOn(Site $site, string $url): void
    {
        $page = new Page(['name' => $url, 'url' => $url, 'layout' => 'app', 'published' => true]);
        $page->setSite($site);
        $page->save();
    }
}
