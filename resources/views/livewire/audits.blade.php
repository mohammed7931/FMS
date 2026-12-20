<div class="space-y-5"><header><h1 class="page-heading">سجل التدقيق</h1><p class="hint">سجل للقراءة فقط · يحتفظ بالتعديلات والأسباب والموظفين</p></header><section class="panel space-y-3"><div class="form-grid"><input wire:model.live.debounce.300ms="search" placeholder="بحث باسم الموظف" aria-label="بحث"><select wire:model.live="event" aria-label="نوع الحدث"><option value="">جميع الأحداث</option>@foreach($events as $e)<option value="{{ $e }}">{{ $e === 'operation.corrected' ? 'تصحيح عملية' : $e }}</option>@endforeach</select></div><div class="table-wrap"><table class="data-table"><thead><tr><th>الوقت</th><th>الموظف</th><th>الحدث</th><th>المرجع</th><th>السبب</th><th>التفاصيل</th></tr></thead><tbody>@forelse($rows as $r)<tr wire:key="audit-{{ $r->id }}"><td>{{ $r->created_at }}</td><td>{{ $r->actor_snapshot }}</td><td>{{ $r->event === 'operation.corrected' ? 'تصحيح عملية' : $r->event }}</td><td>{{ $r->entity_type }} #{{ $r->entity_id }}</td><td>{{ $r->reason??'—' }}</td><td>
    @if($detail === (int) $r->id && $r->event === 'operation.corrected')
        <button class="btn-secondary" wire:click="$set('detail',null)" aria-expanded="true">إغلاق</button>
    @else
        <button class="btn-secondary" wire:click="inspect({{ $r->id }})">عرض</button>
    @endif
</td></tr>
@if($detail === (int) $r->id && $r->event === 'operation.corrected')
    @php($changes = \App\Support\OperationChanges::fromAudit($r))
    <tr wire:key="changes-{{ $r->id }}">
        <td colspan="6">
            @if($changes === null)
                تعذّرت مقارنة بيانات التصحيح.
            @elseif(!$changes)
                لا يوجد تغيير في بيانات العملية.
            @else
                <table class="data-table" aria-label="التغييرات في العملية">
                    <thead><tr><th>الحقل</th><th>قبل التصحيح</th><th>بعد التصحيح</th></tr></thead>
                    <tbody>
                    @foreach($changes as $label => [$before, $after])
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            <td style="white-space:pre-wrap;overflow-wrap:anywhere"><bdi>{{ filled($before) ? $before : '—' }}</bdi></td>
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
<tr><td colspan="6" class="empty">لا توجد أحداث.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</section>@if($selected && $selected->event !== 'operation.corrected')<section class="panel space-y-3"><div class="flex justify-between"><h2 class="font-bold">تفاصيل الحدث #{{ $selected->id }}</h2><button class="btn-secondary" wire:click="$set('detail',null)">إغلاق</button></div><div class="grid md:grid-cols-2 gap-3">@foreach(['قبل'=>$selected->before_data,'بعد'=>$selected->after_data] as $title=>$json)<div><h3 class="text-diesel">{{ $title }}</h3><pre class="whitespace-pre-wrap break-all text-xs mt-2" dir="ltr">{{ $json?json_encode(json_decode($json,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):'—' }}</pre></div>@endforeach</div></section>@endif</div>
