@props(['id', 'label', 'required' => false, 'pastOnly' => false])
<div class="fms-date" wire:key="{{ $id }}"
     x-data="fmsDatePicker(@js(now(config('fms.business_timezone'))->toDateString()), @js($pastOnly))">
    <label for="{{ $id }}">{{ $label }}{{ $required ? ' *' : '' }}</label>
    <div class="fms-date-control{{ $required ? '' : ' is-clearable' }}">
        <button type="button" @click="open()" aria-haspopup="dialog" aria-label="اختيار {{ $label }}">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 10h18"/>
            </svg>
        </button>
        <input id="{{ $id }}" x-ref="field" {{ $attributes }} type="text" readonly dir="ltr"
               aria-required="{{ $required ? 'true' : 'false' }}" placeholder="YYYY-MM-DD"
               aria-haspopup="dialog" @click="open()" @keydown.enter.prevent="open()" @keydown.space.prevent="open()">
        @unless($required)
            <button type="button" class="fms-date-clear" @click="commit('')" aria-label="مسح {{ $label }}" title="مسح التاريخ">×</button>
        @endunless
    </div>
    <dialog wire:ignore x-ref="panel" class="fms-date-panel" aria-label="{{ $label }}"
            @click.self="$refs.panel.close()">
        <div class="fms-date-body">
            <header>
                <strong aria-live="polite" x-text="heading"></strong>
                <button type="button" @click="$refs.panel.close()">إغلاق</button>
            </header>
            <div class="fms-decades" x-show="step === 'year'">
                <button type="button" @click="decade -= 10" :disabled="decade === 0" aria-label="العقد السابق">→</button>
                <span dir="ltr" x-text="Math.max(1, decade) + ' – ' + Math.min(decade + 9, maxYear)"></span>
                <button type="button" @click="decade += 10" :disabled="decade + 10 > maxYear" aria-label="العقد التالي">←</button>
            </div>
            <div class="fms-date-grid" :data-step="step" x-ref="choices">
                <template x-for="item in options" :key="step + item.value">
                    <button type="button" :disabled="item.disabled" :aria-pressed="item.selected"
                            @click="choose(item.value)" x-text="item.label"></button>
                </template>
            </div>
            <footer>
                <button type="button" @click="commit(today)">اليوم</button>
                <button type="button" x-show="step !== 'year'" @click="back()">رجوع</button>
            </footer>
        </div>
    </dialog>
</div>
