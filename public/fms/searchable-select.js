/* FMS v1.9 — accessible searchable selector using Livewire's bundled Alpine. */
(function () {
    'use strict';

    function normalize(value) {
        return String(value ?? '')
            .normalize('NFKC')
            .toLowerCase()
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/ى/g, 'ي')
            .replace(/[٠-٩۰-۹]/g, digit => String(digit.charCodeAt(0) - (digit >= "۰" ? 0x06F0 : 0x0660)))
            .replace(/\s+/g, ' ')
            .trim();
    }

    function createSelector(options, model, emptyLabel, required) {
        return {
            options,
            model,
            emptyLabel,
            required,
            query: '',
            open: false,
            active: 0,

            get selected() {
                return String(this.$wire.$get(this.model) ?? '');
            },

            get selectedLabel() {
                return this.options.find(option => String(option.value) === this.selected)?.label
                    ?? (this.required ? '' : this.emptyLabel);
            },

            get matches() {
                const words = normalize(this.query).split(' ').filter(Boolean);
                const choices = this.options.filter(option => {
                    const text = normalize(option.label + ' ' + (option.search ?? ''));
                    return words.every(word => text.includes(word));
                });
                if (!words.length && (!this.required || this.selected)) {
                    return [{ value: '', label: this.emptyLabel }, ...choices];
                }
                return choices;
            },

            syncSelection(input) {
                const valid = this.options.some(option => String(option.value) === this.selected);
                input.setCustomValidity(this.required && !valid
                    ? 'يرجى اختيار قيمة من القائمة.' : '');
            },

            show() {
                if (this.open || this.$refs.input.disabled) return;
                this.query = '';
                this.open = true;
                this.active = 0;
            },

            close() {
                this.open = false;
                this.query = '';
                this.active = 0;
            },

            toggle() {
                if (this.open) {
                    this.close();
                    return;
                }
                this.$refs.input.focus();
                this.show();
            },

            search(value) {
                this.show();
                this.query = value;
                this.active = 0;
                if (this.$refs.list) this.$refs.list.scrollTop = 0;
            },

            move(direction) {
                if (!this.open) {
                    this.show();
                    return;
                }
                const count = this.matches.length;
                if (!count) return;
                this.active = (this.active + direction + count) % count;
                this.$nextTick(() => {
                    this.$refs.list?.querySelector('[data-index="' + this.active + '"]')
                        ?.scrollIntoView({ block: 'nearest' });
                });
            },

            choose(value) {
                const id = String(value);
                if (id !== '' && !this.options.some(option => String(option.value) === id)) return;
                this.close();
                if (id !== this.selected) this.$wire.$set(this.model, id, true);
            },

            enter() {
                if (!this.open) {
                    this.show();
                    return;
                }
                const option = this.matches[this.active];
                if (option) this.choose(option.value);
            }
        };
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { normalize, createSelector };
    } else {
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('fmsSearchableSelect', createSelector);
        });
    }
})();
