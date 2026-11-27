/*!
 * Avian UI - Alpine behaviours
 *
 * Alpine itself is never bundled here. This file only adds components to it, so
 * it has to run BEFORE Alpine starts: put this script tag above Alpine's own.
 * A Livewire application loads Alpine itself, at the end of the page, so a tag
 * in <head> is already early enough.
 *
 * The factories are also published as plain globals, which is what x-data falls
 * back to for markup that Alpine initialises later (a lazily injected fragment,
 * for instance).
 */
(function () {
    'use strict';

    /* Body scroll locking, reference counted so nested overlays behave. */
    var locks = 0;

    function lockScroll() {
        locks += 1;
        document.body.classList.add('aui-scroll-locked');
    }

    function unlockScroll() {
        locks = Math.max(0, locks - 1);

        if (locks === 0) {
            document.body.classList.remove('aui-scroll-locked');
        }
    }

    function releaseScroll() {
        locks = 0;
        overlays.length = 0;
        document.body.classList.remove('aui-scroll-locked');
    }

    /* Read the modal name out of a browser event, however it was dispatched. */
    function eventName(event) {
        var detail = event.detail;

        if (typeof detail === 'string') {
            return detail;
        }

        if (detail && typeof detail === 'object') {
            if (typeof detail.name === 'string') {
                return detail.name;
            }

            /* Livewire wraps positional dispatch params in an array. */
            if (Array.isArray(detail.params) && typeof detail.params[0] === 'string') {
                return detail.params[0];
            }
        }

        return null;
    }

    /* Ids of the open modals and drawers, oldest first, so Esc only closes the
       top one. Ids rather than the components themselves: Alpine hands each
       method a different proxy, so `this` never compares equal. */
    var overlays = [];
    var overlayIds = 0;

    /* Controls Tab can land on, in document order, leaving out hidden ones. */
    var FOCUSABLE = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), '
        + 'select:not([disabled]), textarea:not([disabled]), iframe, [contenteditable]:not([contenteditable="false"]), '
        + '[tabindex]:not([tabindex="-1"])';

    function focusables(root) {
        return Array.prototype.filter.call(root.querySelectorAll(FOCUSABLE), function (element) {
            return element.tabIndex >= 0 && element.getClientRects().length > 0 && ! element.closest('[inert]');
        });
    }

    /* Keeps Tab inside an open dialog, wrapping from its last control to the
       first and back, and pulls focus back in when it has wandered off. */
    function trapTab(event, root) {
        var items = focusables(root);
        var index = items.indexOf(document.activeElement);

        if (! items.length) {
            event.preventDefault();
            root.focus();

            return;
        }

        if (event.shiftKey && index <= 0) {
            event.preventDefault();
            items[items.length - 1].focus();
        } else if (! event.shiftKey && (index === -1 || index === items.length - 1)) {
            event.preventDefault();
            items[0].focus();
        }
    }

    /* Hands focus back to what had it before a dialog opened, unless the user
       has since moved it somewhere else on purpose. */
    function restoreFocus(target, root) {
        var active = document.activeElement;

        if (! target || ! document.contains(target) || typeof target.focus !== 'function') {
            return;
        }

        if (! active || active === document.body || root.contains(active)) {
            target.focus({ preventScroll: true });
        }
    }

    /* Write a class or an inline style only when it changes, so a
       MutationObserver watching the element does not see its own writes. */
    function setClass(element, name, on) {
        if (element.classList.contains(name) !== on) {
            element.classList.toggle(name, on);
        }
    }

    function setStyle(element, property, value) {
        if (element.style[property] !== value) {
            element.style[property] = value;
        }
    }

    /* The mounted <x-avian::confirm>, if the layout has one. */
    var confirmHost = null;

    function confirmDialog(options) {
        options = options || {};

        if (confirmHost) {
            return confirmHost.ask(options);
        }

        return Promise.resolve(window.confirm(options.message || options.title || 'Are you sure?'));
    }

    /*
     * The mounted <x-avian::toasts>, if the layout has one. Toasts raised
     * before it starts (a script that runs ahead of Alpine) wait in a queue.
     */
    var toastHost = null;
    var toastQueue = [];

    function toast(options, variant) {
        options = typeof options === 'string' ? { message: options } : Object.assign({}, options || {});

        if (variant) {
            options.variant = variant;
        }

        if (toastHost) {
            return toastHost.add(options);
        }

        toastQueue.push(options);

        return null;
    }

    /*
     * Livewire requests in flight, so a busy confirm dialog can wait for the
     * work its yes started. Livewire is optional: without it nothing counts.
     */
    var livewireBusy = 0;
    var livewireIdle = [];
    var livewireTracked = false;

    function trackLivewire() {
        if (livewireTracked || ! window.Livewire || typeof window.Livewire.hook !== 'function') {
            return;
        }

        livewireTracked = true;

        window.Livewire.hook('request', function (request) {
            var settled = false;

            livewireBusy++;

            function done() {
                if (settled) {
                    return;
                }

                settled = true;
                livewireBusy--;

                if (livewireBusy === 0) {
                    livewireIdle.splice(0).forEach(function (callback) {
                        callback();
                    });
                }
            }

            if (request && typeof request.succeed === 'function') {
                request.succeed(done);
            }

            if (request && typeof request.fail === 'function') {
                request.fail(done);
            }
        });
    }

    document.addEventListener('livewire:init', trackLivewire);
    trackLivewire();

    /* Resolves once no Livewire request is running. The short wait first lets
       a request the caller just triggered (Livewire batches them) get going. */
    function livewireSettled() {
        return new Promise(function (resolve) {
            setTimeout(function () {
                if (livewireBusy === 0) {
                    resolve();
                } else {
                    livewireIdle.push(resolve);
                }
            }, 50);
        });
    }

    /* data-aui-confirm-* attributes → confirm() options. */
    function confirmOptions(element) {
        var data = element.dataset;

        return {
            message: data.auiConfirm,
            title: data.auiConfirmTitle,
            confirmText: data.auiConfirmText,
            cancelText: data.auiCancelText,
            variant: data.auiConfirmVariant,
            loading: data.auiConfirmLoading === undefined ? undefined : data.auiConfirmLoading !== 'false',
        };
    }

    /*
     * Hold back clicks on [data-aui-confirm] and submits of form[data-aui-confirm]
     * until the user agrees, then replay them. Both listeners run in the capture
     * phase on the document, so they fire before any handler on the element
     * itself (wire:click, wire:submit, x-on:click, a link's navigation).
     */
    document.addEventListener('click', function (event) {
        var element = event.target && event.target.closest ? event.target.closest('[data-aui-confirm]') : null;

        if (! element || element.tagName === 'FORM' || element.disabled || element.getAttribute('aria-disabled') === 'true') {
            return;
        }

        if (element._auiConfirmed) {
            element._auiConfirmed = false;

            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        confirmDialog(confirmOptions(element)).then(function (ok) {
            if (ok) {
                element._auiConfirmed = true;
                element.click();
            }
        });
    }, true);

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (! form || ! form.matches || ! form.matches('form[data-aui-confirm]')) {
            return;
        }

        if (form._auiConfirmed) {
            form._auiConfirmed = false;

            return;
        }

        var submitter = event.submitter || null;

        event.preventDefault();
        event.stopImmediatePropagation();

        confirmDialog(confirmOptions(form)).then(function (ok) {
            if (! ok) {
                return;
            }

            form._auiConfirmed = true;

            if (form.requestSubmit) {
                form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
            } else {
                form.submit();
                form._auiConfirmed = false;
            }
        });
    }, true);

    /* Fixed-position placement for a combobox dropdown anchored to its trigger.
       Opens below unless the list does not fit there and there is more room
       above, and caps the height to the room on the chosen side so the list
       scrolls instead of running off the viewport. The natural height is read
       from the list's scrollHeight, which ignores the current cap. */
    var DROPDOWN_GAP = 6;
    var DROPDOWN_MARGIN = 8;
    var DROPDOWN_MAX_HEIGHT = 280;

    function placeDropdown(trigger, dropdown, list) {
        var rect = trigger.getBoundingClientRect();
        var natural = DROPDOWN_MAX_HEIGHT;

        if (dropdown && list) {
            var chrome = dropdown.offsetHeight - list.offsetHeight;
            natural = Math.min(DROPDOWN_MAX_HEIGHT, chrome + list.scrollHeight);
        }

        var below = window.innerHeight - rect.bottom - DROPDOWN_GAP - DROPDOWN_MARGIN;
        var above = rect.top - DROPDOWN_GAP - DROPDOWN_MARGIN;
        var upwards = natural > below && above > below;
        var maxHeight = Math.max(0, Math.min(DROPDOWN_MAX_HEIGHT, upwards ? above : below));

        return {
            top: upwards ? rect.top - DROPDOWN_GAP - Math.min(natural, maxHeight) : rect.bottom + DROPDOWN_GAP,
            left: rect.left,
            width: rect.width,
            maxHeight: maxHeight,
        };
    }

    /* Keeps an open dropdown anchored while its content changes size: a
       client-side filter, a server search result morphing in, chips wrapping. */
    function observeDropdown(component) {
        if (typeof ResizeObserver === 'undefined' || ! component.$refs.list) {
            return null;
        }

        var observer = new ResizeObserver(function () {
            if (component.open) {
                component.reposition();
            }
        });

        observer.observe(component.$refs.list);

        return observer;
    }

    /* Fixed-position placement for a floating panel (tooltip, popover)
       anchored to its trigger. Tries the asked side first, flips to the
       opposite one when it does not fit, then keeps the panel inside the
       viewport. The arrow offset is where the trigger's centre lands on the
       panel, so the arrow still points at it after the panel was nudged. */
    var FLOATING_MARGIN = 8;
    var FLOATING_OPPOSITE = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };

    function placeFloating(trigger, panel, placement, gap) {
        /* Called right after opening, x-show may not have revealed the panel
           yet; a hidden panel measures 0 x 0, so reveal it first. */
        if (panel.style.display === 'none') {
            panel.style.removeProperty('display');
        }

        var rect = trigger.getBoundingClientRect();
        var width = panel.offsetWidth;
        var height = panel.offsetHeight;
        var viewWidth = window.innerWidth;
        var viewHeight = window.innerHeight;
        var side = FLOATING_OPPOSITE[placement] ? placement : 'top';

        function fits(candidate) {
            switch (candidate) {
                case 'top': return rect.top - gap - height >= FLOATING_MARGIN;
                case 'bottom': return rect.bottom + gap + height <= viewHeight - FLOATING_MARGIN;
                case 'left': return rect.left - gap - width >= FLOATING_MARGIN;
                default: return rect.right + gap + width <= viewWidth - FLOATING_MARGIN;
            }
        }

        if (! fits(side) && fits(FLOATING_OPPOSITE[side])) {
            side = FLOATING_OPPOSITE[side];
        }

        var top;
        var left;

        if (side === 'top' || side === 'bottom') {
            top = side === 'top' ? rect.top - gap - height : rect.bottom + gap;
            left = rect.left + rect.width / 2 - width / 2;
        } else {
            left = side === 'left' ? rect.left - gap - width : rect.right + gap;
            top = rect.top + rect.height / 2 - height / 2;
        }

        left = Math.max(FLOATING_MARGIN, Math.min(left, viewWidth - width - FLOATING_MARGIN));
        top = Math.max(FLOATING_MARGIN, Math.min(top, viewHeight - height - FLOATING_MARGIN));

        return {
            top: top,
            left: left,
            placement: side,
            arrow: side === 'top' || side === 'bottom'
                ? rect.left + rect.width / 2 - left
                : rect.top + rect.height / 2 - top,
        };
    }

    /* Keeps a fixed panel on its trigger while anything scrolls (capture
       phase, since scroll events do not bubble) or the window resizes. */
    function followAnchor(component) {
        component.follow = function () {
            if (component.open) {
                component.reposition();
            }
        };

        window.addEventListener('scroll', component.follow, true);
        window.addEventListener('resize', component.follow);
    }

    function unfollowAnchor(component) {
        window.removeEventListener('scroll', component.follow, true);
        window.removeEventListener('resize', component.follow);
    }

    /* Date helpers for the date range presets, all at local midnight. */
    function startOfDay(date) {
        return new Date(date.getFullYear(), date.getMonth(), date.getDate());
    }

    function addDays(date, days) {
        return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
    }

    function pad(number) {
        return (number < 10 ? '0' : '') + number;
    }

    /* Fallback formatter for when flatpickr is not on the page: handles the
       Y, m, d, H and i tokens, which is what a value format is made of. */
    function formatDateValue(date, format) {
        return format.replace(/[YmdHi]/g, function (token) {
            switch (token) {
                case 'Y': return String(date.getFullYear());
                case 'm': return pad(date.getMonth() + 1);
                case 'd': return pad(date.getDate());
                case 'H': return pad(date.getHours());
                default: return pad(date.getMinutes());
            }
        });
    }

    var DATE_PRESETS = {
        today: function (today) {
            return [today, today];
        },
        yesterday: function (today) {
            var day = addDays(today, -1);

            return [day, day];
        },
        last_7_days: function (today) {
            return [addDays(today, -6), today];
        },
        last_30_days: function (today) {
            return [addDays(today, -29), today];
        },
        this_month: function (today) {
            return [new Date(today.getFullYear(), today.getMonth(), 1), new Date(today.getFullYear(), today.getMonth() + 1, 0)];
        },
        last_month: function (today) {
            return [new Date(today.getFullYear(), today.getMonth() - 1, 1), new Date(today.getFullYear(), today.getMonth(), 0)];
        },
        this_year: function (today) {
            return [new Date(today.getFullYear(), 0, 1), new Date(today.getFullYear(), 11, 31)];
        },
    };

    /* Clipboard API first; the textarea fallback covers plain-http hosts
       other than localhost and browsers that deny the clipboard permission. */
    function copyWithTextarea(text) {
        var area = document.createElement('textarea');

        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();

        var ok = false;

        try {
            ok = document.execCommand('copy');
        } catch (e) {}

        area.remove();

        return ok ? Promise.resolve() : Promise.reject(new Error('Copy failed'));
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                return copyWithTextarea(text);
            });
        }

        return copyWithTextarea(text);
    }

    /* "mod+k", "ctrl+shift+p", "alt+/" → { key, ctrl, meta, shift, alt, mod }.
       `mod` is Cmd on a Mac and Ctrl elsewhere. */
    function parseShortcut(text) {
        if (typeof text !== 'string' || text.trim() === '') {
            return null;
        }

        var parts = text.toLowerCase().split('+').map(function (part) {
            return part.trim();
        });
        var key = parts.pop() || '+';

        return {
            key: key === 'space' ? ' ' : key,
            ctrl: parts.indexOf('ctrl') !== -1,
            meta: parts.indexOf('meta') !== -1 || parts.indexOf('cmd') !== -1,
            shift: parts.indexOf('shift') !== -1,
            alt: parts.indexOf('alt') !== -1,
            mod: parts.indexOf('mod') !== -1,
        };
    }

    var IS_MAC = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent || '');

    function matchesShortcut(event, shortcut) {
        var ctrl = shortcut.ctrl || (shortcut.mod && ! IS_MAC);
        var meta = shortcut.meta || (shortcut.mod && IS_MAC);

        return (event.key || '').toLowerCase() === shortcut.key
            && event.ctrlKey === ctrl
            && event.metaKey === meta
            && event.shiftKey === shortcut.shift
            && event.altKey === shortcut.alt;
    }

    /*
     * The editor runs on Tiptap from window.AvianUITiptap = { Editor, StarterKit, ... }:
     * either the bundled avian-ui-editor.js (<x-avian::scripts editor />) or
     * the host app's own Tiptap. Editors that start before it is there wait
     * for the assignment, so the order of the script tags does not matter.
     * An editor that needs an add-on (code, emoji) also waits for its keys,
     * until the page has loaded: then it starts without them.
     */
    var tiptapKit = window.AvianUITiptap || null;
    var tiptapWaiting = [];

    function tiptapReady(keys) {
        return !! (tiptapKit && tiptapKit.Editor) && keys.every(function (key) {
            return !! tiptapKit[key];
        });
    }

    function tiptapFlush(force) {
        tiptapWaiting = tiptapWaiting.filter(function (waiting) {
            if (! tiptapReady(force ? [] : waiting.keys)) {
                return true;
            }

            waiting.callback(tiptapKit);

            return false;
        });
    }

    try {
        Object.defineProperty(window, 'AvianUITiptap', {
            configurable: true,
            get: function () {
                return tiptapKit;
            },
            set: function (kit) {
                tiptapKit = kit;
                tiptapFlush(false);
            },
        });
    } catch (e) {}

    window.addEventListener('load', function () {
        tiptapFlush(true);
    });

    function withTiptap(callback, keys) {
        keys = keys || [];

        if (tiptapReady(keys) || (document.readyState === 'complete' && tiptapReady([]))) {
            callback(tiptapKit);

            return;
        }

        tiptapWaiting.push({ callback: callback, keys: keys });
    }

    /* The window.AvianUITiptap keys an editor's add-on items need. */
    function editorAddonKeys(config) {
        var keys = [];

        if (config.codeHighlight) {
            keys.push('CodeBlockLowlight', 'lowlight');
        }

        if ((config.nodes || []).indexOf('emoji') !== -1) {
            keys.push('Emoji', 'emojis');
        }

        return keys;
    }

    /*
     * What each toolbar item runs on a Tiptap chain, the command it needs and
     * how it reads as active. `run` gets the chain and the editor. Only some items ask Tiptap whether they can run
     * (`dryRun`): a dry run of a toggle chain skips its own clearNodes step,
     * so it reports a list or heading toggle as impossible when it is not.
     */
    var EDITOR_COMMANDS = {
        paragraph: { needs: 'setParagraph', run: function (c) { return c.setParagraph(); }, active: ['paragraph'] },
        bold: { needs: 'toggleBold', run: function (c) { return c.toggleBold(); }, active: ['bold'] },
        italic: { needs: 'toggleItalic', run: function (c) { return c.toggleItalic(); }, active: ['italic'] },
        underline: { needs: 'toggleUnderline', run: function (c) { return c.toggleUnderline(); }, active: ['underline'] },
        strike: { needs: 'toggleStrike', run: function (c) { return c.toggleStrike(); }, active: ['strike'] },
        code: { needs: 'toggleCode', run: function (c) { return c.toggleCode(); }, active: ['code'] },
        highlight: { needs: 'toggleHighlight', run: function (c) { return c.toggleHighlight(); }, active: ['highlight'] },
        subscript: { needs: 'toggleSubscript', run: function (c) { return c.toggleSubscript(); }, active: ['subscript'] },
        superscript: { needs: 'toggleSuperscript', run: function (c) { return c.toggleSuperscript(); }, active: ['superscript'] },
        emoji: { needs: 'setEmoji' },
        color: { needs: 'setColor' },
        'font-size': { needs: 'setFontSize' },
        'bullet-list': { needs: 'toggleBulletList', run: function (c) { return c.toggleBulletList(); }, active: ['bulletList'] },
        'ordered-list': { needs: 'toggleOrderedList', run: function (c) { return c.toggleOrderedList(); }, active: ['orderedList'] },
        'task-list': { needs: 'toggleTaskList', run: function (c) { return c.toggleTaskList(); }, active: ['taskList'] },
        blockquote: { needs: 'toggleBlockquote', run: function (c) { return c.toggleBlockquote(); }, active: ['blockquote'] },
        'code-block': { needs: 'toggleCodeBlock', run: function (c) { return c.toggleCodeBlock(); }, active: ['codeBlock'] },
        'horizontal-rule': { needs: 'setHorizontalRule', run: function (c) { return c.setHorizontalRule(); } },
        'hard-break': { needs: 'setHardBreak', run: function (c) { return c.setHardBreak(); } },
        details: { needs: 'setDetails', run: function (c, editor) { return editor.isActive('details') ? c.unsetDetails() : c.setDetails(); }, active: ['details'] },
        'align-left': { needs: 'setTextAlign', run: function (c) { return c.setTextAlign('left'); }, active: [{ textAlign: 'left' }] },
        'align-center': { needs: 'setTextAlign', run: function (c) { return c.setTextAlign('center'); }, active: [{ textAlign: 'center' }] },
        'align-right': { needs: 'setTextAlign', run: function (c) { return c.setTextAlign('right'); }, active: [{ textAlign: 'right' }] },
        'align-justify': { needs: 'setTextAlign', run: function (c) { return c.setTextAlign('justify'); }, active: [{ textAlign: 'justify' }] },
        link: { needs: 'setLink', active: ['link'] },
        image: { needs: 'setImage', active: ['image'] },
        file: { needs: 'insertContentAt' },
        table: { needs: 'insertTable', active: ['table'] },
        'table-row-before': { needs: 'addRowBefore', dryRun: true, run: function (c) { return c.addRowBefore(); } },
        'table-row-after': { needs: 'addRowAfter', dryRun: true, run: function (c) { return c.addRowAfter(); } },
        'table-column-before': { needs: 'addColumnBefore', dryRun: true, run: function (c) { return c.addColumnBefore(); } },
        'table-column-after': { needs: 'addColumnAfter', dryRun: true, run: function (c) { return c.addColumnAfter(); } },
        'table-delete-row': { needs: 'deleteRow', dryRun: true, run: function (c) { return c.deleteRow(); } },
        'table-delete-column': { needs: 'deleteColumn', dryRun: true, run: function (c) { return c.deleteColumn(); } },
        'table-header-row': { needs: 'toggleHeaderRow', dryRun: true, run: function (c) { return c.toggleHeaderRow(); } },
        'table-merge': { needs: 'mergeOrSplit', dryRun: true, run: function (c) { return c.mergeOrSplit(); } },
        'table-delete': { needs: 'deleteTable', dryRun: true, run: function (c) { return c.deleteTable(); } },
        clear: { needs: 'unsetAllMarks', run: function (c) { return c.unsetAllMarks().clearNodes(); } },
        undo: { needs: 'undo', dryRun: true, run: function (c) { return c.undo(); } },
        redo: { needs: 'redo', dryRun: true, run: function (c) { return c.redo(); } },
    };

    function editorCommand(item) {
        var heading = /^h([1-6])$/.exec(item);

        if (heading) {
            var level = Number(heading[1]);

            return {
                needs: 'toggleHeading',
                run: function (c) { return c.toggleHeading({ level: level }); },
                active: ['heading', { level: level }],
            };
        }

        return EDITOR_COMMANDS[item] || null;
    }

    /* The Tiptap extensions holding exactly the nodes and marks asked for:
       StarterKit with everything else switched off, plus the optional extras.
       `onFiles` receives dropped and pasted files when uploads are on. */
    /* The add-on script (<x-avian::scripts editor="...">) behind an extra. */
    var ADDONS = { 'code-highlight': 'code', emoji: 'emoji' };

    function editorExtensions(kit, config, onFiles) {
        var nodes = config.nodes || [];
        var has = function (node) {
            return nodes.indexOf(node) !== -1;
        };
        var on = function (node, options) {
            return has(node) ? (options || {}) : false;
        };
        var lists = has('bullet-list') || has('ordered-list');
        var extensions = [];
        var missing = [];
        var addons = [];

        extensions.push(kit.StarterKit.configure({
            heading: config.headings && config.headings.length ? { levels: config.headings } : false,
            bold: on('bold'),
            italic: on('italic'),
            underline: on('underline'),
            strike: on('strike'),
            code: on('code'),
            link: on('link', { openOnClick: false, autolink: true, defaultProtocol: 'https' }),
            bulletList: on('bullet-list'),
            orderedList: on('ordered-list'),
            listItem: lists ? {} : false,
            listKeymap: lists ? {} : false,
            blockquote: on('blockquote'),
            codeBlock: config.codeHighlight && kit.CodeBlockLowlight ? false : on('code-block'),
            horizontalRule: on('horizontal-rule'),
        }));

        var extras = [
            ['highlight', ['Highlight'], function () { return [kit.Highlight]; }],
            ['subscript', ['Subscript'], function () { return [kit.Subscript]; }],
            ['superscript', ['Superscript'], function () { return [kit.Superscript]; }],
            ['color', ['TextStyle', 'Color'], function () { return [kit.TextStyle, kit.Color]; }],
            ['font-size', ['TextStyle', 'FontSize'], function () { return [kit.TextStyle, kit.FontSize]; }],
            ['task-list', ['TaskList', 'TaskItem'], function () { return [kit.TaskList, kit.TaskItem.configure({ nested: true })]; }],
            ['image', ['Image'], function () { return [kit.Image]; }],
            ['details', ['Details', 'DetailsSummary', 'DetailsContent'], function () {
                var messages = config.messages || {};

                return [kit.Details.configure({
                    persist: true,
                    renderToggleButton: function (options) {
                        options.element.setAttribute('aria-label', (options.isOpen ? messages.collapse : messages.expand) || '');
                        options.element.setAttribute('aria-expanded', options.isOpen ? 'true' : 'false');
                    },
                }), kit.DetailsSummary, kit.DetailsContent];
            }],
            ['text-align', ['TextAlign'], function () { return [kit.TextAlign.configure({ types: ['heading', 'paragraph'] })]; }],
            ['table', ['Table', 'TableRow', 'TableHeader', 'TableCell'], function () {
                return [kit.Table.configure({ resizable: !! config.tableResizable }), kit.TableRow, kit.TableHeader, kit.TableCell];
            }],
            ['emoji', ['Emoji', 'emojis'], function () {
                return [kit.Emoji.configure({
                    emojis: kit.emojis,
                    enableEmoticons: true,
                    suggestion: emojiSuggestion(kit.emojis),
                })];
            }],
        ];

        /* Syntax highlighting replaces StarterKit's code block. */
        if (config.codeHighlight && has('code-block')) {
            extras.push(['code-highlight', ['CodeBlockLowlight', 'lowlight'], function () {
                return [kit.CodeBlockLowlight.configure({ lowlight: kit.lowlight, defaultLanguage: null })];
            }]);
        }

        if (config.counter) {
            extras.push(['counter', ['CharacterCount'], function () {
                return [kit.CharacterCount.configure({ limit: config.max || null })];
            }]);
        }

        if (config.uploads) {
            extras.push(['uploads', ['FileHandler'], function () {
                return [kit.FileHandler.configure({
                    onDrop: function (editor, files, pos) {
                        onFiles(files, pos);
                    },
                    onPaste: function (editor, files) {
                        onFiles(files, null);
                    },
                })];
            }]);
        }

        extras.forEach(function (extra) {
            if (['uploads', 'counter', 'code-highlight'].indexOf(extra[0]) === -1 && ! has(extra[0])) {
                return;
            }

            var absent = extra[1].filter(function (key) {
                return ! kit[key];
            });

            if (absent.length) {
                missing = missing.concat(absent);

                if (ADDONS[extra[0]]) {
                    addons.push(ADDONS[extra[0]]);
                }

                return;
            }

            /* Color and font size share TextStyle: add it once. */
            extra[2]().forEach(function (extension) {
                if (extensions.indexOf(extension) === -1) {
                    extensions.push(extension);
                }
            });
        });

        if (config.placeholder && kit.Placeholder) {
            extensions.push(kit.Placeholder.configure({ placeholder: config.placeholder }));
        }

        if (missing.length) {
            console.warn('[Avian UI] The editor needs ' + missing.join(', ') + ' in window.AvianUITiptap. Load <x-avian::scripts editor'
                + (addons.length ? '="' + addons.join(' ') + '"' : '') + ' /> or add them to your own Tiptap.');
        }

        return extensions;
    }

    /* Emoji whose shortcode starts with the query, then those tagged with it,
       as { name, emoji, code }: `code` is the shortcode that matched. */
    function findEmojis(emojis, query, limit) {
        query = (query || '').toLowerCase().replace(/^:/, '');

        var starts = [];
        var tagged = [];

        for (var i = 0; i < emojis.length && starts.length < limit; i++) {
            var item = emojis[i];

            /* The letter tiles (regional indicators) only make sense as flags. */
            if (! item.emoji || item.name.indexOf('regional_indicator_') === 0) {
                continue;
            }

            var code = item.shortcodes.filter(function (shortcode) { return shortcode.indexOf(query) === 0; })[0];

            if (code !== undefined) {
                starts.push({ name: item.name, emoji: item.emoji, code: code });
            } else if (tagged.length < limit && (item.tags || []).some(function (tag) { return tag.indexOf(query) === 0; })) {
                tagged.push({ name: item.name, emoji: item.emoji, code: item.shortcodes[0] });
            }
        }

        return starts.concat(tagged).slice(0, limit);
    }

    /*
     * The list that opens on ":smi" while typing: arrows move, Enter or Tab
     * picks, Escape closes. Plain DOM, placed under the cursor.
     */
    function emojiSuggestion(emojis) {
        return {
            items: function (props) {
                return props.query ? findEmojis(emojis, props.query, 8) : [];
            },
            render: function () {
                var list = null;
                var items = [];
                var active = 0;
                var pick = null;

                function draw() {
                    list.innerHTML = '';
                    list.hidden = items.length === 0;

                    items.forEach(function (item, index) {
                        var option = document.createElement('button');

                        option.type = 'button';
                        option.tabIndex = -1;
                        option.className = 'aui-editor-suggest-item' + (index === active ? ' is-active' : '');
                        option.setAttribute('role', 'option');
                        option.setAttribute('aria-selected', index === active ? 'true' : 'false');
                        option.textContent = item.emoji + ' :' + item.code + ':';
                        option.addEventListener('mousedown', function (event) {
                            event.preventDefault();
                            pick(item);
                        });
                        list.appendChild(option);
                    });
                }

                function place(rect) {
                    if (! rect) {
                        return;
                    }

                    list.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - list.offsetWidth - 8)) + 'px';
                    list.style.top = (rect.bottom + 4) + 'px';
                }

                function update(props) {
                    items = props.items;
                    active = 0;
                    pick = function (item) {
                        props.command({ name: item.name });
                    };
                    draw();
                    place(props.clientRect && props.clientRect());
                }

                return {
                    onStart: function (props) {
                        list = document.createElement('div');
                        list.className = 'aui-editor-suggest';
                        list.setAttribute('role', 'listbox');
                        document.body.appendChild(list);
                        update(props);
                    },
                    onUpdate: update,
                    onKeyDown: function (props) {
                        var key = props.event.key;

                        if (! items.length) {
                            return false;
                        }

                        if (key === 'ArrowDown' || key === 'ArrowUp') {
                            active = (active + (key === 'ArrowDown' ? 1 : items.length - 1)) % items.length;
                            draw();

                            return true;
                        }

                        if (key === 'Enter' || key === 'Tab') {
                            pick(items[active]);

                            return true;
                        }

                        if (key === 'Escape') {
                            items = [];
                            draw();

                            return true;
                        }

                        return false;
                    },
                    onExit: function () {
                        if (list) {
                            list.remove();
                            list = null;
                        }
                    },
                };
            },
        };
    }

    /* Does a file match an accept list like "image/*, application/pdf, .docx"? */
    function acceptsFile(file, accept) {
        if (! accept || ! accept.length) {
            return true;
        }

        var type = (file.type || '').toLowerCase();
        var name = (file.name || '').toLowerCase();

        return accept.some(function (rule) {
            rule = rule.toLowerCase();

            if (rule.charAt(0) === '.') {
                return name.slice(-rule.length) === rule;
            }

            if (rule.slice(-2) === '/*') {
                return type.indexOf(rule.slice(0, -1)) === 0;
            }

            return type === rule;
        });
    }

    /* { name, html } out of an aui-editor-set / -insert event, or null.
       Livewire puts named dispatch params straight into the detail. */
    function editorEventDetail(event) {
        var detail = event.detail;

        if (! detail || typeof detail !== 'object' || typeof detail.name !== 'string' || detail.name === '') {
            return null;
        }

        return { name: detail.name, html: typeof detail.html === 'string' ? detail.html : '' };
    }

    /* The CSRF token for a plain fetch upload: the meta tag, the form's
       _token field, or Laravel's XSRF-TOKEN cookie. */
    function csrfHeaders(el) {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var form = el.closest('form');
        var field = form ? form.querySelector('input[name="_token"]') : null;
        var token = (meta && meta.content) || (field && field.value);

        if (token) {
            return { 'X-CSRF-TOKEN': token };
        }

        var cookie = document.cookie.split('; ').filter(function (part) {
            return part.indexOf('XSRF-TOKEN=') === 0;
        })[0];

        return cookie ? { 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice(11)) } : {};
    }

    /* Sortable lists (<x-avian::sortable>): the item picked up from the
       keyboard, shared because it can travel between lists. */
    var sortGrab = null;

    function sortItems(list) {
        return Array.prototype.filter.call(list.children, function (child) {
            return child.classList.contains('aui-sortable-item');
        });
    }

    function sortReducedMotion() {
        return !! (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    /* Runs `mutate` (which moves items around), then slides every item of
       `lists` from where it was drawn to its new spot (FLIP), so the others
       make way instead of jumping. Items still sliding carry data-aui-flip. */
    function sortFlip(lists, mutate) {
        if (sortReducedMotion()) {
            mutate();

            return;
        }

        var items = [];

        lists.forEach(function (list, index) {
            if (list && lists.indexOf(list) === index) {
                items = items.concat(sortItems(list));
            }
        });

        var before = items.map(function (element) {
            return element.getBoundingClientRect();
        });

        mutate();

        items.forEach(function (element) {
            element.style.transition = 'none';
            element.style.transform = '';
        });

        var after = items.map(function (element) {
            return element.getBoundingClientRect();
        });

        items.forEach(function (element, index) {
            var dx = before[index].left - after[index].left;
            var dy = before[index].top - after[index].top;

            if (! element.isConnected || (! dx && ! dy)) {
                if (! element.dataset.auiFlip) {
                    element.style.transition = '';
                }

                return;
            }

            element.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
        });

        /* Commit the inverted positions before letting them slide home. */
        void document.body.offsetHeight;

        items.forEach(function (element) {
            if (! element.style.transform) {
                return;
            }

            element.dataset.auiFlip = '1';
            element.style.transition = 'transform 200ms cubic-bezier(0.2, 0.8, 0.2, 1)';
            element.style.transform = '';

            clearTimeout(element._auiFlipTimer);
            element._auiFlipTimer = setTimeout(function () {
                element.style.transition = '';
                delete element.dataset.auiFlip;
            }, 220);
        });
    }

    /* The floating copy of a dragged item that follows the pointer. */
    function sortGhost(item) {
        var rect = item.getBoundingClientRect();
        var ghost = item.cloneNode(true);
        var themed = item.closest('[data-theme]');

        ghost.classList.remove('is-dragging', 'is-grabbed');
        ghost.classList.add('aui-sortable-ghost');
        ghost.setAttribute('aria-hidden', 'true');
        ghost.setAttribute('x-ignore', '');
        ghost.removeAttribute('id');
        ghost.removeAttribute('tabindex');
        ghost.removeAttribute('data-aui-flip');

        Array.prototype.forEach.call(ghost.querySelectorAll('[id], [name], [tabindex]'), function (element) {
            element.removeAttribute('id');
            element.removeAttribute('name');
            element.setAttribute('tabindex', '-1');
        });

        if (themed) {
            ghost.setAttribute('data-theme', themed.getAttribute('data-theme'));
        }

        ghost.style.transition = '';
        ghost.style.transform = '';
        ghost.style.left = rect.left + 'px';
        ghost.style.top = rect.top + 'px';
        ghost.style.width = rect.width + 'px';
        ghost.style.height = rect.height + 'px';

        document.body.appendChild(ghost);

        return { element: ghost, left: rect.left, top: rect.top };
    }

    function itemLabel(item) {
        var content = item.querySelector('.aui-sortable-content');

        return item.getAttribute('aria-label') || (content ? content.textContent : item.textContent).replace(/\s+/g, ' ').trim().slice(0, 80);
    }

    function listName(list) {
        return list.getAttribute('data-aui-sort-name') || list.id || null;
    }

    var commandIds = 0;

    var components = {
        /**
         * Rich text editor on Tiptap (see withTiptap).
         *
         * The Tiptap instance lives in this closure, never on the Alpine data:
         * a reactive proxy around ProseMirror's state breaks it. `tick` goes up
         * on every transaction so the toolbar bindings read its state again.
         *
         * With `config.uploads`, picked, dropped and pasted files go to a
         * Livewire method (through a WithFileUploads property) or are POSTed
         * to a URL; each is inserted once the server answers with its URL.
         *
         * Change the content from outside with a browser event naming the
         * editor (its `name`, or the property it is wire:model'd to):
         *   window.AvianUI.setEditor('body', html)                           // plain JS
         *   $dispatch('aui-editor-insert', { name: 'body', html: html })     // Alpine
         *   $this->dispatch('aui-editor-set', name: 'body', html: $html);    // Livewire
         * "set" replaces everything; "insert" adds at the cursor.
         */
        auiEditor: function (config) {
            config = config || {};

            var editor = null;
            var destroyed = false;
            var focused = false;
            var uploads = config.uploads || null;
            var messages = config.messages || {};

            /* Where each pending upload goes, kept in step with the edits made meanwhile. */
            var pending = [];

            /* Livewire uploads take turns: they all go through the one upload property. */
            var wireQueue = Promise.resolve();

            /* Watches data-aui-disabled, which a Livewire morph can change. */
            var observer = null;

            /* data-aui-* on the content element → attributes of the editable. */
            var ATTRIBUTES = {
                auiId: 'id',
                auiLabel: 'aria-label',
                auiInvalid: 'aria-invalid',
                auiDescribedby: 'aria-describedby',
                auiRequired: 'aria-required',
            };

            /* The emoji kept in the picker before anything is searched for. */
            var EMOJI_LIMIT = 64;

            /* The table picker's largest grid. */
            var TABLE_MAX = 8;

            function message(key, name) {
                return (messages[key] || key).replace(':name', name || '');
            }

            return {
                value: '',
                tick: 0,
                panel: null,
                panelUrl: '',
                panelAlt: '',
                colorOpen: false,
                tableOpen: false,
                tableRows: 1,
                tableCols: 1,
                emojiOpen: false,
                emojiQuery: '',
                uploading: 0,
                uploadError: '',

                init: function () {
                    var self = this;

                    try {
                        this.value = JSON.parse(this.$el.dataset.auiValue || '""') || '';
                    } catch (e) {}

                    observer = new MutationObserver(function () {
                        if (editor && editor.isEditable === self.disabled()) {
                            editor.setEditable(! self.disabled());
                            self.tick++;
                        }
                    });

                    observer.observe(this.$el, { attributes: true, attributeFilter: ['data-aui-disabled'] });

                    withTiptap(function (kit) {
                        if (! destroyed) {
                            self.mount(kit);
                        }
                    }, editorAddonKeys(config));

                    /* A server-side change arrives here through x-modelable. */
                    this.$watch('value', function (value) {
                        if (editor && (value || '') !== self.html()) {
                            editor.commands.setContent(value || '', { emitUpdate: false });
                        }
                    });

                    this.onSet = function (event) {
                        var detail = editorEventDetail(event);

                        if (detail && detail.name === config.name) {
                            self.setContent(detail.html);
                        }
                    };

                    this.onInsert = function (event) {
                        var detail = editorEventDetail(event);

                        if (detail && detail.name === config.name) {
                            self.insertContent(detail.html);
                        }
                    };

                    window.addEventListener('aui-editor-set', this.onSet);
                    window.addEventListener('aui-editor-insert', this.onInsert);
                },

                destroy: function () {
                    destroyed = true;
                    pending.length = 0;

                    if (observer) {
                        observer.disconnect();
                        observer = null;
                    }

                    window.removeEventListener('aui-editor-set', this.onSet);
                    window.removeEventListener('aui-editor-insert', this.onInsert);

                    if (editor) {
                        editor.destroy();
                        editor = null;
                    }
                },

                mount: function (kit) {
                    var self = this;
                    var content = this.$refs.content;
                    var attributes = { class: 'aui-editor-prose', role: 'textbox', 'aria-multiline': 'true' };

                    Object.keys(ATTRIBUTES).forEach(function (key) {
                        if (content.dataset[key]) {
                            attributes[ATTRIBUTES[key]] = content.dataset[key];
                        }
                    });

                    var refresh = function () {
                        self.tick++;
                    };

                    editor = new kit.Editor({
                        element: content,
                        extensions: editorExtensions(kit, config, function (files, pos) {
                            self.uploadFiles(files, pos);
                        }),
                        content: this.value || '',
                        editable: ! this.disabled(),
                        editorProps: {
                            attributes: attributes,
                            handleKeyDown: function (view, event) {
                                return self.shortcut(event);
                            },
                        },
                        onUpdate: function () {
                            self.value = self.html();
                        },
                        onTransaction: function (props) {
                            pending.forEach(function (upload) {
                                upload.pos = props.transaction.mapping.map(upload.pos);
                            });

                            refresh();
                        },
                        onFocus: function () {
                            focused = true;
                            refresh();
                        },
                        onBlur: refresh,
                    });

                    refresh();

                    this.$nextTick(function () {
                        self.syncTabStops(null);
                    });
                },

                /* Mod-K opens the link bar; Alt-F10 moves to the toolbar. */
                shortcut: function (event) {
                    var mod = IS_MAC ? event.metaKey : event.ctrlKey;

                    if (mod && ! event.altKey && ! event.shiftKey && (event.key || '').toLowerCase() === 'k' && this.hasButton('link')) {
                        event.preventDefault();
                        this.openPanel('link');

                        return true;
                    }

                    if (event.altKey && event.key === 'F10' && this.$refs.toolbar) {
                        event.preventDefault();
                        this.focusToolbar();

                        return true;
                    }

                    return false;
                },

                hasButton: function (item) {
                    return !! (this.$refs.toolbar && this.$refs.toolbar.querySelector('[data-aui-command="' + item + '"]'));
                },

                /* Toolbar keyboard: one Tab stop, arrows (and Home / End) move
                   between the buttons, Escape goes back to the text. */
                toolbarItems: function () {
                    return this.$refs.toolbar
                        ? Array.prototype.slice.call(this.$refs.toolbar.querySelectorAll('[data-aui-toolbar-item]'))
                        : [];
                },

                syncTabStops: function (current) {
                    var items = this.toolbarItems();

                    if (! current || items.indexOf(current) === -1) {
                        current = items.filter(function (item) {
                            return item.getAttribute('tabindex') === '0' && ! item.disabled;
                        })[0] || items.filter(function (item) {
                            return ! item.disabled;
                        })[0] || items[0];
                    }

                    items.forEach(function (item) {
                        item.setAttribute('tabindex', item === current ? '0' : '-1');
                    });
                },

                focusToolbar: function () {
                    this.syncTabStops(null);

                    var current = this.toolbarItems().filter(function (item) {
                        return item.getAttribute('tabindex') === '0';
                    })[0];

                    if (current) {
                        current.focus();
                    }
                },

                toolbarKey: function (event) {
                    var items = this.toolbarItems().filter(function (item) {
                        return ! item.disabled;
                    });
                    var index = items.indexOf(event.target);

                    if (index === -1) {
                        return;
                    }

                    var next = {
                        ArrowRight: items[(index + 1) % items.length],
                        ArrowLeft: items[(index - 1 + items.length) % items.length],
                        Home: items[0],
                        End: items[items.length - 1],
                    }[event.key];

                    if (next) {
                        event.preventDefault();
                        this.syncTabStops(next);
                        next.focus();
                    } else if (event.key === 'Escape' && editor) {
                        editor.commands.focus();
                    }
                },

                /* Replace the whole document. Before Tiptap has loaded, the
                   value is simply what the editor will start with. */
                setContent: function (html) {
                    if (! editor) {
                        this.value = html;

                        return;
                    }

                    editor.commands.setContent(html, { emitUpdate: false });
                    this.value = this.html();
                },

                /* Insert at the cursor (the end, if the editor never had one),
                   replacing any selected text. Read-only editors are left alone. */
                insertContent: function (html) {
                    if (! editor) {
                        this.value = (this.value || '') + html;

                        return;
                    }

                    if (! editor.isEditable || html === '') {
                        return;
                    }

                    /* Never focused: after the last block, not inside it (a list, say). */
                    if (! focused) {
                        editor.chain().insertContentAt(editor.state.doc.content.size, html).focus('end').run();

                        return;
                    }

                    editor.chain().focus().insertContent(html).run();
                },

                disabled: function () {
                    return this.$el.dataset.auiDisabled === 'true';
                },

                /* What the counter shows: the characters typed so far. */
                characters: function () {
                    if (this.tick < 0 || ! editor || ! editor.storage.characterCount) {
                        return 0;
                    }

                    return editor.storage.characterCount.characters();
                },

                atLimit: function () {
                    return !! config.max && this.characters() >= config.max;
                },

                /* An empty document submits as '' rather than '<p></p>'. */
                html: function () {
                    return ! editor || editor.isEmpty ? '' : editor.getHTML();
                },

                isActive: function (item) {
                    var command = editorCommand(item);

                    if (this.tick < 0 || ! editor || ! command || ! command.active) {
                        return false;
                    }

                    return editor.isActive.apply(editor, command.active);
                },

                can: function (item) {
                    var command = editorCommand(item);

                    if (this.tick < 0 || ! editor || ! command || ! editor.isEditable) {
                        return false;
                    }

                    if (item === 'file' && ! this.canUpload()) {
                        return false;
                    }

                    /* A command whose extension is not loaded is not there. */
                    if (typeof editor.commands[command.needs] !== 'function') {
                        return false;
                    }

                    return ! command.dryRun || command.run(editor.can().chain(), editor).run();
                },

                run: function (item) {
                    if (item === 'link' || item === 'image') {
                        this.openPanel(item);

                        return;
                    }

                    if (item === 'color' || item === 'table' || item === 'emoji') {
                        this.toggleMenu(item);

                        return;
                    }

                    if (item === 'file') {
                        this.pickFile('file');

                        return;
                    }

                    var command = editorCommand(item);

                    if (command && this.can(item)) {
                        command.run(editor.chain().focus(), editor).run();
                    }
                },

                /* The color, table and emoji menus: one open at a time. */
                toggleMenu: function (item) {
                    var self = this;
                    var open = ! this[item + 'Open'] && this.can(item);

                    this.colorOpen = false;
                    this.tableOpen = false;
                    this.emojiOpen = false;
                    this[item + 'Open'] = open;

                    if (! open) {
                        return;
                    }

                    if (item === 'table') {
                        this.tableRows = 3;
                        this.tableCols = 3;
                    }

                    if (item === 'emoji') {
                        this.emojiQuery = '';
                    }

                    /* x-show's transition shows the menu a frame later. */
                    this.$nextTick(function () {
                        requestAnimationFrame(function () {
                            var target = item === 'table' ? self.$refs.tableGrid : (item === 'emoji' ? self.$refs.emojiSearch : null);

                            if (target) {
                                target.focus();
                            }
                        });
                    });
                },

                closeMenus: function (backToText) {
                    this.colorOpen = false;
                    this.tableOpen = false;
                    this.emojiOpen = false;

                    if (backToText && editor) {
                        editor.commands.focus();
                    }
                },

                /* The table picker: hover or arrow keys pick the size. */
                tableSize: function (rows, cols) {
                    this.tableRows = Math.min(TABLE_MAX, Math.max(1, rows));
                    this.tableCols = Math.min(TABLE_MAX, Math.max(1, cols));
                },

                tableKey: function (event) {
                    var moves = {
                        ArrowDown: [1, 0],
                        ArrowUp: [-1, 0],
                        ArrowRight: [0, 1],
                        ArrowLeft: [0, -1],
                    };

                    if (moves[event.key]) {
                        event.preventDefault();
                        this.tableSize(this.tableRows + moves[event.key][0], this.tableCols + moves[event.key][1]);
                    } else if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        this.insertTable(this.tableRows, this.tableCols);
                    }
                },

                insertTable: function (rows, cols) {
                    this.tableOpen = false;

                    if (this.can('table')) {
                        editor.chain().focus().insertTable({ rows: rows, cols: cols, withHeaderRow: true }).run();
                    }
                },

                /* The emoji picker: the first matches for the search. */
                emojiResults: function () {
                    if (this.tick < 0 || ! editor || ! editor.storage.emoji) {
                        return [];
                    }

                    return findEmojis(editor.storage.emoji.emojis, this.emojiQuery.trim(), EMOJI_LIMIT).map(function (item) {
                        return { name: item.name, emoji: item.emoji, label: ':' + item.code + ':' };
                    });
                },

                pickEmoji: function (name) {
                    this.emojiOpen = false;

                    if (this.can('emoji')) {
                        editor.chain().focus().setEmoji(name).run();
                    }
                },

                /* Text colour and size live on the textStyle mark. */
                textStyle: function (attribute) {
                    if (this.tick < 0 || ! editor) {
                        return '';
                    }

                    return editor.getAttributes('textStyle')[attribute] || '';
                },

                setColor: function (color) {
                    this.colorOpen = false;

                    if (! this.can('color')) {
                        return;
                    }

                    var chain = editor.chain().focus();

                    (color ? chain.setColor(color) : chain.unsetColor()).run();
                },

                setFontSize: function (size) {
                    if (! this.can('font-size')) {
                        return;
                    }

                    var chain = editor.chain().focus();

                    (size ? chain.setFontSize(size) : chain.unsetFontSize()).run();
                },

                /* Link and image ask for their URL in a bar under the toolbar. */
                openPanel: function (kind) {
                    if (! this.can(kind)) {
                        return;
                    }

                    var self = this;

                    /* A selected image is edited in place. */
                    var current = editor.getAttributes(kind);

                    this.panelUrl = (kind === 'link' ? current.href : current.src) || '';
                    this.panelAlt = kind === 'image' ? (current.alt || '') : '';
                    this.panel = kind;
                    this.closeMenus(false);

                    this.$nextTick(function () {
                        self.$refs.panelInput.focus();
                        self.$refs.panelInput.select();
                    });
                },

                closePanel: function () {
                    this.panel = null;
                    this.panelUrl = '';
                    this.panelAlt = '';

                    if (editor) {
                        editor.commands.focus();
                    }
                },

                applyPanel: function () {
                    var url = (this.panelUrl || '').trim();

                    if (this.panel === 'link' && url === '') {
                        this.removeLink();

                        return;
                    }

                    /* "example.com" is a host, not a relative path. */
                    if (! /^([a-z][a-z0-9+.-]*:|[\/#?])/i.test(url)) {
                        url = 'https://' + url;
                    }

                    if (this.panel === 'link') {
                        editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
                    } else if (url !== '') {
                        editor.chain().focus().setImage({ src: url, alt: this.panelAlt.trim() || null }).run();
                    }

                    this.closePanel();
                },

                removeLink: function () {
                    editor.chain().focus().extendMarkRange('link').unsetLink().run();
                    this.closePanel();
                },

                /* Uploads ----------------------------------------------------- */

                canUpload: function () {
                    if (! uploads) {
                        return false;
                    }

                    return uploads.method ? !! this.$wire : !! uploads.url;
                },

                pickFile: function (kind) {
                    if (! this.canUpload() || ! editor || ! editor.isEditable) {
                        return;
                    }

                    var input = this.$refs.fileInput;
                    var images = (uploads.accept || []).filter(function (rule) {
                        return rule.indexOf('image/') === 0;
                    });

                    input.accept = (kind === 'image' ? (images.length ? images : ['image/*']) : (uploads.accept || [])).join(',');
                    input.click();
                },

                picked: function (event) {
                    var files = Array.prototype.slice.call(event.target.files || []);

                    event.target.value = '';
                    this.panel = null;
                    this.uploadFiles(files, null);
                },

                uploadFiles: function (files, pos) {
                    var self = this;

                    if (! this.canUpload()) {
                        return;
                    }

                    var rejected = [];

                    this.uploadError = '';

                    files.forEach(function (file) {
                        if (acceptsFile(file, uploads.accept)) {
                            self.uploadFile(file, pos);
                        } else {
                            rejected.push(file.name);
                        }
                    });

                    if (rejected.length) {
                        this.uploadError = message(rejected.length > 1 ? 'rejectedMany' : 'rejected', rejected.join(', '));
                    }
                },

                uploadFile: function (file, pos) {
                    var self = this;
                    var upload = { pos: pos === null || pos === undefined ? editor.state.selection.to : pos };

                    pending.push(upload);
                    this.uploading++;

                    this.sendFile(file).then(function (result) {
                        var url = typeof result === 'string' ? result : (result && result.url);

                        if (! url) {
                            throw new Error(message('failed', file.name));
                        }

                        self.insertFile(file, url, (result && result.name) || file.name, upload.pos);
                        self.$dispatch('aui-editor-uploaded', { url: url, name: file.name });
                    }).catch(function (error) {
                        self.uploadError = (error && error.message) || message('failed', file.name);
                        self.$dispatch('aui-editor-upload-failed', { name: file.name, message: self.uploadError });
                    }).then(function () {
                        pending.splice(pending.indexOf(upload), 1);
                        self.uploading = Math.max(0, self.uploading - 1);
                    });
                },

                /* An image becomes an image when the editor has them; anything
                   else becomes a link to the file, or its name as text. */
                insertFile: function (file, url, name, pos) {
                    if (! editor || destroyed) {
                        return;
                    }

                    var schema = editor.schema;
                    var content;

                    if (/^image\//.test(file.type) && schema.nodes.image) {
                        content = { type: 'image', attrs: { src: url, alt: name } };
                    } else {
                        content = { type: 'text', text: name };

                        if (schema.marks.link) {
                            content.marks = [{ type: 'link', attrs: { href: url } }];
                        }
                    }

                    pos = Math.min(Math.max(0, pos), editor.state.doc.content.size);

                    /* Focus stays wherever the user went while the file uploaded. */
                    editor.commands.insertContentAt(pos, content);
                },

                /* Resolves with the file's URL, or { url, name }. */
                sendFile: function (file) {
                    if (uploads.method) {
                        var wire = this.$wire;

                        /* One at a time, or a second file would replace the
                           first on the property before its method has run. */
                        var turn = wireQueue.then(function () {
                            return new Promise(function (resolve, reject) {
                                wire.upload(uploads.model, file, function () {
                                    Promise.resolve(wire[uploads.method]()).then(resolve, reject);
                                }, function () {
                                    reject(new Error(message('failed', file.name)));
                                });
                            });
                        });

                        wireQueue = turn.catch(function () {});

                        return turn;
                    }

                    var body = new FormData();

                    body.append('file', file);

                    var headers = csrfHeaders(this.$el);

                    headers.Accept = 'application/json';
                    headers['X-Requested-With'] = 'XMLHttpRequest';

                    return fetch(uploads.url, {
                        method: 'POST',
                        body: body,
                        headers: headers,
                        credentials: 'same-origin',
                    }).then(function (response) {
                        return response.json().catch(function () {
                            return {};
                        }).then(function (data) {
                            if (! response.ok) {
                                throw new Error((data && data.message) || message('failed', file.name));
                            }

                            return data;
                        });
                    });
                },
            };
        },

        /**
         * Modal / dialog.
         *
         * Open it from anywhere with a browser event:
         *   window.AvianUI.openModal('edit')                      // plain JS
         *   $dispatch('aui-modal-open', { name: 'edit' })         // Alpine
         *   $this->dispatch('aui-modal-open', name: 'edit');      // Livewire
         */
        auiModal: function (config) {
            config = config || {};

            return {
                open: config.open === true,
                name: config.name || null,
                closeOnEscape: config.closeOnEscape !== false,
                closeOnOverlay: config.closeOnOverlay !== false,
                locked: false,
                overlayId: ++overlayIds,
                returnFocus: null,

                init: function () {
                    var self = this;

                    this.$watch('open', function (value) {
                        if (value) {
                            self.lock();
                            self.focusIn();
                        } else {
                            self.unlock();
                            restoreFocus(self.returnFocus, self.$el);
                            self.returnFocus = null;
                        }
                    });

                    this.onOpen = function (event) {
                        if (self.name && eventName(event) === self.name) {
                            self.show();
                        }
                    };

                    this.onClose = function (event) {
                        var target = eventName(event);

                        if (! target || (self.name && target === self.name)) {
                            self.hide();
                        }
                    };

                    window.addEventListener('aui-modal-open', this.onOpen);
                    window.addEventListener('aui-modal-close', this.onClose);

                    if (this.open) {
                        this.lock();
                        this.focusIn();
                    }
                },

                destroy: function () {
                    window.removeEventListener('aui-modal-open', this.onOpen);
                    window.removeEventListener('aui-modal-close', this.onClose);

                    this.unlock();
                },

                /* Moves focus into the panel: onto an [autofocus] control when
                   there is one, otherwise the panel itself, so a screen reader
                   reads the dialog's name and Tab starts at its first control. */
                focusIn: function () {
                    var self = this;
                    var active = document.activeElement;

                    if (! this.$el.contains(active)) {
                        this.returnFocus = active;
                    }

                    /* A frame later, once x-show (and any transition) has
                       made the panel visible: hidden elements can't take focus. */
                    window.requestAnimationFrame(function () {
                        var panel = self.$refs.panel || self.$el;
                        var target = panel.querySelector('[autofocus]');

                        if (! self.open || panel.contains(document.activeElement)) {
                            return;
                        }

                        (target && focusables(panel).indexOf(target) !== -1 ? target : panel).focus({ preventScroll: true });
                    });
                },

                /* Only the dialog on top keeps Tab in; a confirm above it
                   handles its own. */
                trap: function (event) {
                    if (! this.open || (confirmHost && confirmHost.open)) {
                        return;
                    }

                    if (overlays.length && overlays[overlays.length - 1] !== this.overlayId) {
                        return;
                    }

                    trapTab(event, this.$refs.panel || this.$el);
                },

                lock: function () {
                    if (! this.locked) {
                        this.locked = true;
                        overlays.push(this.overlayId);
                        lockScroll();
                    }
                },

                unlock: function () {
                    if (this.locked) {
                        this.locked = false;
                        var index = overlays.indexOf(this.overlayId);

                        if (index !== -1) {
                            overlays.splice(index, 1);
                        }
                        unlockScroll();
                    }
                },

                show: function () {
                    this.open = true;
                },

                hide: function () {
                    this.open = false;
                },

                toggle: function () {
                    this.open = ! this.open;
                },

                escape: function () {
                    /* Esc answers a confirm dialog on top first. */
                    if (confirmHost && confirmHost.open) {
                        return;
                    }

                    /* A modal opened from a drawer (or another modal) closes on its own. */
                    if (overlays.length && overlays[overlays.length - 1] !== this.overlayId) {
                        return;
                    }

                    if (this.closeOnEscape) {
                        this.hide();
                    }
                },

                overlay: function (event) {
                    if (this.closeOnOverlay && event.target === event.currentTarget) {
                        this.hide();
                    }
                },
            };
        },

        /**
         * Shared confirmation dialog (<x-avian::confirm>).
         *
         *   window.AvianUI.confirm({ message: 'Delete?' }).then(ok => ...)   // plain JS
         *   $dispatch('aui-confirm', { message: 'Delete?', event: 'go' })   // Alpine
         *   $this->dispatch('aui-confirm', message: 'Delete?', event: 'go'); // Livewire
         *
         * With `event`, a yes dispatches that browser event (with `params` as
         * its detail), which a Livewire #[On] listener picks up.
         *
         * With `loading`, a yes keeps the dialog open with a spinner on the
         * confirm button until the work it started is done: the Livewire
         * requests it triggered, or a page navigation (which never returns).
         * An `action` function implies `loading` and is waited on as well:
         *
         *   AvianUI.confirm({ message: 'Delete?', action: () => $wire.delete(5) })
         */
        auiConfirm: function (config) {
            config = config || {};

            var defaults = {
                title: config.title || 'Are you sure?',
                message: '',
                confirmText: config.confirmText || 'Confirm',
                cancelText: config.cancelText || 'Cancel',
                variant: config.variant || 'danger',
            };

            return {
                open: false,
                busy: false,
                leaving: false,
                current: Object.assign({}, defaults),
                resolve: null,
                loading: config.loading === true,
                action: null,
                turn: 0,
                returnFocus: null,

                init: function () {
                    var self = this;

                    confirmHost = this;

                    /* A navigation the yes started keeps the dialog busy until
                       the page goes; coming back from the bfcache lets go. */
                    this.onLeave = function () {
                        if (self.busy) {
                            self.leaving = true;
                        }
                    };

                    this.onReturn = function (event) {
                        if (event.persisted && self.busy) {
                            self.finish();
                        }
                    };

                    window.addEventListener('beforeunload', this.onLeave);
                    window.addEventListener('pageshow', this.onReturn);

                    this.onAsk = function (event) {
                        var detail = event.detail;

                        /* Livewire wraps positional dispatch params in an array. */
                        if (detail && Array.isArray(detail.params) && typeof detail.params[0] === 'object' && ! detail.message) {
                            detail = detail.params[0];
                        }

                        detail = typeof detail === 'string' ? { message: detail } : (detail || {});

                        self.ask(detail).then(function (ok) {
                            if (ok && detail.event) {
                                window.dispatchEvent(new CustomEvent(detail.event, { detail: detail.params || {} }));
                            }
                        });
                    };

                    window.addEventListener('aui-confirm', this.onAsk);
                },

                destroy: function () {
                    window.removeEventListener('aui-confirm', this.onAsk);
                    window.removeEventListener('beforeunload', this.onLeave);
                    window.removeEventListener('pageshow', this.onReturn);

                    if (confirmHost === this) {
                        confirmHost = null;
                    }

                    this.answer(false);
                    this.finish();
                },

                get icon() {
                    return {
                        danger: 'fas fa-triangle-exclamation',
                        warning: 'fas fa-circle-exclamation',
                        success: 'fas fa-circle-check',
                        info: 'fas fa-circle-info',
                    }[this.current.variant] || 'fas fa-circle-question';
                },

                ask: function (options) {
                    var self = this;
                    var picked = {};

                    /* A second question replaces the first, which counts as a
                       no, and takes over from one still busy. */
                    this.answer(false);
                    this.finish();

                    Object.keys(defaults).forEach(function (key) {
                        if (options[key] !== undefined && options[key] !== null && options[key] !== '') {
                            picked[key] = String(options[key]);
                        }
                    });

                    this.current = Object.assign({}, defaults, picked);
                    this.action = typeof options.action === 'function' ? options.action : null;
                    this.loading = this.action !== null || (
                        options.loading === undefined || options.loading === null
                            ? config.loading === true
                            : options.loading !== false && options.loading !== 'false'
                    );
                    if (! this.$el.contains(document.activeElement)) {
                        this.returnFocus = document.activeElement;
                    }

                    this.open = true;
                    lockScroll();

                    /* Focus the safe choice, so a stray Enter never confirms. */
                    this.$nextTick(function () {
                        if (self.$refs.cancel) {
                            self.$refs.cancel.focus();
                        }
                    });

                    return new Promise(function (resolve) {
                        self.resolve = resolve;
                    });
                },

                answer: function (ok) {
                    if (! this.resolve) {
                        return;
                    }

                    var self = this;
                    var resolve = this.resolve;

                    this.resolve = null;

                    if (ok !== true || ! this.loading) {
                        this.close();
                        resolve(ok === true);

                        return;
                    }

                    var turn = ++this.turn;
                    var work = this.action ? Promise.resolve().then(this.action) : null;

                    this.busy = true;
                    this.leaving = false;

                    /* Resolving first lets the caller start its work (replay a
                       click, dispatch the event) before we wait on it. */
                    resolve(true);

                    Promise.resolve(work)
                        .catch(function (error) {
                            console.error(error);
                        })
                        .then(livewireSettled)
                        .then(function () {
                            if (turn === self.turn && ! self.leaving) {
                                self.finish();
                            }
                        });
                },

                /* Closes a busy dialog once its work is done. */
                finish: function () {
                    if (! this.busy) {
                        return;
                    }

                    this.turn++;
                    this.busy = false;
                    this.leaving = false;
                    this.close();
                },

                close: function () {
                    this.open = false;
                    unlockScroll();
                    restoreFocus(this.returnFocus, this.$el);
                    this.returnFocus = null;
                },

                trap: function (event) {
                    if (this.open) {
                        trapTab(event, this.$el);
                    }
                },
            };
        },

        /**
         * Toast stack (<x-avian::toasts>).
         *
         *   window.AvianUI.toast('Saved.', 'success')                        // plain JS
         *   $dispatch('aui-toast', { message: 'Saved.' })                    // Alpine
         *   $this->dispatch('aui-toast', message: 'Saved.', variant: 'info'); // Livewire
         *
         * Each toast closes itself after `duration` ms (0 keeps it open); hover
         * or focus pauses the timer so it never vanishes while being read.
         */
        auiToasts: function (config) {
            config = config || {};

            var icons = {
                success: 'fas fa-circle-check',
                warning: 'fas fa-triangle-exclamation',
                danger: 'fas fa-circle-exclamation',
                info: 'fas fa-circle-info',
                neutral: 'fas fa-bell',
            };

            var nextId = 1;

            return {
                toasts: [],
                duration: typeof config.duration === 'number' ? config.duration : 5000,
                max: typeof config.max === 'number' && config.max > 0 ? config.max : 5,

                init: function () {
                    var self = this;

                    toastHost = this;

                    this.onToast = function (event) {
                        var detail = event.detail;

                        /* Livewire wraps positional dispatch params in an array. */
                        if (detail && Array.isArray(detail.params) && ! detail.message) {
                            detail = typeof detail.params[0] === 'string'
                                ? { message: detail.params[0], variant: detail.params[1] }
                                : detail.params[0];
                        }

                        self.add(typeof detail === 'string' ? { message: detail } : (detail || {}));
                    };

                    window.addEventListener('aui-toast', this.onToast);

                    (config.toasts || []).concat(toastQueue.splice(0)).forEach(function (options) {
                        self.add(options);
                    });
                },

                destroy: function () {
                    window.removeEventListener('aui-toast', this.onToast);

                    this.toasts.forEach(function (item) {
                        clearTimeout(item.timer);
                    });

                    if (toastHost === this) {
                        toastHost = null;
                    }
                },

                add: function (options) {
                    options = options || {};

                    var variant = options.variant === 'error' ? 'danger' : (options.variant || 'success');
                    var duration = typeof options.duration === 'number' ? options.duration : this.duration;
                    var message = options.message === undefined || options.message === null ? '' : String(options.message);
                    var title = options.title ? String(options.title) : '';

                    if (message === '' && title === '') {
                        return null;
                    }

                    var item = {
                        id: nextId++,
                        variant: variant,
                        title: title,
                        message: message,
                        icon: options.icon === false ? null : (options.icon || icons[variant] || icons.info),
                        dismissible: options.dismissible !== false,
                        duration: Math.max(0, duration),
                        remaining: Math.max(0, duration),
                        visible: true,
                        paused: false,
                        timer: null,
                        startedAt: 0,
                    };

                    this.toasts.push(item);

                    /* Past the cap, the oldest still showing makes room. */
                    var showing = this.toasts.filter(function (t) { return t.visible; });

                    if (showing.length > this.max) {
                        this.dismiss(showing[0].id);
                    }

                    this.schedule(this.find(item.id));

                    return item.id;
                },

                find: function (id) {
                    for (var i = 0; i < this.toasts.length; i++) {
                        if (this.toasts[i].id === id) {
                            return this.toasts[i];
                        }
                    }

                    return null;
                },

                schedule: function (item) {
                    var self = this;

                    if (! item || item.duration === 0) {
                        return;
                    }

                    item.startedAt = Date.now();
                    item.timer = setTimeout(function () {
                        self.dismiss(item.id);
                    }, item.remaining);
                },

                pause: function (item) {
                    if (item.duration === 0 || item.paused || ! item.visible) {
                        return;
                    }

                    clearTimeout(item.timer);
                    item.remaining = Math.max(0, item.remaining - (Date.now() - item.startedAt));
                    item.paused = true;
                },

                resume: function (item) {
                    if (! item.paused || ! item.visible) {
                        return;
                    }

                    item.paused = false;
                    this.schedule(item);
                },

                dismiss: function (id) {
                    var self = this;
                    var item = this.find(id);

                    if (! item || ! item.visible) {
                        return;
                    }

                    clearTimeout(item.timer);
                    item.visible = false;

                    /* Leave time for the leave transition before dropping it. */
                    setTimeout(function () {
                        self.toasts = self.toasts.filter(function (t) { return t.id !== id; });
                    }, 250);
                },

                clear: function () {
                    var self = this;

                    this.toasts.forEach(function (item) {
                        self.dismiss(item.id);
                    });
                },
            };
        },

        /** Accordion: tracks which <x-avian::accordion.item> keys are open. */
        auiAccordion: function (config) {
            config = config || {};

            return {
                multiple: config.multiple === true,
                active: [],

                isOpen: function (key) {
                    return this.active.indexOf(key) !== -1;
                },

                expand: function (key) {
                    if (this.isOpen(key)) {
                        return;
                    }

                    this.active = this.multiple ? this.active.concat([key]) : [key];
                },

                collapse: function (key) {
                    this.active = this.active.filter(function (item) {
                        return item !== key;
                    });
                },

                toggle: function (key) {
                    this.isOpen(key) ? this.collapse(key) : this.expand(key);
                },
            };
        },

        /**
         * Expandable table row: shows and hides the detail <tr> rendered
         * straight after it by <x-avian::table.row>.
         */
        auiTableRow: function (config) {
            config = config || {};

            return {
                open: config.expanded === true,

                init: function () {
                    var self = this;

                    this.sync();

                    this.$watch('open', function () {
                        self.sync();
                    });
                },

                details: function () {
                    var next = this.$el.nextElementSibling;

                    return next && next.classList.contains('aui-table-details') ? next : null;
                },

                sync: function () {
                    var details = this.details();

                    if (details) {
                        details.hidden = ! this.open;
                    }
                },

                toggle: function () {
                    this.open = ! this.open;
                },

                /* A clickable row ignores clicks meant for its own controls,
                   and a click that ends a text selection. */
                clickRow: function (event) {
                    if (event.target.closest('a, button, input, select, textarea, label, [data-no-toggle]')) {
                        return;
                    }

                    if (window.getSelection && String(window.getSelection()) !== '') {
                        return;
                    }

                    this.toggle();
                },
            };
        },

        /**
         * Frozen columns (<x-avian::table sticky-columns="2">). The cells of
         * the first `start` and last `end` columns stick to the edges of the
         * scroll box, each offset by the widths of the frozen columns before
         * it. Colspans and rowspans are laid out on a grid first, so a grouped
         * heading freezes with the columns under it.
         *
         * Also the data-table tools: `selected` holds the values of the
         * checked rows (table.select), and `hidden` the columns switched off
         * in the column menu, remembered in localStorage under `storage`.
         *
         * Runs again whenever the table resizes or its rows change, which also
         * puts the offsets and hidden columns back after a Livewire update
         * strips them.
         */
        auiTable: function (config) {
            config = config || {};

            function storedColumns() {
                if (! config.storage) {
                    return null;
                }

                try {
                    var stored = JSON.parse(window.localStorage.getItem(config.storage) || 'null');

                    return Array.isArray(stored) ? stored.filter(function (index) { return typeof index === 'number'; }) : null;
                } catch (e) {
                    return null;
                }
            }

            return {
                start: Math.max(0, parseInt(config.start, 10) || 0),
                end: Math.max(0, parseInt(config.end, 10) || 0),
                selected: [],
                hidden: storedColumns() || (Array.isArray(config.hidden) ? config.hidden.slice() : []),
                columnsOpen: false,
                rows: 0,

                /* Declared so they stay on this table: Alpine writes an
                   undeclared property onto the outermost component. */
                table: null,
                schedule: null,
                watcher: null,
                resizer: null,

                init: function () {
                    var self = this;
                    var queued = false;

                    this.schedule = function () {
                        if (queued) {
                            return;
                        }

                        queued = true;

                        window.requestAnimationFrame(function () {
                            queued = false;
                            self.freeze();
                        });
                    };

                    this.table = this.$el.querySelector('table');

                    if (! this.table) {
                        return;
                    }

                    /* freeze() only writes what changed, so its own writes
                       settle after one more pass instead of looping. */
                    this.watcher = new MutationObserver(this.schedule);
                    this.watcher.observe(this.table, {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['class', 'style', 'colspan', 'rowspan', 'hidden'],
                    });

                    if (window.ResizeObserver) {
                        this.resizer = new ResizeObserver(this.schedule);
                        this.resizer.observe(this.table);
                        this.resizer.observe(this.$el);
                    }

                    this.freeze();
                },

                destroy: function () {
                    if (this.watcher) {
                        this.watcher.disconnect();
                    }

                    if (this.resizer) {
                        this.resizer.disconnect();
                    }
                },

                /* Every cell with the first and last grid column it covers. */
                layout: function () {
                    var rows = this.table.rows;
                    var taken = [];
                    var cells = [];
                    var count = 0;
                    var reach = 0;

                    for (var r = 0; r < rows.length; r++) {
                        var column = 0;

                        taken[r] = taken[r] || [];

                        for (var c = 0; c < rows[r].cells.length; c++) {
                            var cell = rows[r].cells[c];
                            var span = Math.max(1, cell.colSpan || 1);
                            var down = cell.rowSpan > 0 ? cell.rowSpan : rows.length - r;

                            while (taken[r][column]) {
                                column++;
                            }

                            for (var y = r; y < r + down; y++) {
                                taken[y] = taken[y] || [];

                                for (var x = column; x < column + span; x++) {
                                    taken[y][x] = true;
                                }
                            }

                            cells.push({ cell: cell, first: column, last: column + span - 1 });

                            /* Only single cells count the columns: a catch-all
                               colspan (an empty state, a detail row) can be
                               far wider than the table. */
                            if (span === 1) {
                                count = Math.max(count, column + 1);
                            }

                            reach = Math.max(reach, column + span);
                            column += span;
                        }
                    }

                    return { cells: cells, count: count || reach };
                },

                /* Values of the row checkboxes now in the table. `rows` is
                   read so the select-all box updates when rows change. */
                rowValues: function () {
                    void this.rows;

                    if (! this.table) {
                        return [];
                    }

                    return Array.prototype.filter.call(this.table.querySelectorAll('.aui-table-select-input'), function (input) {
                        return ! input.disabled;
                    }).map(function (input) {
                        return input.value;
                    });
                },

                allChecked: function () {
                    var values = this.rowValues();
                    var selected = this.selected.map(String);

                    return values.length > 0 && values.every(function (value) {
                        return selected.indexOf(value) !== -1;
                    });
                },

                someChecked: function () {
                    var selected = this.selected.map(String);

                    return ! this.allChecked() && this.rowValues().some(function (value) {
                        return selected.indexOf(value) !== -1;
                    });
                },

                /* Select-all works on the rows shown: ids chosen on other
                   pages stay chosen. */
                toggleAll: function (on) {
                    var values = this.rowValues();
                    var kept = this.selected.filter(function (value) {
                        return values.indexOf(String(value)) === -1;
                    });

                    this.selected = on ? kept.concat(values) : kept;
                },

                selectedText: function () {
                    return String(config.selectedLabel || ':count selected').replace(':count', this.selected.length);
                },

                isHidden: function (index) {
                    return this.hidden.indexOf(index) !== -1;
                },

                toggleColumn: function (index) {
                    this.hidden = this.isHidden(index)
                        ? this.hidden.filter(function (item) { return item !== index; })
                        : this.hidden.concat([index]);

                    if (config.storage) {
                        try {
                            window.localStorage.setItem(config.storage, JSON.stringify(this.hidden));
                        } catch (e) {}
                    }

                    this.freeze();
                },

                freeze: function () {
                    if (! this.table) {
                        return;
                    }

                    var grid = this.layout();
                    var count = grid.count;
                    var widths = [];
                    var hidden = this.hidden;

                    /* A cell goes when every column it covers is switched
                       off; a wide one (an empty state) stays. */
                    grid.cells.forEach(function (item) {
                        var off = hidden.length > 0;

                        for (var column = item.first; off && column <= item.last; column++) {
                            off = hidden.indexOf(column) !== -1;
                        }

                        setClass(item.cell, 'aui-table-col-hidden', off);
                    });

                    if (this.rows !== grid.cells.length) {
                        this.rows = grid.cells.length;
                    }

                    grid.cells.forEach(function (item) {
                        if (item.first === item.last && widths[item.first] === undefined) {
                            var width = item.cell.getBoundingClientRect().width;

                            if (width > 0) {
                                widths[item.first] = width;
                            }
                        }
                    });

                    var left = [];
                    var right = [];
                    var sum = 0;

                    /* left[count] is the whole table, which the room check reads. */
                    for (var i = 0; i <= count; i++) {
                        left[i] = sum;
                        sum += widths[i] || 0;
                    }

                    sum = 0;

                    for (var j = count - 1; j >= 0; j--) {
                        right[j] = sum;
                        sum += widths[j] || 0;
                    }

                    var start = Math.min(this.start, count);
                    var end = Math.min(this.end, count - start);
                    var room = this.$root.clientWidth * 0.6;

                    /* On a screen too narrow to show anything next to them,
                       frozen columns let go: the end ones first. */
                    if (end > 0 && left[start] + left[count] - left[count - end] > room) {
                        end = 0;
                    }

                    if (start > 0 && left[start] > room) {
                        start = 0;
                    }

                    grid.cells.forEach(function (item) {
                        var cell = item.cell;
                        var last = Math.min(item.last, count - 1);
                        var atStart = start > 0 && last < start;
                        var atEnd = ! atStart && end > 0 && item.first >= count - end;

                        setClass(cell, 'aui-table-sticky-col', atStart || atEnd);
                        setClass(cell, 'aui-table-sticky-edge-start', atStart && last === start - 1);
                        setClass(cell, 'aui-table-sticky-edge-end', atEnd && item.first === count - end);
                        setStyle(cell, 'left', atStart ? left[item.first] + 'px' : '');
                        setStyle(cell, 'right', atEnd ? right[last] + 'px' : '');
                    });
                },
            };
        },

        /** Collapsible card: folds <x-avian::card collapsible> into its header. */
        auiCard: function (config) {
            config = config || {};

            return {
                collapsed: config.collapsed === true,
                persist: config.persist || null,

                init: function () {
                    if (! this.persist) {
                        return;
                    }

                    try {
                        var stored = window.localStorage.getItem('aui-card:' + this.persist);

                        if (stored === 'collapsed' || stored === 'expanded') {
                            this.collapsed = stored === 'collapsed';
                        }
                    } catch (error) {
                        /* Storage unavailable: keep the server-rendered state. */
                    }
                },

                toggle: function () {
                    this.collapsed ? this.expand() : this.collapse();
                },

                expand: function () {
                    this.set(false);
                },

                collapse: function () {
                    this.set(true);
                },

                set: function (collapsed) {
                    if (this.collapsed === collapsed) {
                        return;
                    }

                    this.collapsed = collapsed;

                    if (this.persist) {
                        try {
                            window.localStorage.setItem('aui-card:' + this.persist, collapsed ? 'collapsed' : 'expanded');
                        } catch (error) {
                            /* Storage unavailable: the choice lasts for this page only. */
                        }
                    }

                    this.$dispatch('aui-card-toggled', { collapsed: collapsed });
                },

                /** Header clicks toggle too, unless they land on a control inside it. */
                headerClick: function (event) {
                    if (event.target.closest('a, button, input, select, textarea, label, [role="button"], .aui-card-actions')) {
                        return;
                    }

                    this.toggle();
                },
            };
        },

        /** Dropdown menu. */
        auiDropdown: function (config) {
            config = config || {};

            return {
                open: config.open === true,
                closeOnSelect: config.closeOnSelect !== false,
                align: config.align || 'left',
                top: 0,
                left: 0,

                /* The menu is position: fixed so a scrolling ancestor (a table
                   wrapper, a card) cannot clip it. Scroll events don't bubble,
                   so listen in the capture phase to follow any scroller. */
                init: function () {
                    var self = this;

                    this.follow = function () {
                        if (self.open) {
                            self.reposition();
                        }
                    };

                    window.addEventListener('scroll', this.follow, true);
                    window.addEventListener('resize', this.follow);

                    if (this.open) {
                        this.$nextTick(function () {
                            self.reposition();
                        });
                    }
                },

                destroy: function () {
                    window.removeEventListener('scroll', this.follow, true);
                    window.removeEventListener('resize', this.follow);
                },

                reposition: function () {
                    var trigger = this.$refs.trigger;
                    var menu = this.$refs.menu;

                    if (! trigger || ! menu) {
                        return;
                    }

                    var rect = trigger.getBoundingClientRect();
                    var width = menu.offsetWidth;
                    var height = menu.offsetHeight;
                    var top = rect.bottom + 6;
                    var left = this.align === 'right' ? rect.right - width : rect.left;

                    /* Open upwards when there is no room below but there is above. */
                    if (top + height > window.innerHeight && rect.top - 6 - height >= 0) {
                        top = rect.top - 6 - height;
                    }

                    this.top = top;
                    this.left = Math.max(4, Math.min(left, window.innerWidth - width - 4));
                },

                toggle: function () {
                    if (this.open) {
                        this.hide();
                    } else {
                        this.show();
                    }
                },

                show: function () {
                    var self = this;

                    this.open = true;

                    /* Measure once the menu is displayed. */
                    this.$nextTick(function () {
                        self.reposition();
                    });
                },

                hide: function () {
                    this.open = false;
                },

                /* Esc from inside an open menu closes only the menu, not a
                   modal or drawer around it, and hands focus back. */
                escape: function (event) {
                    if (! this.open) {
                        return;
                    }

                    event.stopPropagation();
                    this.hide();

                    var trigger = this.$refs.trigger;
                    var target = trigger && (trigger.matches('button, a') ? trigger : trigger.querySelector('button, a, [tabindex]'));

                    if (target) {
                        target.focus();
                    }
                },

                select: function () {
                    if (this.closeOnSelect) {
                        this.open = false;
                    }
                },
            };
        },

        /** Tab set. */
        auiTabs: function (config) {
            config = config || {};

            return {
                active: config.active || null,

                select: function (tab) {
                    this.active = tab;

                    this.$dispatch('aui-tab-changed', { tab: tab });
                },

                isActive: function (tab) {
                    return this.active === tab;
                },
            };
        },

        /**
         * Data list: switches its items between a list and a grid layout.
         *
         * `persist` names a localStorage key that remembers the viewer's
         * choice across page loads. Storage can be unavailable (private mode,
         * blocked site data), so every access is guarded and the server-side
         * `view` simply stays in place when it fails.
         */
        auiDatalist: function (config) {
            config = config || {};

            return {
                view: config.view === 'grid' ? 'grid' : 'list',
                persist: config.persist || null,

                init: function () {
                    if (! this.persist) {
                        return;
                    }

                    try {
                        var stored = window.localStorage.getItem('aui-datalist:' + this.persist);

                        if (stored === 'list' || stored === 'grid') {
                            this.view = stored;
                        }
                    } catch (error) {
                        /* Storage unavailable: keep the server-rendered view. */
                    }
                },

                set: function (view) {
                    if (view !== 'list' && view !== 'grid') {
                        return;
                    }

                    this.view = view;

                    if (this.persist) {
                        try {
                            window.localStorage.setItem('aui-datalist:' + this.persist, view);
                        } catch (error) {
                            /* Storage unavailable: the choice lasts for this page only. */
                        }
                    }

                    this.$dispatch('aui-view-changed', { view: view });
                },
            };
        },

        /** Dismissible element (alerts, banners). */
        auiDismiss: function (config) {
            config = config || {};

            return {
                visible: config.visible !== false,

                dismiss: function () {
                    this.visible = false;

                    this.$dispatch('aui-dismissed');
                },
            };
        },

        /**
         * Searchable select (combobox).
         *
         * A `<select>` replacement with a search box. By default it filters
         * client-side, against the rendered option labels. Pass a
         * `searchProperty` (Livewire only) to hand filtering to the server
         * instead — the parent returns an already-filtered option list, so
         * `filter()` becomes a no-op and the search input binds with
         * `wire:model` directly.
         *
         * With `taggable`, a search term that matches no option label can be
         * picked as a value of its own, and reopening prefills the search box
         * with the current label so it can be edited.
         *
         * The dropdown is teleported to <body> and positioned from the
         * trigger's bounding rect, so it never gets clipped by an
         * `overflow: hidden` ancestor (a card, for instance).
         */
        auiSearchableSelect: function (config) {
            config = config || {};

            return {
                open: false,
                search: '',
                property: config.property || null,
                searchProperty: config.searchProperty || null,
                labels: config.labels || {},
                localValue: config.value || null,
                taggable: config.taggable === true,
                createText: config.createText || 'Add ":term"',

                /* True while the search box still holds the prefilled label
                   of a taggable select, i.e. the user has not typed yet. */
                pristine: false,

                top: 0,
                left: 0,
                width: 0,
                maxHeight: 280,
                sizeObserver: null,

                /* Seeds come from data-* attributes rather than the x-data
                   expression, so it stays constant across Livewire morphs
                   and Alpine never re-initialises (and forgets) the cache. */
                init: function () {
                    var dataset = this.$el.dataset;

                    if (dataset.auiValue) {
                        this.localValue = dataset.auiValue;
                    }

                    if (dataset.auiLabels) {
                        try {
                            Object.assign(this.labels, JSON.parse(dataset.auiLabels));
                        } catch (e) {}
                    }

                    /* Capture phase, so scrolling any ancestor (a modal body,
                       a table wrapper) keeps the fixed dropdown anchored. */
                    var self = this;

                    this.follow = function () {
                        if (self.open) {
                            self.reposition();
                        }
                    };

                    window.addEventListener('scroll', this.follow, true);
                    window.addEventListener('resize', this.follow);
                },

                destroy: function () {
                    window.removeEventListener('scroll', this.follow, true);
                    window.removeEventListener('resize', this.follow);

                    if (this.sizeObserver) {
                        this.sizeObserver.disconnect();
                    }
                },

                /* Read through $wire so a server-side change reaches the
                   label too; falls back to local state when there is no
                   wire:model. */
                get selectedValue() {
                    var raw = this.property ? this.$wire.$get(this.property) : this.localValue;

                    return raw === null || raw === undefined || raw === '' ? null : String(raw);
                },

                get selectedLabel() {
                    var value = this.selectedValue;

                    if (value === null) {
                        return null;
                    }

                    return this.labels[value] ?? (this.taggable ? value : null);
                },

                get term() {
                    return (this.search || '').trim();
                },

                /* Offer the typed text as a new value unless it already names
                   an option (or the current selection). */
                get canCreate() {
                    var term = this.term.toLowerCase();

                    if (! this.taggable || this.pristine || term === '') {
                        return false;
                    }

                    if (this.selectedLabel !== null && this.selectedLabel.toLowerCase() === term) {
                        return false;
                    }

                    return ! this.options().some(function (item) {
                        return (item.dataset.label || item.textContent || '').trim().toLowerCase() === term;
                    });
                },

                get createLabel() {
                    return this.createText.replace(':term', this.term);
                },

                remember: function (value, label) {
                    if (value === null || value === '') {
                        return;
                    }

                    this.labels[String(value)] = label;
                },

                isSelected: function (value) {
                    return this.selectedValue !== null && this.selectedValue === String(value);
                },

                items: function () {
                    return this.$refs.list ? Array.from(this.$refs.list.querySelectorAll('.aui-combobox-item')) : [];
                },

                /* Every row but the taggable "Add …" one, whose visibility
                   is bound to `canCreate` rather than set by `filter()`. */
                options: function () {
                    return this.items().filter(function (item) {
                        return ! item.classList.contains('aui-combobox-create');
                    });
                },

                visibleItems: function () {
                    return this.items().filter(function (item) {
                        return ! item.hidden;
                    });
                },

                typed: function (value) {
                    this.search = value;
                    this.pristine = false;
                    this.filter();
                },

                filter: function () {
                    if (this.searchProperty) {
                        return;
                    }

                    var term = this.search.trim().toLowerCase();
                    var visible = 0;

                    this.options().forEach(function (item) {
                        var text = (item.dataset.label || item.textContent || '').toLowerCase();
                        item.hidden = term !== '' && text.indexOf(term) === -1;
                        item.classList.remove('is-highlighted');

                        if (! item.hidden) {
                            visible++;
                        }
                    });

                    if (this.$refs.empty) {
                        this.$refs.empty.hidden = visible > 0 || this.canCreate;
                    }
                },

                /* Observe the list lazily: the teleported dropdown does not
                   exist yet when init() runs. */
                watchSize: function () {
                    if (! this.sizeObserver) {
                        this.sizeObserver = observeDropdown(this);
                    }
                },

                reposition: function () {
                    var place = placeDropdown(this.$refs.trigger, this.$refs.dropdown, this.$refs.list);

                    this.top = place.top;
                    this.left = place.left;
                    this.width = place.width;
                    this.maxHeight = place.maxHeight;
                },

                toggle: function () {
                    if (this.open) {
                        this.close();

                        return;
                    }

                    var self = this;

                    this.reposition();
                    this.open = true;

                    if (! this.searchProperty) {
                        this.search = '';
                        this.filter();
                    }

                    /* Prefill after filtering so the full list still shows;
                       the text is selected, so typing replaces it. */
                    var prefill = this.taggable && this.selectedLabel !== null
                        && ! (this.$refs.search && this.$refs.search.value);

                    if (prefill) {
                        this.search = this.selectedLabel;
                        this.pristine = true;
                    }

                    /* Measure again once the dropdown is displayed. */
                    this.$nextTick(function () {
                        self.watchSize();
                        self.reposition();

                        if (self.$refs.search) {
                            if (prefill) {
                                self.$refs.search.value = self.selectedLabel;
                            }

                            self.$refs.search.focus();

                            if (prefill) {
                                self.$refs.search.select();
                            }
                        }
                    });
                },

                close: function () {
                    this.open = false;

                    /* An untouched prefill is not a search the next open
                       should inherit. */
                    if (this.pristine) {
                        this.pristine = false;
                        this.search = '';

                        if (this.$refs.search) {
                            this.$refs.search.value = '';
                        }
                    }
                },

                create: function () {
                    var term = this.term;

                    if (term !== '') {
                        this.choose(term, term);
                    }
                },

                clear: function () {
                    if (this.selectedValue === null) {
                        return;
                    }

                    this.localValue = null;
                    this.write('');
                    this.$dispatch('aui-cleared');
                    this.$refs.trigger.focus();
                },

                /* Written through the hidden input so every wire:model
                   modifier keeps behaving as usual. */
                write: function (value) {
                    this.$refs.input.value = value;
                    this.$refs.input.dispatchEvent(new Event('input', { bubbles: true }));
                    this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                },

                choose: function (value, label) {
                    this.remember(value, label);
                    this.localValue = String(value);
                    this.pristine = false;

                    /* Queued deferred so it rides along with the request the
                       value change fires — the next open starts from the
                       full list again. */
                    if (this.searchProperty) {
                        this.$wire.$set(this.searchProperty, '', false);

                        if (this.$refs.search) {
                            this.$refs.search.value = '';
                        }
                    }

                    this.search = '';

                    /* Like a native select, picking the current option again
                       changes nothing: no input / change event, so no form
                       submit or Livewire request. */
                    if (this.$refs.input.value !== String(value)) {
                        this.write(value);
                    }

                    this.close();
                    this.$refs.trigger.focus();
                },

                move: function (step) {
                    var items = this.visibleItems();

                    if (! items.length) {
                        return;
                    }

                    var current = items.findIndex(function (item) {
                        return item.classList.contains('is-highlighted');
                    });
                    var next = current === -1
                        ? (step > 0 ? 0 : items.length - 1)
                        : (current + step + items.length) % items.length;

                    items.forEach(function (item) {
                        item.classList.remove('is-highlighted');
                    });
                    items[next].classList.add('is-highlighted');
                    items[next].scrollIntoView({ block: 'nearest' });
                },

                chooseHighlighted: function () {
                    var items = this.visibleItems();
                    var highlighted = this.$refs.list && this.$refs.list.querySelector('.aui-combobox-item.is-highlighted');

                    /* Enter on an untouched prefill keeps the current value. */
                    if (! highlighted && this.pristine) {
                        this.close();
                        this.$refs.trigger.focus();

                        return;
                    }

                    var item = highlighted || items[0];

                    if (item) {
                        item.click();
                    }
                },
            };
        },

        /**
         * Searchable select that picks several values. With `taggable`, a
         * search term that matches no option label can be added as a value
         * of its own.
         */
        auiMultiSelect: function (config) {
            config = config || {};

            return {
                open: false,
                search: '',
                values: [],
                labels: {},
                /* Values added by typing (taggable), so Backspace can tell
                   them apart from picked options a server search has
                   filtered out of the list. */
                tags: {},
                max: config.max || null,
                searchProperty: config.searchProperty || null,
                taggable: config.taggable === true,
                createText: config.createText || 'Add ":term"',

                top: 0,
                left: 0,
                width: 0,
                maxHeight: 280,
                sizeObserver: null,

                /* Seeds come from data-* attributes so the x-data expression
                   stays constant across Livewire morphs. Scroll listening
                   runs in the capture phase, so the dropdown also follows a
                   scrolling ancestor such as a table wrapper. */
                init: function () {
                    var self = this;
                    var dataset = this.$el.dataset;

                    try {
                        Object.assign(this.labels, JSON.parse(dataset.auiLabels || '{}'));
                    } catch (e) {}

                    try {
                        this.values = this.normalize(JSON.parse(dataset.auiValues || '[]'));
                    } catch (e) {}

                    this.follow = function () {
                        if (self.open) {
                            self.reposition();
                        }
                    };

                    window.addEventListener('scroll', this.follow, true);
                    window.addEventListener('resize', this.follow);

                    /* x-modelable hands over whatever the server holds. An
                       array is kept as is, even one of integers: rewriting it
                       as strings would sync straight back to a `.live` model.
                       So every comparison below goes through String(). */
                    this.$watch('values', function (value) {
                        if (! Array.isArray(value)) {
                            self.values = self.normalize(value);
                        }
                    });
                },

                destroy: function () {
                    window.removeEventListener('scroll', this.follow, true);
                    window.removeEventListener('resize', this.follow);

                    if (this.sizeObserver) {
                        this.sizeObserver.disconnect();
                    }
                },

                normalize: function (value) {
                    if (value === null || value === undefined || value === '') {
                        return [];
                    }

                    var list = Array.isArray(value) ? value : (typeof value === 'object' ? Object.values(value) : [value]);

                    return list.map(String).filter(function (item, index, all) {
                        return item !== '' && all.indexOf(item) === index;
                    });
                },

                remember: function (value, label) {
                    if (value === null || value === '' || label === null || label === undefined) {
                        return;
                    }

                    this.labels[String(value)] = label;
                },

                /* A row marked `selected` joins the picks once, when it first
                   registers; never beyond `max`, never again after the user
                   removed it. */
                preselect: function (value) {
                    value = String(value);

                    if (! this.isSelected(value) && (! this.max || this.values.length < this.max)) {
                        this.values = this.values.concat([value]);
                    }
                },

                labelFor: function (value) {
                    return this.labels[String(value)] ?? String(value);
                },

                isSelected: function (value) {
                    value = String(value);

                    return Array.isArray(this.values) && this.values.some(function (item) {
                        return String(item) === value;
                    });
                },

                get term() {
                    return (this.search || '').trim();
                },

                /* Offer the typed text as a new value unless it already names
                   an option or a pick, or the `max` is reached. */
                get canCreate() {
                    var self = this;
                    var term = this.term.toLowerCase();

                    if (! this.taggable || term === '' || (this.max && this.values.length >= this.max)) {
                        return false;
                    }

                    var taken = this.values.some(function (item) {
                        return String(item).toLowerCase() === term || String(self.labelFor(item)).toLowerCase() === term;
                    });

                    return ! taken && ! this.options().some(function (item) {
                        return (item.dataset.label || item.textContent || '').trim().toLowerCase() === term;
                    });
                },

                get createLabel() {
                    return this.createText.replace(':term', this.term);
                },

                create: function () {
                    var term = this.term;

                    if (! this.canCreate) {
                        return;
                    }

                    this.tags[term] = true;
                    this.setSearch('');
                    this.toggleValue(term, term);
                },

                /* A typed tag goes back into the search box so it can be
                   edited and re-added. Client-side, that is any pick no
                   option row carries; with a server search the list only
                   holds the current matches, so a pick counts as a tag when
                   it was typed here or no option ever named it. */
                removeLast: function () {
                    var value = String(this.values[this.values.length - 1]);
                    var isTag = this.taggable && (this.searchProperty
                        ? this.tags[value] === true || ! (value in this.labels)
                        : ! this.options().some(function (item) {
                            return item.dataset.value === value;
                        }));

                    this.remove(value);

                    if (isTag) {
                        this.setSearch(this.labelFor(value));
                    }
                },

                /* Client-side this re-filters the rendered rows; with a
                   server search the term is sent to the search property so
                   the parent re-renders `options`. */
                setSearch: function (term) {
                    this.search = term;

                    if (! this.searchProperty) {
                        this.filter();

                        return;
                    }

                    if (this.$refs.search) {
                        this.$refs.search.value = term;
                    }

                    this.$wire.$set(this.searchProperty, term);
                },

                toggleValue: function (value, label) {
                    value = String(value);
                    this.remember(value, label);

                    if (this.isSelected(value)) {
                        this.remove(value);
                    } else if (! this.max || this.values.length < this.max) {
                        this.values = this.values.concat([value]);
                    }

                    this.changed();
                },

                remove: function (value) {
                    value = String(value);

                    this.values = this.values.filter(function (item) {
                        return String(item) !== value;
                    });

                    this.changed();
                },

                clear: function () {
                    this.values = [];
                    this.changed();
                },

                /* Chips can wrap onto a new line and move the trigger's
                   bottom edge, so re-anchor the dropdown after each change. */
                changed: function () {
                    var self = this;

                    this.$dispatch('aui-multiselect-changed', { values: this.values.slice() });

                    this.$nextTick(function () {
                        if (self.open) {
                            self.reposition();

                            if (self.$refs.search) {
                                self.$refs.search.focus();
                            }
                        }
                    });
                },

                items: function () {
                    return this.$refs.list ? Array.from(this.$refs.list.querySelectorAll('.aui-combobox-item')) : [];
                },

                /* Every row but the taggable "Add …" one, whose visibility
                   is bound to `canCreate` rather than set by `filter()`. */
                options: function () {
                    return this.items().filter(function (item) {
                        return ! item.classList.contains('aui-combobox-create');
                    });
                },

                visibleItems: function () {
                    return this.items().filter(function (item) {
                        return ! item.hidden;
                    });
                },

                filter: function () {
                    if (this.searchProperty) {
                        return;
                    }

                    var term = this.search.trim().toLowerCase();
                    var visible = 0;

                    this.options().forEach(function (item) {
                        var text = (item.dataset.label || item.textContent || '').toLowerCase();
                        item.hidden = term !== '' && text.indexOf(term) === -1;
                        item.classList.remove('is-highlighted');

                        if (! item.hidden) {
                            visible++;
                        }
                    });

                    if (this.$refs.empty) {
                        this.$refs.empty.hidden = visible > 0 || this.canCreate;
                    }
                },

                /* Observe the list lazily: the teleported dropdown does not
                   exist yet when init() runs. */
                watchSize: function () {
                    if (! this.sizeObserver) {
                        this.sizeObserver = observeDropdown(this);
                    }
                },

                reposition: function () {
                    var place = placeDropdown(this.$refs.trigger, this.$refs.dropdown, this.$refs.list);

                    this.top = place.top;
                    this.left = place.left;
                    this.width = place.width;
                    this.maxHeight = place.maxHeight;
                },

                toggle: function () {
                    if (this.open) {
                        this.close();

                        return;
                    }

                    var self = this;

                    this.reposition();
                    this.open = true;

                    /* A server search keeps its term (and its results)
                       between opens, like searchable-select. */
                    if (! this.searchProperty) {
                        this.search = '';
                        this.filter();
                    }

                    this.$nextTick(function () {
                        self.watchSize();
                        self.reposition();

                        if (self.$refs.search) {
                            self.$refs.search.focus();
                        }
                    });
                },

                close: function () {
                    this.open = false;
                },

                move: function (step) {
                    var items = this.visibleItems();

                    if (! items.length) {
                        return;
                    }

                    var current = items.findIndex(function (item) {
                        return item.classList.contains('is-highlighted');
                    });
                    var next = current === -1
                        ? (step > 0 ? 0 : items.length - 1)
                        : (current + step + items.length) % items.length;

                    items.forEach(function (item) {
                        item.classList.remove('is-highlighted');
                    });
                    items[next].classList.add('is-highlighted');
                    items[next].scrollIntoView({ block: 'nearest' });
                },

                /* With nothing highlighted, Enter adds the typed tag. */
                chooseHighlighted: function () {
                    var item = this.$refs.list && this.$refs.list.querySelector('.aui-combobox-item.is-highlighted');

                    if (item) {
                        item.click();
                    } else if (this.canCreate) {
                        this.create();
                    }
                },
            };
        },

        /**
         * Range slider, single or two-thumbed. `value` is what x-modelable
         * hands to Livewire: a number, or { min, max } in range mode.
         */
        auiSlider: function (config) {
            config = config || {};

            var min = Number(config.min) || 0;
            var max = Number(config.max) > min ? Number(config.max) : min + 100;
            var step = Number(config.step) > 0 ? Number(config.step) : 1;
            var decimals = (String(step).split('.')[1] || '').length;

            function snap(number, fallback) {
                number = parseFloat(number);

                if (isNaN(number)) {
                    return fallback;
                }

                number = Math.min(max, Math.max(min, number));

                return Number((Math.round((number - min) / step) * step + min).toFixed(decimals));
            }

            return {
                range: config.range === true,
                value: null,
                low: min,
                high: max,

                init: function () {
                    var self = this;

                    try {
                        this.value = JSON.parse(this.$el.dataset.auiValue || 'null');
                    } catch (e) {}

                    this.sync(this.value);

                    /* A server-side change arrives here through x-modelable. */
                    this.$watch('value', function (value) {
                        self.sync(value);
                    });
                },

                sync: function (value) {
                    if (! this.range) {
                        this.high = snap(value, min);

                        return;
                    }

                    value = value || {};

                    var low = snap(Array.isArray(value) ? value[0] : value.min, min);
                    var high = snap(Array.isArray(value) ? value[1] : value.max, max);

                    this.low = Math.min(low, high);
                    this.high = Math.max(low, high);
                },

                /* The thumbs never cross: a dragged thumb stops at the other. */
                setLow: function (number) {
                    this.low = Math.min(snap(number, min), this.high);
                    this.$el.querySelector('.aui-slider-input-low').value = this.low;
                    this.value = { min: this.low, max: this.high };
                },

                setHigh: function (number) {
                    if (this.range) {
                        this.high = Math.max(snap(number, max), this.low);
                        this.$el.querySelector('.aui-slider-input-high').value = this.high;
                        this.value = { min: this.low, max: this.high };

                        return;
                    }

                    this.high = snap(number, min);
                    this.value = this.high;
                },

                /* Stacked thumbs at the top end could only move left, so the
                   low thumb goes on top there or it could never be grabbed. */
                get lowOnTop() {
                    return this.low === this.high && this.high > (min + max) / 2;
                },

                get start() {
                    return this.range ? (this.low - min) / (max - min) * 100 : 0;
                },

                get end() {
                    return (this.high - min) / (max - min) * 100;
                },

                display: function (prefix, suffix) {
                    prefix = prefix || '';
                    suffix = suffix || '';

                    if (this.range) {
                        return prefix + this.low + suffix + ' – ' + prefix + this.high + suffix;
                    }

                    return prefix + this.high + suffix;
                },
            };
        },

        /**
         * File input (<x-avian::file>): a filename readout, or with
         * `dropzone` a drop area listing the chosen files.
         *
         * The input's own FileList stays the source of truth, so the files
         * submit with the form and reach Livewire's wire:model: dropping,
         * adding and removing files all rebuild it through a DataTransfer
         * and fire `change`. Files over `maxSize` (KB) or outside `accept`
         * are left out with a message.
         */
        auiFile: function (config) {
            config = config || {};

            var accept = String(config.accept || '').split(',').map(function (rule) {
                return rule.trim();
            }).filter(Boolean);
            var maxSize = Number(config.maxSize) > 0 ? Number(config.maxSize) : null;
            var messages = config.messages || {};
            var keys = 0;

            /* The File objects behind `files`. They stay out of the reactive
               data: a proxied File is refused by DataTransfer. */
            var chosen = [];
            var syncing = false;

            function readableSize(bytes) {
                if (bytes >= 1048576) {
                    return (bytes / 1048576).toFixed(1).replace(/\.0$/, '') + ' MB';
                }

                return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }

            function iconFor(file) {
                var type = file.type || '';
                var name = (file.name || '').toLowerCase();

                if (type.indexOf('image/') === 0) return 'fa-file-image';
                if (type === 'application/pdf' || /\.pdf$/.test(name)) return 'fa-file-pdf';
                if (/\.(xlsx?|csv|ods)$/.test(name)) return 'fa-file-excel';
                if (/\.(docx?|odt|rtf)$/.test(name)) return 'fa-file-word';
                if (/\.(zip|rar|7z|gz|tar)$/.test(name)) return 'fa-file-zipper';
                if (type.indexOf('video/') === 0) return 'fa-file-video';
                if (type.indexOf('audio/') === 0) return 'fa-file-audio';

                return 'fa-file';
            }

            return {
                placeholder: config.placeholder || 'No file chosen',
                messages: messages,
                names: [],
                files: [],
                rejected: [],
                dragging: false,
                uploading: false,
                progress: 0,
                depth: 0,

                destroy: function () {
                    this.revoke(this.files);
                },

                get label() {
                    if (this.names.length === 0) {
                        return this.placeholder;
                    }

                    if (this.names.length === 1) {
                        return this.names[0];
                    }

                    return this.names.length + ' files selected';
                },

                browse: function () {
                    this.$refs.input.click();
                },

                /* Turns a picked or dropped batch into the input's files. */
                take: function (incoming, append) {
                    var rejected = [];

                    incoming = Array.prototype.filter.call(incoming || [], function (file) {
                        if (accept.length && ! acceptsFile(file, accept)) {
                            rejected.push((messages.wrongType || ':name is not an accepted file type.').replace(':name', file.name));

                            return false;
                        }

                        if (maxSize !== null && file.size > maxSize * 1024) {
                            rejected.push((messages.tooLarge || ':name is too large.').replace(':name', file.name));

                            return false;
                        }

                        return true;
                    });

                    if (! config.multiple) {
                        incoming = incoming.slice(0, 1);
                    }

                    var next = append ? chosen.concat(incoming.filter(function (file) {
                        return ! chosen.some(function (current) {
                            return current.name === file.name && current.size === file.size && current.lastModified === file.lastModified;
                        });
                    })) : incoming;

                    this.rejected = rejected;

                    return next;
                },

                /* Writes `list` into the input and announces the change. */
                commit: function (list) {
                    var input = this.$refs.input;

                    if (typeof DataTransfer === 'function') {
                        try {
                            var transfer = new DataTransfer();

                            list.forEach(function (file) {
                                transfer.items.add(file);
                            });

                            syncing = true;
                            input.files = transfer.files;
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        } catch (e) {
                            /* Old browsers cannot set files: the list still shows them. */
                        } finally {
                            syncing = false;
                        }
                    }

                    this.show(list);
                },

                show: function (list) {
                    this.revoke(this.files);
                    chosen = list;
                    this.names = list.map(function (file) {
                        return file.name;
                    });
                    this.files = list.map(function (file) {
                        var image = config.preview !== false && /^image\/(png|jpe?g|gif|webp|avif|bmp|svg\+xml)$/.test(file.type || '');

                        return {
                            key: 'f' + (++keys),
                            name: file.name,
                            size: readableSize(file.size),
                            icon: iconFor(file),
                            preview: image && window.URL && URL.createObjectURL ? URL.createObjectURL(file) : null,
                        };
                    });
                },

                revoke: function (files) {
                    (files || []).forEach(function (file) {
                        if (file.preview && window.URL && URL.revokeObjectURL) {
                            URL.revokeObjectURL(file.preview);
                        }
                    });
                },

                update: function (event) {
                    /* Our own change event, fired after rebuilding the list. */
                    if (syncing) {
                        return;
                    }

                    var picked = event.target.files ? Array.prototype.slice.call(event.target.files) : [];

                    if (! config.messages) {
                        this.names = picked.map(function (file) {
                            return file.name;
                        });

                        return;
                    }

                    var next = this.take(picked, config.append === true);

                    /* Only rewrite the input when the list differs from the pick. */
                    if (next.length !== picked.length || next.some(function (file, index) { return file !== picked[index]; })) {
                        this.commit(next);
                    } else {
                        this.show(next);
                    }
                },

                enter: function () {
                    this.depth++;
                    this.dragging = true;
                },

                leave: function () {
                    this.depth = Math.max(0, this.depth - 1);

                    if (this.depth === 0) {
                        this.dragging = false;
                    }
                },

                drop: function (event) {
                    this.depth = 0;
                    this.dragging = false;

                    if (this.$refs.input.disabled) {
                        return;
                    }

                    var dropped = event.dataTransfer ? event.dataTransfer.files : [];

                    if (! dropped || ! dropped.length) {
                        return;
                    }

                    this.commit(this.take(dropped, config.append === true));
                },

                remove: function (index) {
                    var next = chosen.slice();

                    next.splice(index, 1);
                    this.rejected = [];
                    this.commit(next);
                },

                reset: function () {
                    this.$refs.input.value = '';
                    this.revoke(this.files);
                    this.names = [];
                    this.files = [];
                    chosen = [];
                    this.rejected = [];
                },
            };
        },

        /**
         * Tooltip: a short label shown on hover and on keyboard focus.
         *
         * The bubble is position: fixed so a scrolling table or card cannot
         * clip it, and it describes the first focusable element inside the
         * trigger (aria-describedby), so screen readers announce it too.
         */
        auiTooltip: function (config) {
            config = config || {};

            return {
                open: false,
                placement: config.placement || 'top',
                resolved: config.placement || 'top',
                delay: typeof config.delay === 'number' ? config.delay : 150,
                top: 0,
                left: 0,
                arrow: 0,
                timer: null,

                init: function () {
                    followAnchor(this);

                    var panel = this.$refs.panel;
                    var target = this.$el.querySelector('a[href], button, input, select, textarea, [tabindex]');

                    /* Plain text or an icon: make the wrapper itself reachable. */
                    if (! target) {
                        target = this.$el;
                        target.setAttribute('tabindex', '0');
                    }

                    if (panel && panel.id) {
                        var described = target.getAttribute('aria-describedby');

                        if (! described || described.split(' ').indexOf(panel.id) === -1) {
                            target.setAttribute('aria-describedby', described ? described + ' ' + panel.id : panel.id);
                        }
                    }
                },

                destroy: function () {
                    clearTimeout(this.timer);
                    unfollowAnchor(this);
                },

                show: function () {
                    var self = this;

                    clearTimeout(this.timer);

                    this.timer = setTimeout(function () {
                        self.open = true;
                        self.$nextTick(function () {
                            self.reposition();
                        });
                    }, this.delay);
                },

                hide: function () {
                    clearTimeout(this.timer);
                    this.open = false;
                },

                reposition: function () {
                    if (! this.$refs.panel) {
                        return;
                    }

                    var place = placeFloating(this.$el, this.$refs.panel, this.placement, 8);

                    this.top = place.top;
                    this.left = place.left;
                    this.arrow = place.arrow;
                    this.resolved = place.placement;
                },
            };
        },

        /**
         * Popover: a small panel of rich content opened by clicking a trigger.
         *
         * Closes on a click outside and on Esc (which hands focus back to the
         * trigger). Opened from the keyboard, focus moves into the panel.
         */
        auiPopover: function (config) {
            config = config || {};

            return {
                open: config.open === true,
                placement: config.placement || 'bottom',
                resolved: config.placement || 'bottom',
                top: 0,
                left: 0,
                arrow: 0,

                init: function () {
                    var self = this;

                    followAnchor(this);

                    /* The control in the trigger slot announces the panel. */
                    var trigger = this.$refs.trigger;
                    var control = trigger && (trigger.querySelector('button, a[href], [tabindex]') || trigger);

                    if (control) {
                        control.setAttribute('aria-haspopup', 'dialog');
                        control.setAttribute('aria-expanded', this.open ? 'true' : 'false');

                        if (trigger.dataset.auiControls) {
                            control.setAttribute('aria-controls', trigger.dataset.auiControls);
                        }
                    }

                    this.$watch('open', function (value) {
                        if (control) {
                            control.setAttribute('aria-expanded', value ? 'true' : 'false');
                        }

                        if (value) {
                            self.$nextTick(function () {
                                self.reposition();
                            });
                        }

                        self.$dispatch(value ? 'aui-popover-open' : 'aui-popover-close');
                    });

                    if (this.open) {
                        this.$nextTick(function () {
                            self.reposition();
                        });
                    }
                },

                destroy: function () {
                    unfollowAnchor(this);
                },

                /* A click with detail 0 came from Enter or Space on the trigger. */
                toggle: function (event) {
                    if (this.open) {
                        this.hide();

                        return;
                    }

                    this.show(event && event.detail === 0);
                },

                show: function (focusPanel) {
                    var self = this;

                    this.open = true;

                    if (! focusPanel) {
                        return;
                    }

                    /* x-show reveals the panel after the next tick. */
                    this.$nextTick(function () {
                        setTimeout(function () {
                            var panel = self.$refs.panel;
                            var first = panel && panel.querySelector('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');

                            if (panel) {
                                (first || panel).focus();
                            }
                        });
                    });
                },

                hide: function (restoreFocus) {
                    if (! this.open) {
                        return;
                    }

                    this.open = false;

                    if (restoreFocus) {
                        var trigger = this.$refs.trigger;
                        var target = trigger && (trigger.querySelector('a[href], button, input, [tabindex]') || trigger);

                        if (target && typeof target.focus === 'function') {
                            target.focus();
                        }
                    }
                },

                reposition: function () {
                    if (! this.$refs.trigger || ! this.$refs.panel) {
                        return;
                    }

                    var place = placeFloating(this.$refs.trigger, this.$refs.panel, this.placement, 10);

                    this.top = place.top;
                    this.left = place.left;
                    this.arrow = place.arrow;
                    this.resolved = place.placement;
                },
            };
        },

        /**
         * Wizard: a form split into steps, with a stepper header and
         * Back / Next / Finish buttons.
         *
         * Each <x-avian::wizard.step> is a panel; the header is built from
         * their titles. Next only moves on once the current panel's fields
         * pass the browser's own validation (required, min, pattern...).
         * `step` is x-modelable, so wire:model can follow it.
         */
        auiWizard: function (config) {
            config = config || {};

            return {
                step: 1,
                steps: [],
                linear: config.linear !== false,

                init: function () {
                    var self = this;

                    this.steps = this.panels().map(function (panel) {
                        return {
                            title: panel.dataset.title || '',
                            description: panel.dataset.description || '',
                        };
                    });

                    this.step = this.clamp(parseInt(this.$el.dataset.auiStep, 10) || 1);

                    this.$watch('step', function (value) {
                        var step = self.clamp(parseInt(value, 10) || 1);

                        if (step !== value) {
                            self.step = step;

                            return;
                        }

                        self.$dispatch('aui-wizard-change', { step: step, total: self.steps.length });
                    });
                },

                /* This wizard's own panels, in document order — not a nested wizard's. */
                panels: function () {
                    var root = this.$root;

                    return Array.prototype.filter.call(root.querySelectorAll('[data-aui-wizard-step]'), function (panel) {
                        return panel.closest('[data-aui-wizard]') === root;
                    });
                },

                clamp: function (step) {
                    return Math.max(1, Math.min(step, Math.max(1, this.steps.length)));
                },

                isActive: function (panel) {
                    return this.panels().indexOf(panel) + 1 === this.step;
                },

                status: function (index) {
                    var number = index + 1;

                    if (number < this.step) {
                        return 'complete';
                    }

                    return number === this.step ? 'current' : 'upcoming';
                },

                get isFirst() {
                    return this.step <= 1;
                },

                get isLast() {
                    return this.step >= this.steps.length;
                },

                /* Reports the first invalid field of the current panel, if any. */
                validate: function () {
                    var panel = this.panels()[this.step - 1];

                    if (! panel) {
                        return true;
                    }

                    var fields = panel.querySelectorAll('input, select, textarea');

                    for (var i = 0; i < fields.length; i++) {
                        if (typeof fields[i].checkValidity === 'function' && ! fields[i].checkValidity()) {
                            fields[i].reportValidity();

                            return false;
                        }
                    }

                    return true;
                },

                next: function () {
                    if (this.isLast || ! this.validate()) {
                        return;
                    }

                    this.step += 1;
                    this.focusPanel();
                },

                back: function () {
                    if (this.isFirst) {
                        return;
                    }

                    this.step -= 1;
                    this.focusPanel();
                },

                /* A linear wizard only jumps back to steps already done. */
                goTo: function (number) {
                    if (number === this.step) {
                        return;
                    }

                    if (this.linear && number > this.step) {
                        return;
                    }

                    this.step = this.clamp(number);
                    this.focusPanel();
                },

                canGoTo: function (index) {
                    return ! this.linear || index + 1 < this.step;
                },

                /* The Finish button is a submit button: block it while the
                   last panel is invalid, otherwise let the form submit. */
                finish: function (event) {
                    if (! this.validate()) {
                        event.preventDefault();

                        return;
                    }

                    this.$dispatch('aui-wizard-finish', { step: this.step });
                },

                /* Moves focus to the new panel so screen readers start there.
                   x-show reveals it after the next tick, so wait one more. */
                focusPanel: function () {
                    var self = this;

                    this.$nextTick(function () {
                        setTimeout(function () {
                            var panel = self.panels()[self.step - 1];

                            if (panel) {
                                panel.focus({ preventScroll: true });
                            }
                        });
                    });
                },
            };
        },

        /**
         * Date range: a flatpickr range picker that submits two fields,
         * name[from] and name[to], in a fixed value format (Y-m-d by
         * default) whatever the display format is. Presets fill common
         * ranges. `value` is x-modelable: { from: '...', to: '...' }.
         */
        auiDateRange: function (config) {
            config = config || {};

            return {
                value: { from: '', to: '' },
                format: config.format || 'Y-m-d',

                init: function () {
                    var self = this;

                    try {
                        this.value = this.normalize(JSON.parse(this.$el.dataset.auiValue || 'null'));
                    } catch (e) {}

                    /* A server-side change arrives here through x-modelable. */
                    this.$watch('value', function (value) {
                        self.syncPicker(self.normalize(value));
                    });
                },

                normalize: function (value) {
                    value = value || {};

                    return {
                        from: typeof value.from === 'string' ? value.from : '',
                        to: typeof value.to === 'string' ? value.to : '',
                    };
                },

                picker: function () {
                    return (this.$refs.input && this.$refs.input._flatpickr) || null;
                },

                /* flatpickr fires change after each click: the first click of a
                   range only picks the start, so wait for the second. */
                changed: function () {
                    var picker = this.picker();

                    if (! picker) {
                        return;
                    }

                    var dates = picker.selectedDates;

                    if (dates.length === 1) {
                        return;
                    }

                    this.value = {
                        from: dates[0] ? picker.formatDate(dates[0], this.format) : '',
                        to: dates[1] ? picker.formatDate(dates[1], this.format) : '',
                    };
                },

                syncPicker: function (value) {
                    var picker = this.picker();

                    if (! picker) {
                        return;
                    }

                    var current = picker.selectedDates.map(function (date) {
                        return picker.formatDate(date, this.format);
                    }, this);

                    if (current[0] === (value.from || undefined) && current[1] === (value.to || undefined)) {
                        return;
                    }

                    if (! value.from) {
                        picker.clear(false);

                        return;
                    }

                    picker.setDate([value.from, value.to || value.from], false, this.format);
                },

                preset: function (key) {
                    var range = DATE_PRESETS[key];

                    if (! range) {
                        return;
                    }

                    var dates = range(startOfDay(new Date()));
                    var picker = this.picker();

                    if (picker) {
                        picker.setDate(dates, true);

                        return;
                    }

                    this.value = {
                        from: formatDateValue(dates[0], this.format),
                        to: formatDateValue(dates[1], this.format),
                    };
                },

                isPreset: function (key) {
                    var range = DATE_PRESETS[key];

                    if (! range || ! this.value.from) {
                        return false;
                    }

                    var dates = range(startOfDay(new Date()));

                    return formatDateValue(dates[0], this.format) === this.value.from
                        && formatDateValue(dates[1], this.format) === this.value.to;
                },

                clear: function () {
                    var picker = this.picker();

                    if (picker) {
                        picker.clear(false);
                    } else if (this.$refs.input) {
                        this.$refs.input.value = '';
                    }

                    this.value = { from: '', to: '' };
                },
            };
        },

        /** Copy button: copies a string and shows "copied" for a moment. */
        auiCopy: function () {
            return {
                copied: false,
                timer: null,

                copy: function (text) {
                    var self = this;

                    copyText(String(text || '')).then(function () {
                        self.copied = true;
                        clearTimeout(self.timer);
                        self.timer = setTimeout(function () {
                            self.copied = false;
                        }, 2000);
                        self.$dispatch('aui-copied', { text: text });
                    }, function () {});
                },

                destroy: function () {
                    clearTimeout(this.timer);
                },
            };
        },

        /**
         * Tree view, following the WAI-ARIA tree pattern.
         *
         * Open branches, checked nodes and the focused node are kept here as
         * ids, and every node binds to them, so a Livewire morph does not
         * collapse the tree. `value` (x-modelable) is the list of checked ids.
         */
        auiTree: function (config) {
            config = config || {};

            return {
                selectable: config.selectable === true,
                value: [],
                opened: [],
                allOpen: false,
                focused: null,
                typed: '',
                typedTimer: null,

                init: function () {
                    var self = this;
                    var state = {};

                    try {
                        state = JSON.parse(this.$el.dataset.auiTree || '{}') || {};
                    } catch (e) {}

                    this.allOpen = state.open === true;
                    this.opened = Array.isArray(state.open) ? state.open.map(String) : [];
                    this.value = Array.isArray(state.checked) ? state.checked.map(String) : [];

                    var first = this.items()[0];
                    this.focused = state.active && this.node(state.active) ? String(state.active) : (first ? first.dataset.auiNode : null);

                    /* A server-side change arrives here through x-modelable:
                       normalise it, so a checked branch checks all of it. */
                    this.$watch('value', function (value) {
                        var normal = self.normalize(Array.isArray(value) ? value.map(String) : []);

                        if (normal.join('|') !== (value || []).map(String).join('|')) {
                            self.value = normal;
                        }
                    });
                },

                /* Every node, in document order. */
                items: function () {
                    return Array.prototype.slice.call(this.$root.querySelectorAll('[role="treeitem"]'));
                },

                node: function (id) {
                    return this.items().filter(function (item) {
                        return item.dataset.auiNode === String(id);
                    })[0] || null;
                },

                childNodes: function (item) {
                    var group = item.querySelector(':scope > [role="group"]');

                    return group ? Array.prototype.slice.call(group.querySelectorAll(':scope > [role="treeitem"]')) : [];
                },

                parentNode: function (item) {
                    var parent = item.parentElement && item.parentElement.closest('[role="treeitem"]');

                    return parent && this.$root.contains(parent) ? parent : null;
                },

                /* The nodes not hidden inside a closed branch. */
                visibleItems: function () {
                    var self = this;

                    return this.items().filter(function (item) {
                        var parent = self.parentNode(item);

                        while (parent) {
                            if (! self.isOpen(parent.dataset.auiNode)) {
                                return false;
                            }

                            parent = self.parentNode(parent);
                        }

                        return true;
                    });
                },

                isOpen: function (id) {
                    return this.allOpen || this.opened.indexOf(String(id)) !== -1;
                },

                setOpen: function (id, open) {
                    id = String(id);

                    if (this.allOpen && ! open) {
                        /* Turn "all open" into an explicit list before closing one. */
                        this.allOpen = false;
                        this.opened = this.items().filter(function (item) {
                            return item.hasAttribute('aria-expanded');
                        }).map(function (item) {
                            return item.dataset.auiNode;
                        });
                    }

                    var index = this.opened.indexOf(id);

                    if (open && index === -1) {
                        this.opened.push(id);
                    } else if (! open && index !== -1) {
                        this.opened.splice(index, 1);
                    }
                },

                toggle: function (id) {
                    this.setOpen(id, ! this.isOpen(id));
                },

                /* 'true', 'false' or 'mixed', derived from the leaves under a branch. */
                checkState: function (id) {
                    var item = this.node(id);

                    if (! item) {
                        return 'false';
                    }

                    var children = this.childNodes(item);

                    if (children.length === 0) {
                        return this.value.indexOf(String(id)) !== -1 ? 'true' : 'false';
                    }

                    var states = children.map(function (child) {
                        return this.checkState(child.dataset.auiNode);
                    }, this);

                    if (states.every(function (state) { return state === 'true'; })) {
                        return 'true';
                    }

                    return states.some(function (state) { return state !== 'false'; }) ? 'mixed' : 'false';
                },

                /* Checking a node checks (or clears) everything under it; then
                   each branch above is checked exactly when all of it is. */
                check: function (id) {
                    if (! this.selectable) {
                        return;
                    }

                    var item = this.node(id);

                    if (! item) {
                        return;
                    }

                    var on = this.checkState(id) !== 'true';
                    var ids = this.value.slice();
                    var branch = [item].concat(Array.prototype.slice.call(item.querySelectorAll('[role="treeitem"]')));

                    branch.forEach(function (node) {
                        var nodeId = node.dataset.auiNode;
                        var index = ids.indexOf(nodeId);

                        if (on && index === -1) {
                            ids.push(nodeId);
                        } else if (! on && index !== -1) {
                            ids.splice(index, 1);
                        }
                    });

                    this.value = this.withBranches(ids);
                },

                /* Adds every fully checked branch, removes partly checked ones. */
                withBranches: function (ids) {
                    var self = this;
                    var leaves = this.items().filter(function (item) {
                        return self.childNodes(item).length === 0;
                    });
                    var checkedLeaves = leaves.filter(function (leaf) {
                        return ids.indexOf(leaf.dataset.auiNode) !== -1;
                    }).map(function (leaf) {
                        return leaf.dataset.auiNode;
                    });

                    var result = checkedLeaves.slice();

                    this.items().forEach(function (item) {
                        if (self.childNodes(item).length === 0) {
                            return;
                        }

                        var under = Array.prototype.filter.call(item.querySelectorAll('[role="treeitem"]'), function (node) {
                            return self.childNodes(node).length === 0;
                        });

                        if (under.length && under.every(function (leaf) { return checkedLeaves.indexOf(leaf.dataset.auiNode) !== -1; })) {
                            result.push(item.dataset.auiNode);
                        }
                    });

                    /* Document order, so the submitted list is stable. */
                    var order = this.items().map(function (item) { return item.dataset.auiNode; });

                    return result.sort(function (a, b) {
                        return order.indexOf(a) - order.indexOf(b);
                    });
                },

                /* A checked branch in an incoming value checks all of it. */
                normalize: function (ids) {
                    var expanded = ids.slice();

                    ids.forEach(function (id) {
                        var item = this.node(id);

                        if (item) {
                            Array.prototype.forEach.call(item.querySelectorAll('[role="treeitem"]'), function (node) {
                                if (expanded.indexOf(node.dataset.auiNode) === -1) {
                                    expanded.push(node.dataset.auiNode);
                                }
                            });
                        }
                    }, this);

                    return this.withBranches(expanded);
                },

                /* A row click: a link follows itself, a checkbox tree toggles
                   the check, anything else opens or closes the branch. */
                rowClick: function (id, event) {
                    var item = this.node(id);

                    this.focus(item);

                    if (event.target.closest('a[href]')) {
                        return;
                    }

                    if (this.selectable) {
                        this.check(id);

                        return;
                    }

                    this.activate(item);
                },

                activate: function (item) {
                    var id = item.dataset.auiNode;
                    var link = item.querySelector(':scope > .aui-tree-row a[href]');

                    if (link) {
                        link.click();

                        return;
                    }

                    if (this.selectable) {
                        this.check(id);

                        return;
                    }

                    if (this.childNodes(item).length) {
                        this.toggle(id);
                    }

                    var label = item.querySelector(':scope > .aui-tree-row .aui-tree-label');

                    this.$dispatch('aui-tree-select', { id: id, label: label ? label.textContent.trim() : '' });
                },

                focus: function (item) {
                    if (! item) {
                        return;
                    }

                    this.focused = item.dataset.auiNode;
                    item.focus({ preventScroll: false });
                },

                keydown: function (event) {
                    var item = event.target.closest('[role="treeitem"]');

                    if (! item || event.altKey || event.ctrlKey || event.metaKey) {
                        return;
                    }

                    var id = item.dataset.auiNode;
                    var visible = this.visibleItems();
                    var index = visible.indexOf(item);
                    var hasChildren = this.childNodes(item).length > 0;
                    var handled = true;

                    switch (event.key) {
                        case 'ArrowDown':
                            this.focus(visible[index + 1]);
                            break;
                        case 'ArrowUp':
                            this.focus(visible[index - 1]);
                            break;
                        case 'Home':
                            this.focus(visible[0]);
                            break;
                        case 'End':
                            this.focus(visible[visible.length - 1]);
                            break;
                        case 'ArrowRight':
                            if (hasChildren && ! this.isOpen(id)) {
                                this.setOpen(id, true);
                            } else if (hasChildren) {
                                this.focus(this.childNodes(item)[0]);
                            }
                            break;
                        case 'ArrowLeft':
                            if (hasChildren && this.isOpen(id)) {
                                this.setOpen(id, false);
                            } else {
                                this.focus(this.parentNode(item));
                            }
                            break;
                        case 'Enter':
                            this.activate(item);
                            break;
                        case ' ':
                            if (this.selectable) {
                                this.check(id);
                            } else {
                                this.activate(item);
                            }
                            break;
                        case '*':
                            /* Opens every sibling branch at this level. */
                            Array.prototype.forEach.call(item.parentElement.children, function (sibling) {
                                if (sibling.hasAttribute('aria-expanded')) {
                                    this.setOpen(sibling.dataset.auiNode, true);
                                }
                            }, this);
                            break;
                        default:
                            handled = this.typeahead(event.key, visible, index);
                    }

                    if (handled) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                },

                /* Typing jumps to the next visible node starting with the typed text. */
                typeahead: function (key, visible, index) {
                    if (key.length !== 1 || ! /\S/.test(key)) {
                        return false;
                    }

                    var self = this;

                    clearTimeout(this.typedTimer);
                    this.typed += key.toLowerCase();
                    this.typedTimer = setTimeout(function () {
                        self.typed = '';
                    }, 500);

                    var ordered = visible.slice(index + 1).concat(visible.slice(0, index + 1));
                    var match = ordered.filter(function (node) {
                        var label = node.querySelector(':scope > .aui-tree-row .aui-tree-label');

                        return label && label.textContent.trim().toLowerCase().indexOf(self.typed) === 0;
                    })[0];

                    this.focus(match);

                    return true;
                },
            };
        },

        /**
         * Command palette: a shortcut opens a search box over the page.
         *
         * The input keeps focus the whole time (the list is a listbox driven
         * by aria-activedescendant), so focus never leaves the dialog. It goes
         * back to where it was on close.
         */
        auiCommand: function (config) {
            config = config || {};

            var shortcut = parseShortcut(config.shortcut);

            return {
                open: false,
                name: config.name || null,
                server: config.server === true,
                query: '',
                empty: false,
                active: null,
                returnFocus: null,
                observer: null,

                init: function () {
                    var self = this;

                    this.$watch('open', function (value) {
                        value ? lockScroll() : unlockScroll();
                    });

                    /* Items morphed in by Livewire (server search) or re-rendered:
                       refilter and keep a valid highlight. Attribute changes are
                       ignored, so hiding items here cannot loop. */
                    if (typeof MutationObserver !== 'undefined' && this.$refs.list) {
                        this.observer = new MutationObserver(function () {
                            self.refresh();
                        });

                        this.observer.observe(this.$refs.list, { childList: true, subtree: true });
                    }

                    this.refresh();
                },

                destroy: function () {
                    if (this.observer) {
                        this.observer.disconnect();
                    }

                    if (this.open) {
                        unlockScroll();
                    }
                },

                shortcutPressed: function (event) {
                    if (shortcut && matchesShortcut(event, shortcut)) {
                        event.preventDefault();
                        this.open ? this.hide() : this.show();
                    }
                },

                openFrom: function (event) {
                    var target = eventName(event);

                    if (! target || target === this.name) {
                        this.show();
                    }
                },

                show: function () {
                    var self = this;

                    if (this.open) {
                        return;
                    }

                    this.returnFocus = document.activeElement;
                    this.open = true;

                    /* x-show reveals the dialog after the next tick. */
                    this.$nextTick(function () {
                        setTimeout(function () {
                            self.$refs.input.focus();
                            self.$refs.input.select();
                            self.refresh();
                        });
                    });
                },

                hide: function () {
                    if (! this.open) {
                        return;
                    }

                    this.open = false;

                    var target = this.returnFocus;
                    this.returnFocus = null;

                    if (target && typeof target.focus === 'function' && document.contains(target)) {
                        target.focus();
                    }
                },

                allItems: function () {
                    return Array.prototype.slice.call(this.$refs.list.querySelectorAll('[data-aui-command-item]'));
                },

                visible: function () {
                    return this.allItems().filter(function (item) {
                        return ! item.hidden;
                    });
                },

                search: function (text) {
                    this.query = String(text || '');

                    if (! this.server) {
                        this.refresh();
                    }
                },

                /* Client-side filter: every word of the query must appear in
                   the item's text or keywords. Server mode leaves it alone. */
                refresh: function () {
                    var words = this.server ? [] : this.query.toLowerCase().split(/\s+/).filter(Boolean);
                    var counter = 0;

                    this.allItems().forEach(function (item) {
                        if (! item.id) {
                            item.id = 'aui-command-item-' + (++commandIds);
                        }

                        var haystack = (item.textContent + ' ' + (item.dataset.keywords || '')).toLowerCase();
                        var match = words.every(function (word) {
                            return haystack.indexOf(word) !== -1;
                        });

                        item.hidden = ! match;
                        counter += match ? 1 : 0;
                    });

                    Array.prototype.forEach.call(this.$refs.list.querySelectorAll('[data-aui-command-group]'), function (group) {
                        group.hidden = ! group.querySelector('[data-aui-command-item]:not([hidden])');
                    });

                    this.empty = counter === 0;

                    var visible = this.visible();

                    this.highlight(visible.indexOf(this.active) !== -1 ? this.active : visible[0] || null);
                },

                highlight: function (item) {
                    this.allItems().forEach(function (other) {
                        other.classList.toggle('is-active', other === item);
                        other.setAttribute('aria-selected', other === item ? 'true' : 'false');
                    });

                    this.active = item || null;

                    if (this.$refs.input) {
                        if (item) {
                            this.$refs.input.setAttribute('aria-activedescendant', item.id);
                        } else {
                            this.$refs.input.removeAttribute('aria-activedescendant');
                        }
                    }
                },

                move: function (step) {
                    var visible = this.visible();

                    if (! visible.length) {
                        return;
                    }

                    var index = visible.indexOf(this.active);
                    var next = visible[(index + step + visible.length) % visible.length];

                    this.highlight(next);
                    next.scrollIntoView({ block: 'nearest' });
                },

                moveTo: function (end) {
                    var visible = this.visible();
                    var item = end === 'first' ? visible[0] : visible[visible.length - 1];

                    if (item) {
                        this.highlight(item);
                        item.scrollIntoView({ block: 'nearest' });
                    }
                },

                /* Enter clicks the highlighted item, so links navigate and
                   wire:click / x-on:click handlers run as for a mouse click. */
                chooseActive: function () {
                    if (this.active) {
                        this.active.click();
                    }
                },

                chosen: function (item) {
                    /* Open the modal once this click is over, or the modal reads
                       the very same click as a click outside and closes. */
                    if (item.dataset.modal) {
                        var modal = item.dataset.modal;

                        setTimeout(function () {
                            window.dispatchEvent(new CustomEvent('aui-modal-open', { detail: { name: modal } }));
                        });
                    }

                    this.$dispatch('aui-command-select', {
                        value: item.dataset.value || null,
                        label: (item.querySelector('.aui-command-text') || item).textContent.trim(),
                    });

                    /* A modal takes focus itself: don't send it back behind it. */
                    if (item.dataset.modal) {
                        this.returnFocus = null;
                    }

                    this.hide();
                },
            };
        },

        /**
         * Number field with − / + buttons (<x-avian::number>). The buttons
         * step from `min` (or 0) like the native stepper, stop at the bounds
         * and repeat while held; a typed value is clamped when it is left.
         */
        auiNumber: function (config) {
            config = config || {};

            var min = typeof config.min === 'number' ? config.min : null;
            var max = typeof config.max === 'number' ? config.max : null;
            var step = Number(config.step) > 0 ? Number(config.step) : 1;
            var base = min === null ? 0 : min;
            var decimals = Math.max(
                (String(step).split('.')[1] || '').length,
                (String(base).split('.')[1] || '').length
            );

            function clamp(number) {
                if (min !== null && number < min) {
                    number = min;
                }

                if (max !== null && number > max) {
                    number = max;
                }

                return Number(number.toFixed(decimals));
            }

            return {
                value: null,
                locked: config.locked === true,
                holdTimer: null,

                init: function () {
                    var self = this;

                    try {
                        this.value = this.parse(JSON.parse(this.$el.dataset.auiValue || 'null'));
                    } catch (e) {}

                    /* A server-side change arrives here through x-modelable;
                       the field is left alone while it is typed in, so "1."
                       is not cut back to "1". */
                    this.$watch('value', function (value) {
                        var input = self.$refs.input;

                        if (self.parse(input.value) !== value) {
                            input.value = value === null ? '' : value;
                        }
                    });
                },

                destroy: function () {
                    this.release();
                },

                parse: function (value) {
                    var number = parseFloat(value);

                    return value === '' || value === null || isNaN(number) ? null : number;
                },

                get atMin() {
                    return this.locked || (min !== null && this.value !== null && this.value <= min);
                },

                get atMax() {
                    return this.locked || (max !== null && this.value !== null && this.value >= max);
                },

                /* Typing keeps whatever is there, so "1." can become "1.5". */
                type: function (text) {
                    this.value = this.parse(text);
                },

                commit: function () {
                    if (this.value !== null) {
                        this.value = clamp(this.value);
                        this.$refs.input.value = this.value;
                    }
                },

                /* One step up or down, snapped onto the step grid first. */
                increment: function (direction) {
                    if (this.locked) {
                        return;
                    }

                    var current = this.value;

                    if (current === null) {
                        this.value = clamp(base);
                    } else {
                        var steps = (current - base) / step;
                        var snapped = direction > 0 ? Math.floor(steps + 1e-9) + 1 : Math.ceil(steps - 1e-9) - 1;

                        this.value = clamp(base + snapped * step);
                    }

                    this.$refs.input.value = this.value;
                    this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                },

                hold: function (direction) {
                    var self = this;

                    this.release();
                    this.increment(direction);
                    this.$refs.input.focus({ preventScroll: true });

                    this.holdTimer = setTimeout(function repeat() {
                        self.increment(direction);
                        self.holdTimer = setTimeout(repeat, 60);
                    }, 400);
                },

                release: function () {
                    clearTimeout(this.holdTimer);
                    this.holdTimer = null;
                },
            };
        },

        /**
         * Money field (<x-avian::currency>). The visible input is formatted
         * with the thousands and decimal separators as it is typed, keeping
         * the caret on the same digit; `value` is the plain number, which
         * the hidden input submits and x-modelable hands to Livewire.
         */
        auiCurrency: function (config) {
            config = config || {};

            var thousands = typeof config.thousands === 'string' ? config.thousands : ',';
            var decimal = typeof config.decimal === 'string' && config.decimal !== '' ? config.decimal : '.';
            var precision = Math.max(0, parseInt(config.precision, 10) || 0);
            var negative = config.negative === true;

            function group(digits) {
                return digits.replace(/\B(?=(\d{3})+(?!\d))/g, thousands);
            }

            /* Reads typed text into its display form and its number. Only
               digits, the decimal separator and a leading minus count, so
               a typed thousands separator is simply re-placed. */
            function read(text) {
                text = String(text || '');

                var minus = negative && /^\s*-/.test(text);
                var at = precision > 0 ? text.indexOf(decimal) : -1;
                var whole = (at >= 0 ? text.slice(0, at) : text).replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                var fraction = at >= 0 ? text.slice(at + decimal.length).replace(/\D/g, '').slice(0, precision) : null;

                if (whole === '' && fraction === null) {
                    return { display: minus ? '-' : '', value: null };
                }

                var display = (minus ? '-' : '') + group(whole === '' ? '0' : whole) + (fraction !== null ? decimal + fraction : '');
                var number = Number((minus ? '-' : '') + (whole || '0') + '.' + (fraction || '0'));

                return { display: display, value: number };
            }

            function format(number) {
                if (number === null || number === undefined || number === '' || isNaN(Number(number))) {
                    return '';
                }

                number = Number(number);

                var minus = number < 0 && negative;
                var parts = Math.abs(number).toFixed(precision).split('.');

                return (minus ? '-' : '') + group(parts[0]) + (precision > 0 ? decimal + parts[1] : '');
            }

            /* Characters that survive read(), used to put the caret back. */
            function significant(text) {
                var count = 0;

                for (var i = 0; i < text.length; i++) {
                    if (/\d|-/.test(text[i]) || text.substr(i, decimal.length) === decimal) {
                        count++;
                    }
                }

                return count;
            }

            return {
                value: null,

                init: function () {
                    var self = this;

                    try {
                        var initial = JSON.parse(this.$el.dataset.auiValue || 'null');

                        this.value = typeof initial === 'number' ? initial : null;
                    } catch (e) {}

                    /* A server-side change arrives here through x-modelable. */
                    this.$watch('value', function (value) {
                        var input = self.$refs.input;

                        if (read(input.value).value !== value) {
                            input.value = format(value);
                        }
                    });
                },

                get raw() {
                    if (this.value === null) {
                        return '';
                    }

                    var text = this.value.toFixed(precision);

                    return precision > 0 ? text.replace(/\.?0+$/, '') || '0' : text;
                },

                type: function (event) {
                    var input = event.target;
                    var caret = input.selectionStart === null ? input.value.length : input.selectionStart;
                    var before = significant(input.value.slice(0, caret));
                    var result = read(input.value);

                    input.value = result.display;
                    this.value = result.value;

                    /* Walk the new text until as many digits sit left of the caret. */
                    var position = 0;
                    var seen = 0;

                    while (position < result.display.length && seen < before) {
                        if (significant(result.display.charAt(position)) || result.display.substr(position, decimal.length) === decimal) {
                            seen++;
                        }

                        position++;
                    }

                    if (document.activeElement === input) {
                        input.setSelectionRange(position, position);
                    }
                },

                /* On leaving, pad the decimals: "1.250,5" becomes "1.250,50". */
                settle: function () {
                    this.$refs.input.value = format(this.value);
                },
            };
        },

        /**
         * Free-text tags (<x-avian::tags>). Enter, comma and Tab turn the
         * typed text into a tag, pasted text is split on commas and new
         * lines, and Backspace in the empty box takes the last tag back.
         */
        auiTags: function (config) {
            config = config || {};

            var max = Number(config.max) > 0 ? Number(config.max) : null;
            var unique = config.unique !== false;

            return {
                tags: [],

                init: function () {
                    try {
                        var initial = JSON.parse(this.$el.dataset.auiValue || '[]');

                        this.tags = Array.isArray(initial) ? initial.map(String) : [];
                    } catch (e) {}
                },

                get full() {
                    return max !== null && this.tags.length >= max;
                },

                add: function (text) {
                    var self = this;
                    var added = false;

                    String(text || '').split(/[,\n\r\t]+/).forEach(function (tag) {
                        tag = tag.trim();

                        if (tag === '' || self.full || (unique && self.tags.indexOf(tag) !== -1)) {
                            return;
                        }

                        self.tags.push(tag);
                        added = true;
                    });

                    return added;
                },

                remove: function (index) {
                    this.tags.splice(index, 1);

                    var self = this;

                    this.$nextTick(function () {
                        self.$refs.input.focus();
                    });
                },

                commit: function () {
                    var input = this.$refs.input;

                    if (input.value.trim() !== '') {
                        this.add(input.value);
                        input.value = '';
                    }
                },

                keydown: function (event) {
                    var input = event.target;

                    if (event.isComposing) {
                        return;
                    }

                    if (event.key === 'Enter' || event.key === ',' || (event.key === 'Tab' && input.value.trim() !== '')) {
                        if (event.key !== 'Tab' || ! this.full) {
                            event.preventDefault();
                        }

                        this.commit();

                        return;
                    }

                    if (event.key === 'Backspace' && input.value === '' && this.tags.length) {
                        event.preventDefault();
                        input.value = this.tags.pop();
                    }
                },

                /* A value picked from the suggestions list arrives as one
                   input event without typing: add it straight away. */
                picked: function (event) {
                    var input = event.target;
                    var list = input.list;

                    if (event.inputType && event.inputType !== 'insertReplacementText') {
                        return;
                    }

                    if (list && Array.prototype.some.call(list.options, function (option) {
                        return option.value === input.value;
                    })) {
                        this.commit();
                    }
                },

                paste: function (event) {
                    var text = (event.clipboardData || window.clipboardData).getData('text');

                    if (/[,\n\r\t]/.test(text)) {
                        event.preventDefault();
                        this.add(event.target.value + text);
                        event.target.value = '';
                    }
                },

                focusInput: function (event) {
                    if (event.target === this.$el && ! this.full) {
                        this.$refs.input.focus();
                    }
                },
            };
        },

        /**
         * One-time code (<x-avian::otp>): one box per character. `value` is
         * the whole code, which a hidden input submits and x-modelable hands
         * to Livewire; `aui-otp-complete` fires once every box is filled.
         */
        auiOtp: function (config) {
            config = config || {};

            var length = Math.max(1, parseInt(config.length, 10) || 6);
            var numeric = config.numeric !== false;

            function clean(text) {
                text = String(text || '');

                return numeric ? text.replace(/\D/g, '') : text.replace(/[^a-z0-9]/gi, '').toUpperCase();
            }

            return {
                value: '',

                init: function () {
                    var self = this;

                    this.value = clean(this.$el.dataset.auiValue).slice(0, length);

                    /* A server-side change arrives here through x-modelable. */
                    this.$watch('value', function (value) {
                        value = clean(value).slice(0, length);

                        self.boxes().forEach(function (box, index) {
                            if (box.value !== (value.charAt(index) || '')) {
                                box.value = value.charAt(index) || '';
                            }
                        });
                    });
                },

                /* $root, not $el: called from a box's own handlers, $el is that box. */
                boxes: function () {
                    return Array.prototype.slice.call(this.$root.querySelectorAll('.aui-otp-box'));
                },

                focusBox: function (index) {
                    var box = this.boxes()[Math.max(0, Math.min(length - 1, index))];

                    if (box) {
                        box.focus();
                        box.select();
                    }
                },

                read: function () {
                    var previous = this.value;
                    var code = this.boxes().map(function (box) {
                        return box.value;
                    }).join('');

                    this.value = code;

                    if (code.length === length && code !== previous) {
                        this.$dispatch('aui-otp-complete', { value: code });
                    }
                },

                /* Spread text over the boxes from `index` on. */
                fill: function (index, text) {
                    var boxes = this.boxes();
                    var chars = clean(text).split('');
                    var last = index;

                    for (var i = 0; i < chars.length && index + i < length; i++) {
                        boxes[index + i].value = chars[i];
                        last = index + i;
                    }

                    this.read();
                    this.focusBox(chars.length ? last + 1 : index);
                },

                type: function (index, event) {
                    var box = event.target;
                    var text = clean(box.value);

                    /* Autofill and some keyboards put the whole code in one box. */
                    if (text.length > 1) {
                        box.value = '';
                        this.fill(index, text);

                        return;
                    }

                    box.value = text;
                    this.read();

                    if (text !== '' && index < length - 1) {
                        this.focusBox(index + 1);
                    }
                },

                keydown: function (index, event) {
                    var box = event.target;

                    if (event.key === 'Backspace' && box.value === '' && index > 0) {
                        event.preventDefault();
                        this.boxes()[index - 1].value = '';
                        this.read();
                        this.focusBox(index - 1);
                    } else if (event.key === 'ArrowLeft' && index > 0) {
                        event.preventDefault();
                        this.focusBox(index - 1);
                    } else if (event.key === 'ArrowRight' && index < length - 1) {
                        event.preventDefault();
                        this.focusBox(index + 1);
                    } else if (event.key === 'Home') {
                        event.preventDefault();
                        this.focusBox(0);
                    } else if (event.key === 'End') {
                        event.preventDefault();
                        this.focusBox(length - 1);
                    } else if (event.key.length === 1 && ! event.ctrlKey && ! event.metaKey && box.value !== '' && clean(event.key) !== '') {
                        /* Typing over a filled box replaces its character. */
                        box.value = '';
                    }
                },

                paste: function (index, event) {
                    this.fill(index, (event.clipboardData || window.clipboardData).getData('text'));
                },
            };
        },

        /**
         * Colour field (<x-avian::color>): a picker panel (saturation and
         * brightness area, hue slider, eyedropper), a hex text box and preset
         * swatches, all writing the same `value`. The panel works in HSV and
         * keeps its own hue, so dragging through grey or black does not lose
         * it.
         */
        auiColor: function (config) {
            config = config || {};

            var messages = config.messages || {};

            function normalize(color) {
                color = String(color || '').trim().replace(/^#/, '').toLowerCase();

                if (/^[0-9a-f]{3}$/.test(color)) {
                    color = color.charAt(0) + color.charAt(0) + color.charAt(1) + color.charAt(1) + color.charAt(2) + color.charAt(2);
                }

                return /^[0-9a-f]{6}$/.test(color) ? '#' + color : null;
            }

            function clamp(number) {
                return Math.max(0, Math.min(1, number));
            }

            function toHsv(hex) {
                var r = parseInt(hex.substr(1, 2), 16) / 255;
                var g = parseInt(hex.substr(3, 2), 16) / 255;
                var b = parseInt(hex.substr(5, 2), 16) / 255;
                var max = Math.max(r, g, b);
                var delta = max - Math.min(r, g, b);
                var h = 0;

                if (delta) {
                    if (max === r) {
                        h = ((g - b) / delta) % 6;
                    } else if (max === g) {
                        h = (b - r) / delta + 2;
                    } else {
                        h = (r - g) / delta + 4;
                    }
                }

                return { h: Math.round((h * 60 + 360) % 360), s: max ? delta / max : 0, v: max };
            }

            function toHex(h, s, v) {
                function channel(n) {
                    var k = (n + h / 60) % 6;
                    var value = Math.round((v - v * s * Math.max(0, Math.min(k, 4 - k, 1))) * 255);

                    return (value < 16 ? '0' : '') + value.toString(16);
                }

                return '#' + channel(5) + channel(3) + channel(1);
            }

            /* Kept outside the reactive data: the getter below writes it. */
            var lastValid = null;

            /* The hex the panel itself last wrote, so the watcher does not
               re-derive (and round away) the hue the panel is holding. */
            var picked = null;

            return {
                value: '',

                /* The colour shown while the area or hue slider is being
                   dragged. `value` (and so wire:model) only takes it on
                   release, so a drag is one update, not one per pointer move. */
                preview: null,
                open: false,
                hue: 0,
                sat: 0,
                bright: 0,
                top: 0,
                left: 0,
                canEyedrop: typeof window.EyeDropper === 'function',

                init: function () {
                    var self = this;

                    this.value = this.$el.dataset.auiValue || '';
                    this.readValue();

                    /* A colour from elsewhere (typed, a preset, Livewire) wins
                       over one the panel has drawn but not committed yet. */
                    this.$watch('value', function (value) {
                        if (normalize(value) !== picked) {
                            self.preview = null;
                            self.readValue();
                        }
                    });
                },

                destroy: function () {
                    unfollowAnchor(this);
                },

                readValue: function () {
                    var color = normalize(this.value);

                    if (! color) {
                        return;
                    }

                    var hsv = toHsv(color);

                    /* Greys and black have no hue of their own: keep ours. */
                    if (hsv.s > 0 && hsv.v > 0) {
                        this.hue = hsv.h;
                    }

                    this.sat = hsv.s;
                    this.bright = hsv.v;
                },

                /* Shows the panel's colour without committing it. */
                draw: function () {
                    picked = toHex(this.hue, this.sat, this.bright);
                    this.preview = picked;
                },

                /* Hands the drawn colour to `value`, once. */
                commit: function () {
                    if (this.preview === null) {
                        return;
                    }

                    picked = this.preview;
                    this.preview = null;

                    if (this.value !== picked) {
                        this.value = picked;
                    }
                },

                write: function () {
                    this.draw();
                    this.commit();
                },

                get areaText() {
                    return String(messages.area || '')
                        .replace(':saturation', Math.round(this.sat * 100))
                        .replace(':brightness', Math.round(this.bright * 100));
                },

                toggle: function () {
                    if (this.open) {
                        this.hide(true);
                    } else {
                        this.show();
                    }
                },

                show: function () {
                    var self = this;

                    if (this.$el.classList.contains('is-disabled')) {
                        return;
                    }

                    this.readValue();
                    this.open = true;

                    /* Only an open panel needs to follow scrolling and resizing. */
                    unfollowAnchor(this);
                    followAnchor(this);

                    /* x-show reveals the panel after the next tick. */
                    this.$nextTick(function () {
                        self.reposition();
                        setTimeout(function () {
                            self.$refs.thumb.focus();
                        });
                    });
                },

                hide: function (restoreFocus) {
                    if (! this.open) {
                        return;
                    }

                    this.open = false;
                    this.commit();
                    unfollowAnchor(this);

                    if (restoreFocus) {
                        this.$refs.trigger.focus();
                    }
                },

                /* Tabbing out of the field closes the panel. */
                leave: function (event) {
                    if (this.open && event.relatedTarget && ! this.$el.contains(event.relatedTarget)) {
                        this.hide();
                    }
                },

                /* Below the field, left-aligned with it; above when it only fits there. */
                reposition: function () {
                    var panel = this.$refs.panel;

                    if (panel.style.display === 'none') {
                        panel.style.removeProperty('display');
                    }

                    var rect = this.$refs.control.getBoundingClientRect();
                    var width = panel.offsetWidth;
                    var height = panel.offsetHeight;
                    var below = rect.bottom + 6;
                    var above = rect.top - 6 - height;

                    this.top = below + height > window.innerHeight - FLOATING_MARGIN && above >= FLOATING_MARGIN ? above : below;
                    this.left = Math.max(FLOATING_MARGIN, Math.min(rect.left, window.innerWidth - width - FLOATING_MARGIN));
                },

                areaDown: function (event) {
                    var self = this;
                    var area = this.$refs.area;

                    if (event.button !== 0) {
                        return;
                    }

                    event.preventDefault();
                    this.$refs.thumb.focus();
                    this.areaAt(event);

                    if (area.setPointerCapture) {
                        area.setPointerCapture(event.pointerId);
                    }

                    function move(moveEvent) {
                        self.areaAt(moveEvent);
                    }

                    function end() {
                        area.removeEventListener('pointermove', move);
                        area.removeEventListener('pointerup', end);
                        area.removeEventListener('pointercancel', end);
                        self.commit();
                    }

                    area.addEventListener('pointermove', move);
                    area.addEventListener('pointerup', end);
                    area.addEventListener('pointercancel', end);
                },

                areaAt: function (event) {
                    var rect = this.$refs.area.getBoundingClientRect();

                    this.sat = clamp((event.clientX - rect.left) / rect.width);
                    this.bright = 1 - clamp((event.clientY - rect.top) / rect.height);
                    this.draw();
                },

                /* Arrows move the thumb 1% (10% with Shift); Home/End jump to the edges. */
                areaKey: function (event) {
                    var step = event.shiftKey ? 0.1 : 0.01;

                    switch (event.key) {
                        case 'ArrowLeft': this.sat = clamp(this.sat - step); break;
                        case 'ArrowRight': this.sat = clamp(this.sat + step); break;
                        case 'ArrowUp': this.bright = clamp(this.bright + step); break;
                        case 'ArrowDown': this.bright = clamp(this.bright - step); break;
                        case 'Home': this.sat = 0; break;
                        case 'End': this.sat = 1; break;
                        case 'PageUp': this.bright = 1; break;
                        case 'PageDown': this.bright = 0; break;
                        default: return;
                    }

                    event.preventDefault();
                    this.write();
                },

                /* The slider's `input` events draw; its `change` (on release,
                   or each keyboard step) commits. */
                pickHue: function (hue) {
                    this.hue = Math.max(0, Math.min(359, Number(hue) || 0));

                    /* A grey or black has no hue to show: bring some colour in. */
                    if (! this.sat || ! this.bright) {
                        this.sat = this.sat || 1;
                        this.bright = this.bright || 1;
                    }

                    this.draw();
                },

                eyedrop: function () {
                    var self = this;

                    if (! this.canEyedrop) {
                        return;
                    }

                    new window.EyeDropper().open().then(function (result) {
                        var color = normalize(result && result.sRGBHex);

                        if (color) {
                            self.value = color;
                        }
                    }).catch(function () {});
                },

                /* The picker only takes a full #rrggbb, so it keeps the last
                   valid colour while a hex is half typed. */
                get picker() {
                    var color = normalize(this.preview || this.value);

                    if (color) {
                        lastValid = color;
                    }

                    return color || lastValid || '#000000';
                },

                settle: function () {
                    var color = normalize(this.value);

                    if (color) {
                        this.value = color;
                    }
                },
            };
        },

        /**
         * Star rating (<x-avian::rating>). The stars are radios; `hover`
         * previews a rating under the pointer, and a `clearable` rating is
         * taken back off by clicking its chosen star again.
         */
        auiRating: function (config) {
            config = config || {};

            return {
                value: null,
                hover: null,
                clearable: config.clearable === true,

                init: function () {
                    try {
                        var initial = JSON.parse(this.$el.dataset.auiValue || 'null');

                        this.value = typeof initial === 'number' && initial > 0 ? initial : null;
                    } catch (e) {}
                },

                pick: function (star, event) {
                    /* The label's click is followed by one on its radio. */
                    if (event.target.tagName === 'INPUT') {
                        return;
                    }

                    if (this.clearable && this.value === star) {
                        event.preventDefault();
                        this.value = null;
                        this.hover = null;
                    }
                },
            };
        },

        /**
         * Sortable list (<x-avian::sortable>). Items are moved in the DOM as
         * they are dragged (pointer events, so mouse, pen and touch), or
         * picked up with Space and moved with the arrow keys. Lists sharing
         * a `group` trade items. After a drop each list touched re-reads its
         * order into `value` (x-modelable), renames the moved item's hidden
         * input to its own `name`, and the target list dispatches `aui-sort`.
         */
        auiSortable: function (config) {
            config = config || {};

            var messages = config.messages || {};
            var NO_DRAG = 'a, button, input, select, textarea, label, [contenteditable], [data-no-drag]';

            function say(template, item, list) {
                var items = list ? sortItems(list) : [];

                return String(template || '')
                    .replace(':item', itemLabel(item))
                    .replace(':position', items.indexOf(item) + 1)
                    .replace(':total', items.length);
            }

            return {
                value: [],
                onPointerDown: null,
                onKeydown: null,
                onSync: null,

                init: function () {
                    var self = this;

                    this.value = this.read();
                    this.$el.classList.toggle('is-empty', this.value.length === 0);

                    this.onPointerDown = function (event) {
                        self.pointerDown(event);
                    };

                    this.onKeydown = function (event) {
                        self.keydown(event);
                    };

                    /* Another list of the group moved an item in or out. */
                    this.onSync = function () {
                        self.sync();
                    };

                    this.$el.addEventListener('pointerdown', this.onPointerDown);
                    this.$el.addEventListener('keydown', this.onKeydown);
                    this.$el.addEventListener('aui-sortable-sync', this.onSync);
                },

                destroy: function () {
                    this.$el.removeEventListener('pointerdown', this.onPointerDown);
                    this.$el.removeEventListener('keydown', this.onKeydown);
                    this.$el.removeEventListener('aui-sortable-sync', this.onSync);
                },

                read: function () {
                    return sortItems(this.$el).map(function (item) {
                        return item.dataset.auiSortValue;
                    });
                },

                sync: function () {
                    var name = config.name;

                    sortItems(this.$el).forEach(function (item) {
                        var input = item.querySelector('[data-aui-sort-input]');

                        if (input && name) {
                            input.name = name + '[]';
                        } else if (input) {
                            input.removeAttribute('name');
                        }
                    });

                    this.$el.classList.toggle('is-empty', sortItems(this.$el).length === 0);
                    this.value = this.read();
                },

                /* Lists this one can hand items to, in page order. */
                lists: function () {
                    if (! config.group) {
                        return [this.$el];
                    }

                    var group = config.group;

                    return Array.prototype.filter.call(document.querySelectorAll('.aui-sortable[data-aui-sort-group]'), function (list) {
                        return list.dataset.auiSortGroup === group && ! list.classList.contains('is-disabled');
                    });
                },

                /* Settles a move: both lists re-read, the target announces it. */
                finish: function (item, from, fromIndex) {
                    var to = item.parentElement;
                    var toIndex = sortItems(to).indexOf(item);

                    if (from !== to) {
                        from.dispatchEvent(new CustomEvent('aui-sortable-sync'));
                    }

                    to.dispatchEvent(new CustomEvent('aui-sortable-sync'));

                    if (from === to && fromIndex === toIndex) {
                        return;
                    }

                    to.dispatchEvent(new CustomEvent('aui-sort', {
                        bubbles: true,
                        detail: {
                            value: sortItems(to).map(function (element) { return element.dataset.auiSortValue; }),
                            item: item.dataset.auiSortValue,
                            from: listName(from),
                            to: listName(to),
                            fromIndex: fromIndex,
                            toIndex: toIndex,
                        },
                    }));
                },

                pointerDown: function (event) {
                    var self = this;
                    var item = event.target.closest('.aui-sortable-item');

                    if (config.disabled || event.button !== 0 || ! item || item.parentElement !== this.$el) {
                        return;
                    }

                    if (config.handle ? ! event.target.closest('.aui-sortable-handle') : event.target.closest(NO_DRAG)) {
                        return;
                    }

                    var from = this.$el;
                    var fromIndex = sortItems(from).indexOf(item);
                    var startX = event.clientX;
                    var startY = event.clientY;
                    var dragging = false;
                    var ghost = null;

                    function move(moveEvent) {
                        if (! dragging) {
                            if (Math.abs(moveEvent.clientX - startX) + Math.abs(moveEvent.clientY - startY) < 6) {
                                return;
                            }

                            dragging = true;
                            ghost = sortGhost(item);
                            item.classList.add('is-dragging');
                            document.body.classList.add('aui-sorting');

                            /* Lift on the next frame so the tilt and shadow animate in. */
                            requestAnimationFrame(function () {
                                if (ghost) {
                                    ghost.element.classList.add('is-lifted');
                                }
                            });
                        }

                        moveEvent.preventDefault();
                        ghost.element.style.translate = (moveEvent.clientX - startX) + 'px ' + (moveEvent.clientY - startY) + 'px';
                        self.dragOver(item, moveEvent.clientX, moveEvent.clientY);

                        /* Scroll the page when dragging near its top or bottom edge. */
                        if (moveEvent.clientY < 40) {
                            window.scrollBy(0, -12);
                        } else if (moveEvent.clientY > window.innerHeight - 40) {
                            window.scrollBy(0, 12);
                        }
                    }

                    function end() {
                        window.removeEventListener('pointermove', move);
                        window.removeEventListener('pointerup', end);
                        window.removeEventListener('pointercancel', end);

                        if (! dragging) {
                            return;
                        }

                        document.body.classList.remove('aui-sorting');

                        /* Glide the ghost into the item's slot, then reveal the item. */
                        var dropped = ghost;
                        var settle = function () {
                            dropped.element.remove();
                            item.classList.remove('is-dragging');
                        };

                        ghost = null;

                        if (sortReducedMotion()) {
                            settle();
                        } else {
                            var slot = item.getBoundingClientRect();

                            dropped.element.classList.remove('is-lifted');
                            dropped.element.classList.add('is-dropping');
                            dropped.element.style.translate = (slot.left - dropped.left) + 'px ' + (slot.top - dropped.top) + 'px';
                            setTimeout(settle, 200);
                        }

                        /* Swallow the click the browser fires after the drop. */
                        var swallow = function (clickEvent) {
                            clickEvent.stopPropagation();
                            clickEvent.preventDefault();
                        };

                        window.addEventListener('click', swallow, true);
                        setTimeout(function () {
                            window.removeEventListener('click', swallow, true);
                        }, 0);

                        self.finish(item, from, fromIndex);
                    }

                    window.addEventListener('pointermove', move, { passive: false });
                    window.addEventListener('pointerup', end);
                    window.addEventListener('pointercancel', end);
                },

                /* Puts the dragged item before or after whatever is under the pointer. */
                dragOver: function (item, x, y) {
                    var lists = this.lists();

                    item.style.pointerEvents = 'none';
                    var under = document.elementFromPoint(x, y);
                    item.style.pointerEvents = '';

                    var list = under ? under.closest('.aui-sortable') : null;

                    if (! list || lists.indexOf(list) === -1) {
                        return;
                    }

                    var over = under.closest('.aui-sortable-item');

                    /* An item still sliding out of the way would bounce the drag back. */
                    if (over === item || (over && over.dataset.auiFlip)) {
                        return;
                    }

                    var horizontal = list.classList.contains('aui-sortable-horizontal');

                    if (over && over.parentElement === list) {
                        var rect = over.getBoundingClientRect();
                        var before = horizontal ? x < rect.left + rect.width / 2 : y < rect.top + rect.height / 2;
                        var target = before ? over : over.nextElementSibling;

                        if (target !== item) {
                            this.place(item, list, target);
                        }

                        return;
                    }

                    if (over) {
                        return;
                    }

                    /* Over the list's own space: past its last item, or an empty list. */
                    var items = sortItems(list);
                    var last = items[items.length - 1];

                    if (! last) {
                        this.place(item, list, list.firstElementChild);
                    } else if (last !== item) {
                        var box = last.getBoundingClientRect();

                        if (horizontal ? x > box.right : y > box.bottom) {
                            this.place(item, list, last.nextElementSibling);
                        }
                    }
                },

                place: function (item, list, before) {
                    var from = item.parentElement;

                    sortFlip([from, list], function () {
                        list.insertBefore(item, before);
                    });
                    list.classList.remove('is-empty');
                    from.classList.toggle('is-empty', sortItems(from).length === 0);
                },

                keydown: function (event) {
                    var item = event.target.closest('.aui-sortable-item');

                    if (config.disabled || ! item || item.parentElement !== this.$el) {
                        return;
                    }

                    if (config.handle && ! event.target.closest('.aui-sortable-handle')) {
                        return;
                    }

                    if (config.handle ? false : event.target !== item) {
                        return;
                    }

                    var grab = sortGrab && sortGrab.item === item ? sortGrab : null;
                    var key = event.key;

                    if (! grab) {
                        if (key === ' ' || key === 'Enter') {
                            event.preventDefault();
                            sortGrab = { item: item, from: this.$el, fromIndex: sortItems(this.$el).indexOf(item), next: item.nextElementSibling };
                            item.classList.add('is-grabbed');
                            this.announce(say(messages.picked, item, this.$el));
                        }

                        return;
                    }

                    var focused = event.target;
                    var horizontal = config.horizontal;
                    var back = horizontal ? 'ArrowLeft' : 'ArrowUp';
                    var forward = horizontal ? 'ArrowRight' : 'ArrowDown';
                    var across = horizontal ? { ArrowUp: -1, ArrowDown: 1 } : { ArrowLeft: -1, ArrowRight: 1 };

                    if (key === back || key === forward) {
                        event.preventDefault();

                        var items = sortItems(this.$el);
                        var index = items.indexOf(item);
                        var sibling = items[index + (key === back ? -1 : 1)];

                        if (sibling) {
                            var list = this.$el;

                            sortFlip([list], function () {
                                list.insertBefore(item, key === back ? sibling : sibling.nextElementSibling);
                            });
                        }
                    } else if (across[key] && config.group) {
                        event.preventDefault();

                        var lists = this.lists();
                        var target = lists[lists.indexOf(this.$el) + across[key]];

                        if (target) {
                            var position = sortItems(this.$el).indexOf(item);
                            var targetItems = sortItems(target);
                            var anchor = targetItems[Math.min(position, targetItems.length)];
                            var tail = targetItems[targetItems.length - 1];

                            this.place(item, target, anchor || (tail ? tail.nextElementSibling : target.firstElementChild));
                        }
                    } else if (key === ' ' || key === 'Enter' || key === 'Tab') {
                        if (key !== 'Tab') {
                            event.preventDefault();
                        }

                        sortGrab = null;
                        item.classList.remove('is-grabbed');
                        this.finish(item, grab.from, grab.fromIndex);
                        this.announce(say(messages.dropped, item, item.parentElement));

                        return;
                    } else if (key === 'Escape') {
                        event.preventDefault();
                        sortGrab = null;
                        item.classList.remove('is-grabbed');
                        sortFlip([item.parentElement, grab.from], function () {
                            grab.from.insertBefore(item, grab.next && grab.next.parentElement === grab.from ? grab.next : null);
                        });
                        grab.from.dispatchEvent(new CustomEvent('aui-sortable-sync'));
                        item.parentElement.dispatchEvent(new CustomEvent('aui-sortable-sync'));
                        this.announce(say(messages.cancelled, item, grab.from));
                        focused.focus();

                        return;
                    } else {
                        return;
                    }

                    /* Moving a node can drop its focus: put it back. */
                    focused.focus();
                    this.announce(say(messages.moved, item, item.parentElement));
                },

                announce: function (text) {
                    var target = sortGrab ? sortGrab.item.parentElement : this.$el;
                    var region = target.querySelector(':scope > [aria-live]') || this.$el.querySelector(':scope > [aria-live]');

                    if (region) {
                        region.textContent = text;
                    }
                },
            };
        },

        /**
         * Carousel (<x-avian::carousel>) on a native scroll-snap track: the
         * arrows and dots scroll it, and scrolling (a swipe, a trackpad)
         * updates `current`. A page is one slide; the last page is the one
         * that shows the final slide. Autoplay waits while the carousel is
         * hovered, focused or off screen, and never runs for reduced motion.
         */
        auiCarousel: function (config) {
            config = config || {};

            var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            return {
                current: 0,
                pages: 1,
                hovered: false,
                focused: false,
                paused: ! config.autoplay || reduced,
                timer: null,
                resizer: null,

                init: function () {
                    var self = this;

                    this.measure();

                    if (window.ResizeObserver) {
                        this.resizer = new ResizeObserver(function () {
                            self.measure();
                        });
                        this.resizer.observe(this.$refs.track);
                    }

                    if (config.autoplay) {
                        this.timer = setInterval(function () {
                            if (self.playing && ! document.hidden) {
                                self.next(true);
                            }
                        }, config.autoplay);
                    }
                },

                destroy: function () {
                    clearInterval(this.timer);

                    if (this.resizer) {
                        this.resizer.disconnect();
                    }
                },

                get playing() {
                    return ! this.paused && ! this.hovered && ! this.focused;
                },

                get canPrevious() {
                    return config.loop || this.current > 0;
                },

                get canNext() {
                    return config.loop || this.current < this.pages - 1;
                },

                slides: function () {
                    return Array.prototype.filter.call(this.$refs.track.children, function (child) {
                        return child.classList.contains('aui-carousel-slide');
                    });
                },

                /* Pages left to scroll, and each slide's "2 of 5" name. */
                measure: function () {
                    var track = this.$refs.track;
                    var slides = this.slides();
                    var label = config.slideLabel || ':number of :total';
                    var maxScroll = track.scrollWidth - track.clientWidth;
                    var origin = slides.length ? slides[0].offsetLeft : 0;

                    /* A page starts at each slide that can still scroll to
                       the left edge, plus one last page at the far end. */
                    var starts = slides.filter(function (slide, index) {
                        return index > 0 && slide.offsetLeft - origin < maxScroll - 2;
                    }).length;

                    slides.forEach(function (slide, index) {
                        slide.setAttribute('aria-label', label.replace(':number', index + 1).replace(':total', slides.length));
                    });

                    this.pages = ! slides.length ? 0 : (maxScroll > 2 ? starts + 2 : 1);
                    this.settle();
                },

                settle: function () {
                    var track = this.$refs.track;
                    var slides = this.slides();

                    if (! slides.length) {
                        return;
                    }

                    var origin = slides[0].offsetLeft;
                    var nearest = 0;

                    slides.forEach(function (slide, index) {
                        if (Math.abs(slide.offsetLeft - origin - track.scrollLeft) < Math.abs(slides[nearest].offsetLeft - origin - track.scrollLeft)) {
                            nearest = index;
                        }
                    });

                    /* At the far end the last page is showing, wherever it snapped. */
                    if (track.scrollLeft >= track.scrollWidth - track.clientWidth - 2) {
                        nearest = this.pages - 1;
                    }

                    this.current = Math.min(nearest, Math.max(0, this.pages - 1));
                },

                go: function (index) {
                    var slides = this.slides();

                    if (! slides.length) {
                        return;
                    }

                    index = Math.max(0, Math.min(this.pages - 1, index));
                    this.current = index;
                    this.$refs.track.scrollTo({
                        left: slides[index].offsetLeft - slides[0].offsetLeft,
                        behavior: reduced ? 'auto' : 'smooth',
                    });
                },

                next: function () {
                    if (this.current < this.pages - 1) {
                        this.go(this.current + 1);
                    } else if (config.loop) {
                        this.go(0);
                    }
                },

                previous: function () {
                    if (this.current > 0) {
                        this.go(this.current - 1);
                    } else if (config.loop) {
                        this.go(this.pages - 1);
                    }
                },

                toggle: function () {
                    this.paused = ! this.paused;
                },
            };
        },

        /**
         * Image gallery with a lightbox (<x-avian::gallery>). The lightbox is
         * teleported to <body>; it keeps Tab inside, locks the page scroll,
         * moves with the arrow keys or a swipe, and hands focus back to the
         * thumbnail that opened it.
         */
        auiGallery: function () {
            return {
                images: [],
                index: 0,
                isOpen: false,
                returnFocus: null,
                swipeX: undefined,
                swipeY: undefined,

                init: function () {
                    try {
                        var images = JSON.parse(this.$el.dataset.auiImages || '[]');

                        this.images = Array.isArray(images) ? images : [];
                    } catch (e) {}
                },

                destroy: function () {
                    if (this.isOpen) {
                        unlockScroll();
                    }
                },

                get image() {
                    return this.images[this.index] || { src: '', alt: '', caption: '' };
                },

                open: function (index, trigger) {
                    var self = this;

                    if (! this.images.length) {
                        return;
                    }

                    this.index = Math.max(0, Math.min(this.images.length - 1, index));
                    this.returnFocus = trigger || document.activeElement;

                    if (! this.isOpen) {
                        lockScroll();
                    }

                    this.isOpen = true;
                    this.$nextTick(function () {
                        self.$refs.close.focus();
                    });
                },

                close: function () {
                    if (! this.isOpen) {
                        return;
                    }

                    this.isOpen = false;
                    unlockScroll();
                    restoreFocus(this.returnFocus, this.$refs.dialog);
                },

                next: function () {
                    this.index = (this.index + 1) % this.images.length;
                },

                previous: function () {
                    this.index = (this.index - 1 + this.images.length) % this.images.length;
                },

                keydown: function (event) {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        event.stopPropagation();
                        this.close();
                    } else if (event.key === 'ArrowRight') {
                        event.preventDefault();
                        this.next();
                    } else if (event.key === 'ArrowLeft') {
                        event.preventDefault();
                        this.previous();
                    } else if (event.key === 'Home') {
                        event.preventDefault();
                        this.index = 0;
                    } else if (event.key === 'End') {
                        event.preventDefault();
                        this.index = this.images.length - 1;
                    } else if (event.key === 'Tab') {
                        trapTab(event, this.$refs.dialog);
                    }
                },

                swipeStart: function (event) {
                    this.swipeX = event.clientX;
                    this.swipeY = event.clientY;
                },

                swipeEnd: function (event) {
                    if (this.swipeX === undefined || this.images.length < 2) {
                        return;
                    }

                    var dx = event.clientX - this.swipeX;
                    var dy = event.clientY - this.swipeY;

                    this.swipeX = undefined;

                    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                        dx < 0 ? this.next() : this.previous();
                    }
                },
            };
        },
    };

    /*
     * x-data resolves an unknown name against the global scope, so exposing the
     * factories here keeps the components working even when this file is loaded
     * after Alpine has already started.
     */
    Object.keys(components).forEach(function (name) {
        if (! window[name]) {
            window[name] = components[name];
        }
    });

    var registered = false;

    function register(Alpine) {
        if (registered || ! Alpine) {
            return;
        }

        registered = true;

        Object.keys(components).forEach(function (name) {
            Alpine.data(name, components[name]);
        });
    }

    /* Imperative API for code that is not running inside Alpine. */
    window.AvianUI = window.AvianUI || {
        openModal: function (name) {
            window.dispatchEvent(new CustomEvent('aui-modal-open', { detail: { name: name } }));
        },
        closeModal: function (name) {
            window.dispatchEvent(new CustomEvent('aui-modal-close', { detail: { name: name || null } }));
        },
        /* Drawers share the modal's events. */
        openDrawer: function (name) {
            window.AvianUI.openModal(name);
        },
        closeDrawer: function (name) {
            window.AvianUI.closeModal(name);
        },
        confirm: confirmDialog,
        toast: toast,
        openCommand: function (name) {
            window.dispatchEvent(new CustomEvent('aui-command-open', { detail: { name: name || null } }));
        },
        closeCommand: function () {
            window.dispatchEvent(new CustomEvent('aui-command-close'));
        },
        copy: copyText,
        /* Replace an editor's content, or insert HTML at its cursor. */
        setEditor: function (name, html) {
            window.dispatchEvent(new CustomEvent('aui-editor-set', { detail: { name: name, html: html } }));
        },
        insertIntoEditor: function (name, html) {
            window.dispatchEvent(new CustomEvent('aui-editor-insert', { detail: { name: name, html: html } }));
        },
    };

    document.addEventListener('alpine:init', function () {
        register(window.Alpine);
    });

    /* wire:navigate replaces the body: never leave it locked behind. */
    document.addEventListener('livewire:navigating', releaseScroll);
})();
