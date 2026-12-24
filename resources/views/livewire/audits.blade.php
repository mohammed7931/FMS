<div class="space-y-5">
@php
    $labels = [
        'operation.corrected'=>'تصحيح عملية', 'operation.posted'=>'تسجيل عملية',
        'master.created'=>'إضافة سجل', 'master.updated'=>'تعديل سجل', 'master.activated'=>'تفعيل سجل',
        'master.disabled'=>'تعطيل سجل', 'user.created'=>'إضافة مستخدم', 'user.updated'=>'تعديل مستخدم',
        'user.status'=>'حالة الحساب', 'user.password_reset'=>'تغيير كلمة المرور', 'settings.updated'=>'تعديل الإعدادات',
    ];
    $entities = ['fuel_operations'=>'عملية وقود','locations'=>'نقطة','funding_sources'=>'جهة مانحة','vehicles'=>'سيارة','generators'=>'مولد','users'=>'مستخدم','settings'=>'الإعدادات'];
@endphp
<header><h1 class="page-heading">سجل التدقيق</h1><p class="hint">سجل للقراءة فقط · يحتفظ بالتعديلات والأسباب والموظفين</p></header><section class="panel space-y-3"><div class="form-grid"><input wire:model.live.debounce.300ms="search" placeholder="بحث باسم الموظف" aria-label="بحث"><select wire:model.live="event" aria-label="نوع الحدث"><option value="">جميع الأحداث</option>@foreach($events as $e)<option value="{{ $e }}">{{ $labels[$e] ?? $e }}</option>@endforeach</select></div><div class="table-wrap"><table class="data-table"><thead><tr><th>الوقت</th><th>الموظف</th><th>الحدث</th><th>المرجع</th><th>السبب</th><th>التفاصيل</th></tr></thead><tbody>@forelse($rows as $r)<tr data-event="{{ $r->event }}" wire:key="audit-{{ $r->id }}"><td>{{ $r->created_at }}</td><td>{{ $r->actor_snapshot }}</td><td><span class="badge {{ $r->event === 'operation.corrected' ? 'badge-warning' : 'badge-info' }}">{{ $labels[$r->event] ?? $r->event }}</span></td><td>{{ $entities[$r->entity_type] ?? $r->entity_type }} #{{ $r->entity_id }}</td><td>{{ $r->reason??'—' }}</td><td>
    @if($detail === (int) $r->id)
        <button class="btn-secondary" wire:click="inspect({{ $r->id }})" aria-expanded="true">إغلاق</button>
    @else
        <button class="btn-secondary" wire:click="inspect({{ $r->id }})" aria-expanded="false">عرض</button>
    @endif
</td></tr>
@if($detail === (int) $r->id)
    @php
        $changes = \App\Support\AuditDetails::rows($r);
        $compare = $r->before_data !== null;
        $corrected = $r->event === 'operation.corrected';
    @endphp
    <tr wire:key="changes-{{ $r->id }}">
        <td colspan="6">
            @if($changes === null)
                تفاصيل هذا الحدث غير متاحة.
            @elseif(!$changes)
                لا توجد تغييرات لعرضها.
            @else
                <table class="data-table" aria-label="تفاصيل الحدث">
                    <thead><tr>
                        <th>الحقل</th>
                        @if($compare)
                            <th>{{ $corrected ? 'قبل التصحيح' : 'قبل التعديل' }}</th>
                            <th>{{ $corrected ? 'بعد التصحيح' : 'بعد التعديل' }}</th>
                        @else
                            <th>القيمة</th>
                        @endif
                    </tr></thead>
                    <tbody>
                    @foreach($changes as $label => [$before, $after])
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            @if($compare)<td style="white-space:pre-wrap;overflow-wrap:anywhere"><bdi>{{ filled($before) ? $before : '—' }}</bdi></td>@endif
                            <td class="text-diesel" style="white-space:pre-wrap;overflow-wrap:anywhere"><bdi>{{ filled($after) ? $after : '—' }}</bdi></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </td>
    </tr>
@endif
@empty
<tr><td colspan="6" class="empty">لا توجد أحداث.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</section></div>
