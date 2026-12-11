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
 * Alpine.js component for the post's URL under the preview button (#276).
 * It follows the slug field as it is typed, so a new post, a draft or a
 * scheduled post can be checked and quoted before it is published.
 *
 * Data attributes:
 *   data-input-id     id of the slug field
 *   data-template     the post URL with data-placeholder in place of the slug
 *   data-placeholder  the stand-in slug inside data-template
 *   data-saved-slug   the slug as saved ("" for a new post)
 *   data-visible      "1" when the saved post is on the site now
 *   data-slug         the slug the page was rendered with
 *
 * An empty slug has no URL: the server makes one from the title when the
 * post is saved. The URL can be opened only while it is the visible
 * post's saved one; any other answers 404 until saved and published.
 */
export default function blogPostUrl() {
    return {
        // Declared here so they stay on this component; an undeclared
        // property lands on the outermost x-data (#203).
        slug: '',
        savedSlug: '',
        visible: false,
        template: '',
        placeholder: '',
        _input: null,
        _onInput: null,

        // Read once here: inside a getter, $el is whichever element is
        // evaluating it, not this component's root.
        init() {
            const data = this.$el.dataset;
            this.slug = (data.slug || '').trim();
            this.savedSlug = data.savedSlug || '';
            this.visible = data.visible === '1';
            this.template = data.template || '';
            this.placeholder = data.placeholder || '';
            this._input = document.getElementById(data.inputId || '');
            this._onInput = () => {
                this.slug = (this._input?.value ?? '').trim();
            };
            this._input?.addEventListener('input', this._onInput);
        },

        destroy() {
            this._input?.removeEventListener('input', this._onInput);
        },

        get hasUrl() {
            return this.slug !== '';
        },

        get url() {
            if (!this.hasUrl) {
                return '';
            }
            return this.template.replace(this.placeholder, encodeURIComponent(this.slug));
        },

        get isSaved() {
            return this.slug === this.savedSlug;
        },

        get canOpen() {
            return this.visible && this.isSaved;
        },

        get changesOnSave() {
            return this.visible && this.hasUrl && !this.isSaved;
        },
    };
}
