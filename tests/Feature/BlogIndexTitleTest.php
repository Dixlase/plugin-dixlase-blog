<?php

/**
 * This file is part of Dixlase Blog.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase Blog is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */


declare(strict_types=1);

namespace Plugins\DixlaseBlog\Tests\Feature;

use App\Contracts\TranslationResolver;
use App\Enums\ContentEditorType;
use App\Enums\ContentStatus;
use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMaintenanceMode;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Plugins\DixlaseBlog\App\Models\BlogPost;
use Plugins\DixlaseBlog\App\Support\BlogSettings;
use Plugins\DixlaseBlog\Tests\Support\FakeTranslationResolver;
use Tests\TestCase;

/**
 * The blog index's name (index_title, #305): empty is the translated
 * default, and a name set for the site replaces it wherever the blog
 * names its index.
 */
class BlogIndexTitleTest extends TestCase
{
    use RefreshDatabase;

    private string $layoutDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => base_path('plugins/DixlaseBlog/database/migrations'),
            '--realpath' => true,
        ]);

        $this->app['translator']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/lang'));
        $this->app['view']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/resources/views'));
        $this->app->instance(TranslationResolver::class, new FakeTranslationResolver());
        $this->app->singleton(BlogSettings::class);
        app()->setLocale('en');

        $this->layoutDirectory = storage_path('framework/testing/blog-layout-'.uniqid());
        File::ensureDirectoryExists($this->layoutDirectory.'/layouts');
        File::put($this->layoutDirectory.'/layouts/app.blade.php', "<html><head><title>@yield('title')</title>@stack('head')</head><body>@yield('content')</body></html>");
        $this->app['view']->replaceNamespace('themes', [$this->layoutDirectory]);

        Route::middleware('web')->group(base_path('plugins/DixlaseBlog/routes/web.php'));
        Route::middleware('plugin')->prefix('admin-custom')->group(base_path('plugins/DixlaseBlog/routes/admin.php'));
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            CheckMaintenanceMode::class,
        ]);

        BlogPost::create([
            'title' => 'Hello',
            'slug' => 'hello',
            'content' => 'Body',
            'editor_type' => ContentEditorType::MARKDOWN,
            'status' => ContentStatus::PUBLISHED,
            'lang' => 'en',
            'published_at' => now()->subDay(),
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->layoutDirectory);

        parent::tearDown();
    }

    public function test_unset_it_is_the_translated_default(): void
    {
        $this->assertSame('Blog', app(BlogSettings::class)->indexTitle());

        app()->setLocale('ja');
        $this->assertSame('ブログ', app(BlogSettings::class)->indexTitle());
    }

    public function test_a_blank_value_reads_as_the_default_and_a_long_one_is_cut(): void
    {
        app(BlogSettings::class)->save(['index_title' => '   ']);
        $this->assertSame('Blog', app(BlogSettings::class)->indexTitle());

        app(BlogSettings::class)->save(['index_title' => null]);
        $this->assertSame('Blog', app(BlogSettings::class)->indexTitle());

        app(BlogSettings::class)->save(['index_title' => '  News  ']);
        $this->assertSame('News', app(BlogSettings::class)->indexTitle());

        app(BlogSettings::class)->save(['index_title' => str_repeat('あ', BlogSettings::INDEX_TITLE_MAX + 5)]);
        $this->assertSame(str_repeat('あ', BlogSettings::INDEX_TITLE_MAX), app(BlogSettings::class)->indexTitle());
    }

    public function test_the_index_heading_title_and_breadcrumb_use_the_name(): void
    {
        app(BlogSettings::class)->save(['index_title' => 'News']);

        $index = $this->get('/blog')->assertOk();
        $index->assertSee('<title>News</title>', false);
        $index->assertSee('<h1 class="dixlase-blog-index__heading">News</h1>', false);

        $post = $this->get('/blog/hello')->assertOk();
        $this->assertContains('News', $this->crumbs($post));
        $this->assertNotContains('Blog', $this->crumbs($post));
    }

    public function test_the_search_and_the_feed_use_the_name(): void
    {
        app(BlogSettings::class)->save(['index_title' => 'News']);

        $this->get('/blog/search?q=Hello')->assertOk()->assertSee('Search News');

        $feed = $this->get('/blog/feed.xml')->assertOk();
        $feed->assertSee(config('app.name').' — News');
        $feed->assertSee('The latest posts in News from '.config('app.name').'.');
    }

    public function test_the_phrasings_take_the_name_in_japanese(): void
    {
        app()->setLocale('ja');

        $this->assertSame('ブログの一覧へ', __('dixlase-blog::front.shortcode.more', ['title' => app(BlogSettings::class)->indexTitle()]));
        $this->assertSame('お知らせ内を検索', __('dixlase-blog::front.search.label', ['title' => 'お知らせ']));
        $this->assertSame('お知らせのサイドバー', __('dixlase-blog::front.sidebar.label', ['title' => 'お知らせ']));
        $this->assertSame('サイト のお知らせ', __('dixlase-blog::front.feed_title', ['site' => 'サイト', 'title' => 'お知らせ']));
    }

    public function test_the_settings_screen_saves_and_clears_the_name(): void
    {
        $this->actingAs(Member::factory()->create(['role' => MemberRole::ADMIN, 'status' => 1]));

        $this->get(route('dixlase-blog::admin.blog.settings.listing'))->assertOk()->assertSee('name="index_title"', false);

        $this->put(route('dixlase-blog::admin.blog.settings.update'), ['index_title' => 'News'])->assertSessionHasNoErrors();
        app()->forgetInstance(BlogSettings::class);
        $this->assertSame('News', app(BlogSettings::class)->indexTitle());

        $this->put(route('dixlase-blog::admin.blog.settings.update'), ['index_title' => ''])->assertSessionHasNoErrors();
        app()->forgetInstance(BlogSettings::class);
        $this->assertSame('Blog', app(BlogSettings::class)->indexTitle());

        $this->put(route('dixlase-blog::admin.blog.settings.update'), ['index_title' => str_repeat('a', BlogSettings::INDEX_TITLE_MAX + 1)])
            ->assertSessionHasErrors('index_title');
    }

    /**
     * The breadcrumb labels of a page, in order.
     *
     * @return list<string>
     */
    private function crumbs(TestResponse $response): array
    {
        preg_match('/<nav[^>]*dixlase-blog-breadcrumbs[^>]*>(.*?)<\/nav>/s', (string) $response->getContent(), $nav);
        preg_match_all('/>([^<>]+)<\/(?:a|span)>/', $nav[1] ?? '', $labels);

        return array_map(fn (string $label) => trim(html_entity_decode($label)), $labels[1]);
    }
}
