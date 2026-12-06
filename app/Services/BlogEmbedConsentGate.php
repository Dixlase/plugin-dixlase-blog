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

use App\Contracts\Cookie\ConsentStateProviderInterface;

/**
 * Wrap embeds that transmit to a third party before consent in the cookie
 * plugin's client placeholder convention, so they do not load until the
 * visitor allows the matching consent category.
 *
 * Two embeds are gated. The core YouTube embed (class `dls-embed-youtube`)
 * is deterministic markup. A raw, author-pasted X (Twitter) embed — the
 * official `<blockquote class="twitter-tweet">` plus the `widgets.js`
 * loader — is detected in the body too: each tweet is wrapped with a copy
 * of the loader carried inside its own template, and the standalone loader
 * is removed from the live body (requesting widgets.js is itself the
 * pre-consent transmission). Core's static X and GitHub link cards make no
 * request and are left alone; a tweet with no loader in the body is a
 * static quote and is also left untouched.
 *
 * The real markup is moved into a `<template data-dxlc-embed-content>`
 * inside a `[data-dxlc-embed="<category>"]` wrapper; a site-wide script
 * shipped by the cookie plugin activates it once consent is present, and
 * re-executes the loader for script-based embeds. See that plugin's
 * `docs/embeds.md` for the convention.
 *
 * This is a soft dependency on *a* consent provider, by the core contract
 * and a duck-typed `isBannerEnabled()` probe (the same one DixlaseSEO
 * uses); it never references the cookie plugin's own classes. When no
 * provider is active, or its banner is off, embeds are left untouched —
 * so a site without consent collection, or with the script absent, never
 * leaves an embed stranded in an un-activatable `<template>`.
 */
final class BlogEmbedConsentGate
{
    /** The consent category the YouTube embed is gated behind. */
    private const YOUTUBE_CATEGORY = 'embed_youtube';

    /** Shown in the placeholder as the destination of the transmission. */
    private const YOUTUBE_PROVIDER = 'Google LLC';

    /** The consent category a raw X (Twitter) embed is gated behind. */
    private const X_CATEGORY = 'embed_x';

    /** Shown in the placeholder as the destination of the transmission. */
    private const X_PROVIDER = 'X Corp.';

    /**
     * One pass over the rendered body. Alternation order is significant:
     *
     *  - `skip`    — a code/raw/template block (closed by the `tag` back
     *                reference) or an HTML comment, returned verbatim.
     *                `template` is here so an already-wrapped embed, and the
     *                loader copy inside it, are never matched again (idempotent).
     *                `script` is NOT here: it is handled below so the X loader
     *                can be recognised before the generic script rule.
     *  - `xscript` — X's widgets.js loader, on either host, protocol-relative
     *                or not, any quote style. Matched before `script`.
     *  - `script`  — any other `<script>`, returned verbatim as before.
     *  - `youtube` — the deterministic core YouTube embed block.
     *  - `tweet`   — an official X embed blockquote (`twitter-tweet` or
     *                `twitter-video` as a whole class token, either quote style).
     */
    private const PATTERN = '~'
        .'(?<skip><!--.*?-->|<(?<tag>pre|code|textarea|style|template)\b[^>]*>.*?</(?P=tag)\s*>)'
        .'|(?<xscript><script\b[^>]*\bsrc\s*=\s*["\']?(?:https?:)?//platform\.(?:twitter|x)\.com/widgets\.js[^>]*>\s*</script\s*>)'
        .'|(?<script><script\b[^>]*>.*?</script\s*>)'
        .'|(?<youtube><div\b[^>]*\bclass="[^"]*\bdls-embed-youtube\b[^"]*"[^>]*>.*?</div>)'
        .'|(?<tweet><blockquote\b[^>]*\bclass\s*=\s*(?:"[^"]*(?<![\w-])twitter-(?:tweet|video)(?![\w-])[^"]*"'
            .'|\'[^\']*(?<![\w-])twitter-(?:tweet|video)(?![\w-])[^\']*\')[^>]*>.*?</blockquote\s*>)'
        .'~is';

    public function wrap(string $html): string
    {
        if ($html === '') {
            return $html;
        }

        // Cheap pre-check: nothing to do when there is neither a YouTube
        // embed nor anything that could be an X embed.
        $hasYouTube = str_contains($html, 'dls-embed-youtube');
        $hasTwitter = stripos($html, 'twitter-') !== false;
        if (! $hasYouTube && ! $hasTwitter) {
            return $html;
        }

        // Nothing to do when no consent mechanism is gating.
        if (! $this->isGatingActive()) {
            return $html;
        }

        // First pass: decide whether to gate X. A tweet is only gated when the
        // body also carries X's widgets.js loader; a bare blockquote with no
        // loader is a static quote that transmits nothing, so it is left alone.
        $loader = null;
        $tweetCount = 0;
        preg_match_all(self::PATTERN, $html, $sets, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        foreach ($sets as $set) {
            if (($set['xscript'] ?? null) !== null) {
                $loader ??= $set['xscript'];
            } elseif (($set['tweet'] ?? null) !== null) {
                $tweetCount++;
            }
        }
        $gateX = $loader !== null && $tweetCount > 0;

        $result = preg_replace_callback(self::PATTERN, function (array $m) use ($gateX, $loader): string {
            // A skip region: return it verbatim.
            if (($m['skip'] ?? '') !== '') {
                return $m['skip'];
            }

            if (($m['youtube'] ?? '') !== '') {
                return $this->wrapEmbed($m['youtube'], self::YOUTUBE_CATEGORY, self::YOUTUBE_PROVIDER);
            }

            if ($gateX && ($m['tweet'] ?? '') !== '') {
                // Carry the author's own loader into each template so the
                // widget hydrates on activation (the cookie plugin's
                // runScripts() re-executes it). Each wrapper is self-contained,
                // which matters when several post bodies share one page.
                return $this->wrapEmbed($m['tweet'].$loader, self::X_CATEGORY, self::X_PROVIDER);
            }

            if ($gateX && ($m['xscript'] ?? '') !== '') {
                // Drop the standalone loader: requesting widgets.js is itself
                // the pre-consent transmission. A copy now lives inside each
                // tweet's template.
                return '';
            }

            // Any other region (other scripts, an ungated tweet or loader)
            // is returned verbatim.
            return $m[0];
        }, $html);

        // preg_replace_callback returns null only on an internal error (e.g.
        // backtrack limit); keep the original HTML rather than losing it.
        return $result ?? $html;
    }

    /**
     * Wrap one embed's markup in the cookie plugin's placeholder convention.
     */
    private function wrapEmbed(string $inner, string $category, string $provider): string
    {
        return '<div data-dxlc-embed="'.$category.'" data-dxlc-provider="'.e($provider).'">'
            .'<template data-dxlc-embed-content>'.$inner.'</template>'
            .'</div>';
    }

    /**
     * Whether a consent mechanism is present and actively gating. A soft
     * dependency: the core contract must be bound, and if the provider
     * exposes isBannerEnabled() it must not be false. References no plugin.
     */
    private function isGatingActive(): bool
    {
        if (! app()->bound(ConsentStateProviderInterface::class)) {
            return false;
        }

        $provider = app(ConsentStateProviderInterface::class);

        if (method_exists($provider, 'isBannerEnabled') && ! $provider->isBannerEnabled()) {
            return false;
        }

        return true;
    }
}
