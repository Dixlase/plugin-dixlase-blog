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

namespace Plugins\DixlaseBlog\App\Services;

use App\Services\Seo\ContentSeoMeta;
use Plugins\DixlaseBlog\App\Models\BlogPost;

/**
 * A post's SEO description and OGP image, stored by the SEO extension
 * through core's SeoMetaProviderInterface contract. Everything here is a
 * no-op when that extension is not enabled or has the blog's integration
 * switched off.
 *
 * The work is core's ContentSeoMeta (#285); this keeps the post-shaped
 * calls the controller, the model, the exporter and the importer use.
 */
final class BlogSeoMeta
{
    public function enabled(): bool
    {
        return $this->meta()->enabled();
    }

    /**
     * @return array{seoMetaEnabled: bool, seoMeta: \App\DTO\PluginIntegration\SeoMetaDTO|null, seoOgpMedia: mixed}
     */
    public function formData(BlogPost $post): array
    {
        return $this->meta()->formData($post->exists ? $post->id : null);
    }

    /**
     * Store the submitted seo_meta. A request without seo_meta (the SEO
     * section was not on the form) leaves the stored values alone.
     *
     * @param  array<string, mixed>  $validated
     */
    public function save(BlogPost $post, array $validated): void
    {
        $this->meta()->save($post->id, $validated);
    }

    public function description(BlogPost $post): ?string
    {
        return $this->meta()->description($post->id);
    }

    /**
     * Forget a post's SEO values, whether or not the integration is on
     * now, so nothing is left behind for a post that no longer exists.
     */
    public function delete(int $postId): void
    {
        $this->meta()->delete($postId);
    }

    private function meta(): ContentSeoMeta
    {
        return ContentSeoMeta::for(BlogPost::PLUGIN_SLUG);
    }
}
