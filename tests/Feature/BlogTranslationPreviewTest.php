<?php

/**
 * This file is part of Dixlase Blog.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase Blog is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3 or later, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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
use Plugins\DixlaseBlog\App\Http\Controllers\Front\DixlaseBlogFeedController;
use Plugins\DixlaseBlog\App\Http\Controllers\Front\DixlaseBlogFrontController;
use Plugins\DixlaseBlog\App\Models\BlogPost;
use Plugins\DixlaseBlog\Tests\Support\FakeTranslationResolver;
use Tests\TestCase;

/**
 * The translation editor's "Preview" button posts the editor's field
 * values for a non-source locale; the page is rendered in that locale
 * with those values standing in for the stored translation. Nothing is
 * written.
 */
class BlogTranslationPreviewTest extends TestCase
{
    use RefreshDatabase;

    private string $layoutDirectory;

    private FakeTranslationResolver $translations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => base_path('plugins/DixlaseBlog/database/migrations'),
            '--realpath' => true,
        ]);

        $this->app['translator']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/lang'));
        $this->app['view']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/resources/views'));

        $this->layoutDirectory = storage_path('framework/testing/blog-layout-'.uniqid());
        File::ensureDirectoryExists($this->layoutDirectory.'/layouts');
        File::put(
            $this->layoutDirectory.'/layouts/app.blade.php',
            "<html><title>@yield('title')</title><body>@yield('content')</body></html>",
        );
        $this->app['view']->replaceNamespace('themes', [$this->layoutDirectory]);

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            CheckMaintenanceMode::class,
        ]);

        Route::middleware('web')->name('dixlase-blog::front.')->group(function () {
            Route::get('/blog', [DixlaseBlogFrontController::class, 'index'])->name('index');
            Route::get('/blog/feed.xml', [DixlaseBlogFeedController::class, 'feed'])->name('feed');
            Route::get('/blog/category/{slug}', [DixlaseBlogFrontController::class, 'category'])->name('category');
            Route::get('/blog/tag/{slug}', [DixlaseBlogFrontController::class, 'tag'])->name('tag');
            Route::get('/blog/{slug}', [DixlaseBlogFrontController::class, 'show'])->name('show');
        });
        Route::middleware('web')->prefix('admin-custom')->post('/blog/translation-preview', [DixlaseBlogFrontController::class, 'translationPreview'])
            ->name('dixlase-blog::admin.blog.translationPreview');
        Route::middleware('web')->prefix('admin-custom')->get('/blog/create', fn () => '')->name('dixlase-blog::admin.blog.create');
        Route::middleware('web')->prefix('admin-custom')->get('/blog/{post}/edit', fn () => '')->name('dixlase-blog::admin.blog.edit');
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();

        $this->translations = new FakeTranslationResolver();
        $this->app->instance(TranslationResolver::class, $this->translations);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->layoutDirectory);

        parent::tearDown();
    }

    public function test_the_submitted_fields_stand_in_for_the_stored_translation(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');
        $post = $this->storedPost(title: 'Stored title', content: 'Stored source body');
        $this->translations->store($post, 'title', 'Saved JA title', 'ja');
        $this->translations->store($post, 'content', 'Saved JA body', 'ja');

        $this->post('/admin-custom/blog/translation-preview', [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => $post->id,
            'fields' => [
                'title' => 'Draft JA title',
                'content' => 'Draft **JA** body',
            ],
        ])
            ->assertOk()
            ->assertSee('Draft JA title')
            ->assertSee('<strong>JA</strong>', false)
            ->assertDontSee('Saved JA title')
            ->assertDontSee('Saved JA body')
            ->assertDontSee('Stored title')
            ->assertDontSee('Stored source body')
            ->assertSee('dixlase-blog-preview-banner', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_fields_not_submitted_fall_back_to_the_stored_translation(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');
        $post = $this->storedPost(title: 'Stored title', content: 'Stored source body');
        $this->translations->store($post, 'title', 'Saved JA title', 'ja');
        $this->translations->store($post, 'content', 'Saved JA body', 'ja');

        $this->post('/admin-custom/blog/translation-preview', [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => $post->id,
            'fields' => [
                'title' => 'Draft JA title',
            ],
        ])
            ->assertOk()
            ->assertSee('Draft JA title')
            ->assertSee('Saved JA body')
            ->assertDontSee('Stored source body');
    }

    public function test_nothing_is_written_to_the_stored_translation(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');
        $post = $this->storedPost(title: 'Stored title', content: 'Stored source body');
        $this->translations->store($post, 'title', 'Saved JA title', 'ja');

        $this->post('/admin-custom/blog/translation-preview', [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => $post->id,
            'fields' => ['title' => 'Draft JA title'],
        ])->assertOk();

        $this->assertSame('Saved JA title', $this->translations->resolve($post->fresh(), 'title', 'ja'));
    }

    public function test_the_other_locale_is_not_touched(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');
        $post = $this->storedPost(title: 'Stored title', content: 'Stored source body');
        $this->translations->store($post, 'title', 'Saved FR title', 'fr');

        $this->post('/admin-custom/blog/translation-preview', [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => $post->id,
            'fields' => ['title' => 'Draft JA title'],
        ])->assertOk();

        $this->assertSame('Saved FR title', $this->translations->resolve($post->fresh(), 'title', 'fr'));
    }

    public function test_an_unknown_post_is_not_found(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');

        $this->post('/admin-custom/blog/translation-preview', [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => 999999,
            'fields' => ['title' => 'Draft'],
        ])->assertNotFound();
    }

    public function test_only_dixlase_blog_post_is_accepted(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');
        $post = $this->storedPost();

        $this->postJson('/admin-custom/blog/translation-preview', [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:category',
            'translatable_id' => $post->id,
            'fields' => ['title' => 'Draft'],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('translatable_type');
    }

    public function test_an_unsupported_locale_is_rejected(): void
    {
        $this->actingAs($this->member(MemberRole::EDITOR), 'member');
        $post = $this->storedPost();

        $this->postJson('/admin-custom/blog/translation-preview', [
            'locale' => 'xx',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => $post->id,
            'fields' => ['title' => 'Draft'],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('locale');
    }

    public function test_the_preview_is_hidden_from_visitors_and_contributors(): void
    {
        $post = $this->storedPost();
        $form = [
            'locale' => 'ja',
            'translatable_type' => 'dixlase-blog:post',
            'translatable_id' => $post->id,
            'fields' => ['title' => 'Draft'],
        ];

        $this->post('/admin-custom/blog/translation-preview', $form)->assertNotFound();

        $this->actingAs($this->member(MemberRole::CONTRIBUTOR), 'member');
        $this->post('/admin-custom/blog/translation-preview', $form)->assertNotFound();
    }

    private function storedPost(string $title = 'Stored title', string $content = 'Stored source body'): BlogPost
    {
        return BlogPost::create([
            'title' => $title,
            'slug' => 'stored-'.uniqid(),
            'content' => $content,
            'editor_type' => ContentEditorType::MARKDOWN,
            'status' => ContentStatus::DRAFT,
            'lang' => 'en',
        ]);
    }

    private function member(MemberRole $role): Member
    {
        return Member::factory()->create(['role' => $role, 'status' => 1]);
    }
}
