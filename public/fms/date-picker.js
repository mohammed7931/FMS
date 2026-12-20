function fmsDatePicker(today, pastOnly) {
    const months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    const max = pastOnly ? today : '9999-12-31';
    const pad = n => String(n).padStart(2, '0');
    return {
        today, maxYear: Number(max.slice(0, 4)),
        step: 'year', decade: 0, year: 0, month: 0, selected: [],
        open() {
            this.selected = this.$refs.field.value.split('-').map(Number);
            this.decade = Math.floor((this.selected[0] || Number(today.slice(0, 4))) / 10) * 10;
            this.step = 'year';
            this.$refs.panel.showModal();
            this.focusChoice();
        },
        focusChoice() {
            this.$nextTick(() => {
                const grid = this.$refs.choices;
                (grid.querySelector('[aria-pressed="true"]:enabled') || grid.querySelector('button:enabled'))?.focus();
            });
        },
        get heading() {
            if (this.step === 'year') return 'اختر السنة';
            if (this.step === 'month') return 'اختر الشهر — ' + this.year;
            return 'اختر اليوم — ' + months[this.month - 1] + ' ' + this.year;
        },
        get options() {
            const items = [];
            const [y, m, d] = this.selected;
            if (this.step === 'year') {
                for (let i = Math.max(1, this.decade); i <= Math.min(this.decade + 9, this.maxYear); i++) {
                    items.push({value: i, label: i, selected: i === y, disabled: false});
                }
            } else if (this.step === 'month') {
                months.forEach((label, i) => items.push({value: i + 1, label,
                    selected: y === this.year && m === i + 1, disabled: this.iso(i + 1, 1) > max}));
            } else {
                const end = new Date(0);
                end.setUTCFullYear(this.year, this.month, 0);
                for (let i = 1; i <= end.getUTCDate(); i++) {
                    items.push({value: i, label: i, selected: y === this.year && m === this.month && i === d,
                        disabled: this.iso(this.month, i) > max});
                }
            }
            return items;
        },
        iso(month, day) {
            return String(this.year).padStart(4, '0') + '-' + pad(month) + '-' + pad(day);
        },
        choose(value) {
            if (this.step === 'day') return this.commit(this.iso(this.month, value));
            if (this.step === 'year') {
                this.year = value;
                this.step = 'month';
            } else {
                this.month = value;
                this.step = 'day';
            }
            this.focusChoice();
        },
        back() {
            this.step = this.step === 'day' ? 'month' : 'year';
            this.focusChoice();
        },
        commit(value) {
            if (value > max) return;
            const {field, panel} = this.$refs;
            field.value = value;
            field.dispatchEvent(new Event('input', {bubbles: true}));
            panel.close();
            field.focus();
        },
    };
}
