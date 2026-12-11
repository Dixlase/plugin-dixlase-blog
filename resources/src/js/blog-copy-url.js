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
 */

/**
 * Alpine.js component for a "copy this URL" button: copies data-url to
 * the clipboard and shows a check mark for a moment (#274).
 *
 * The Clipboard API needs a secure context; outside one, a hidden
 * textarea and execCommand('copy') stand in for it.
 *
 * Usage:
 *   <button type="button" x-data="blogCopyUrl" data-url="https://..." @click="copy">
 *       <i x-show="!copied" class="fas fa-copy"></i>
 *       <i x-show="copied" x-cloak class="fas fa-check"></i>
 *   </button>
 */
export default function blogCopyUrl() {
    return {
        copied: false,
        _timer: null,

        async copy() {
            const url = this.$el.dataset.url || '';
            if (url === '') {
                return;
            }
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(url);
                } else {
                    this.copyWithTextarea(url);
                }
                this.flash();
            } catch (error) {
                console.warn('[DixlaseBlog] copying the URL failed', error);
            }
        },

        copyWithTextarea(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            const ok = document.execCommand('copy');
            textarea.remove();
            if (!ok) {
                throw new Error('execCommand("copy") was refused');
            }
        },

        flash() {
            this.copied = true;
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                this.copied = false;
            }, 2000);
        },

        destroy() {
            clearTimeout(this._timer);
        },
    };
}
