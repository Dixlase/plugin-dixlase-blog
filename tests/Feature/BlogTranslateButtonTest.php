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

use App\Enums\ContentEditorType;
use App\Enums\ContentStatus;
use App\Enums\MemberRole;
use App\Contracts\PluginIntegration\TranslationUiProviderInterface;
use App\Http\Middleware\CheckInstallationReady;
use App\Models\Member;
use App\Services\Plugin\PluginServiceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Plugins\DixlaseBlog\App\Models\BlogPost;
use Tests\TestCase;

/**
 * The post edit screen shows core's translate button when an extension
 * offers to translate posts through core's translation UI seam, and still
 * renders when none does (#144).
 */
class BlogTranslateButtonTest extends TestCase
{
    use RefreshDatabase;

    private const TRANSLATE_URL = 'https://example.test/translations/dixlase-blog:post';

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => base_path('plugins/DixlaseBlog/database/migrations'),
            '--realpath' => true,
        ]);

        $this->app['translator']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/lang'));
        $this->app['view']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/resources/views'));

        // AppServiceProvider registers these after a database query, which
        // fails while the test app boots before migrating; core's own admin
        // tests register them the same way.
        $this->app['view']->addNamespace('admin', resource_path('views/'.config('themes.admin_theme', 'admin')));
        $this->app['view']->addNamespace('components', resource_path('views/components'));
        $this->app['view']->addNamespace('layouts', resource_path('views/layouts'));

        // The edit screen links to the public post, so the front routes too.
        Route::middleware('web')->group(base_path('plugins/DixlaseBlog/routes/web.php'));
        Route::middleware('plugin')->prefix('admin-custom')->group(base_path('plugins/DixlaseBlog/routes/admin.php'));
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();

        // CI has no INSTALLED flag, and this global middleware would send
        // every request to the installer.
        $this->withoutMiddleware(CheckInstallationReady::class);

        $this->actingAs(Member::factory()->create(['role' => MemberRole::ADMIN, 'status' => 1]));
    }

    public function test_the_edit_screen_shows_the_translate_button(): void
    {
        $this->registerTranslationProvider();
        $post = $this->makePost('ja');

        $this->get(route('dixlase-blog::admin.blog.edit', ['post' => $post->id]))
            ->assertOk()
            ->assertSee('href="'.self::TRANSLATE_URL.'/'.$post->id.'"', false)
            ->assertSee(__('dixlase-blog::admin.post_form.language_section'));
    }

    public function test_the_edit_screen_renders_without_a_translation_provider(): void
    {
        $post = $this->makePost('en');

        $this->get(route('dixlase-blog::admin.blog.edit', ['post' => $post->id]))
            ->assertOk()
            ->assertDontSee(self::TRANSLATE_URL, false)
            ->assertDontSee('dixlase-blog.post.language', false);
    }

    public function test_a_provider_that_does_not_translate_posts_shows_no_button(): void
    {
        $this->registerTranslationProvider(type: 'another-plugin:item');
        $post = $this->makePost('en');

        $this->get(route('dixlase-blog::admin.blog.edit', ['post' => $post->id]))
            ->assertOk()
            ->assertDontSee(self::TRANSLATE_URL, false)
            ->assertDontSee('dixlase-blog.post.language', false);
    }

    public function test_the_language_section_names_the_language_in_the_admin_language(): void
    {
        // The language has its own section, shown with the translate button.
        $this->registerTranslationProvider();
        $member = auth()->user();
        $member->forceFill(['locale' => 'ja'])->save();
        $post = $this->makePost('ja');

        $this->get(route('dixlase-blog::admin.blog.edit', ['post' => $post->id]))
            ->assertOk()
            ->assertSee('日本語')
            ->assertDontSee('Japanese');
    }

    /**
     * Offer to translate one content type, registered the way an
     * extension's ServiceProvider registers a capability with core.
     */
    private function registerTranslationProvider(string $type = 'dixlase-blog:post'): void
    {
        $this->app->instance('test.translation-ui', new class($type, self::TRANSLATE_URL) implements TranslationUiProviderInterface
        {
            public function __construct(private string $type, private string $url) {}

            public function getPluginSlug(): string
            {
                return 'demo-translations';
            }

            public function isCapabilityAvailable(): bool
            {
                return true;
            }

            public function getTranslationEditUrl(string $type, int|string $id): ?string
            {
                return $type === $this->type ? $this->url.'/'.$id : null;
            }
        });
        $this->app->tag(['test.translation-ui'], PluginServiceResolver::CAPABILITY_TAG);
    }

    private function makePost(string $lang): BlogPost
    {
        return BlogPost::create([
            'title' => 'Hello',
            'slug' => 'hello',
            'content' => 'Body',
            'editor_type' => ContentEditorType::MARKDOWN,
            'status' => ContentStatus::DRAFT,
            'lang' => $lang,
        ]);
    }
}
