@props([
    'id',
    'model',
    'options',
    'placeholder' => 'ابحث أو اختر من القائمة',
    'emptyLabel' => 'مسح الاختيار',
    'required' => false,
    'context' => '',
])
@php
    // A changed option set (e.g. selecting another point) remounts the selector.
    // Selection itself stays synced with the Livewire property without remounting.
    $choices = array_values($options);
    $pickerKey = $id.'-'.hash('sha256', json_encode([$choices, $context, $required, $emptyLabel], JSON_THROW_ON_ERROR));
@endphp
<div class="fms-combobox" wire:key="{{ $pickerKey }}">
    <div wire:ignore
         x-data="fmsSearchableSelect(@js($choices), @js($model), @js($emptyLabel), @js($required))"
         @click.outside="close()"
         @focusout="if (!$el.contains($event.relatedTarget)) close()">
        <div class="fms-combobox__control">
            <input id="{{ $id }}" class="fms-combobox__input" type="text"
                   x-ref="input" x-effect="syncSelection($el)" role="combobox" autocomplete="off"
                   spellcheck="false" aria-autocomplete="list"
                   aria-controls="{{ $id }}-list"
                   aria-required="{{ $required ? 'true' : 'false' }}"
                   :aria-expanded="open.toString()"
                   :aria-activedescendant="open && matches.length ? '{{ $id }}-option-' + active : null"
                   :value="open ? query : selectedLabel"
                   placeholder="{{ $placeholder }}"
                   @focus="show()" @click="show()" @input="search($event.target.value)"
                   @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
                   @keydown.enter.prevent="enter()" @keydown.escape.stop.prevent="close()"
                   @keydown.tab="close()">
            <button type="button" class="fms-combobox__toggle" tabindex="-1"
                    aria-label="فتح أو إغلاق القائمة" :aria-expanded="open.toString()"
                    @mousedown.prevent @click="toggle()">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="m5 7.5 5 5 5-5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>
        <ul id="{{ $id }}-list" class="fms-combobox__list" role="listbox"
            x-ref="list" x-cloak x-show="open" @mousedown.prevent>
            <template x-for="(option, index) in matches" :key="String(option.value)">
                <li role="option" class="fms-combobox__option"
                    :id="'{{ $id }}-option-' + index" :data-index="index"
                    :aria-selected="(selected === String(option.value)).toString()"
                    :class="{'is-active': active === index}"
                    @mouseenter="active = index" @click="choose(option.value)"
                    x-text="option.label"></li>
            </template>
            <li class="fms-combobox__empty" role="presentation" x-show="matches.length === 0">لا توجد نتائج مطابقة</li>
        </ul>
    </div>
</div>
