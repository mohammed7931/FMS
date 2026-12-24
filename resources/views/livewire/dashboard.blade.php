<div class="dashboard">
    @php
        $now = now(config('fms.business_timezone'))->locale('ar');
        $fuels = ['diesel'=>'السولار', 'petrol'=>'البنزين'];
        $low = array_filter($fuels, fn($label, $code) => ($totals[$code] ?? 0) <= $thresholds[$code], ARRAY_FILTER_USE_BOTH);
        $incoming = $periodRows->where('kind', 'receipt');
        $outgoing = $periodRows->where('kind', 'issue');
        $liters = fn($amount) => number_format($amount / 100, 2);
        $metrics = [
            ['رصيد السولار', $liters($totals['diesel'] ?? 0), 'fuel', 'لتر', 'الرصيد الحالي'],
            ['رصيد البنزين', $liters($totals['petrol'] ?? 0), 'fuel', 'لتر', 'الرصيد الحالي'],
            ['إجمالي الوارد', $liters($incoming->sum('quantity_cl')), 'in', 'لتر', $incoming->count().' عملية وارد'],
            ['إجمالي المصروف', $liters($outgoing->sum('quantity_cl')), 'out', 'لتر', $outgoing->count().' عملية صرف'],
            ['عدد العمليات', number_format($periodRows->count()), 'report', 'عملية', 'خلال الفترة المحددة'],
            ['تنبيهات المخزون', count($low), 'alert', 'تنبيه', $low ? implode('، ', $low) : 'ضمن الحدود'],
        ];
    @endphp
    <header class="dashboard-head">
        <h1 class="page-heading">لوحة التحكم</h1>
        <select wire:model.live="period" aria-label="الفترة">
            <option value="7">آخر 7 أيام</option><option value="30">آخر 30 يومًا</option>
        </select>
    </header>
    <section class="unified-card">
        <div class="unified-hero-top">
            <div>
                <h2 class="hero-greeting-title">{{ $now->hour < 12 ? 'صباح الخير' : 'مساء الخير' }}، {{ auth()->user()->name }}</h2>
                <div class="hero-greeting-date">{{ $now->translatedFormat('l، j F Y') }}</div>
            </div>
            <div class="ops-pill-row">
                <span dir="ltr" class="badge badge-brand">FMS v{{ config('fms.baseline') }}</span>
                <span class="badge badge-success"><span class="badge-dot"></span>جلسة نشطة</span>
            </div>
        </div>
        @if($low)
            <div class="unified-alert-bar">
                <div class="action-alert-left"><x-icon name="alert"/><strong>مخزون منخفض</strong> {{ implode('، ', $low) }}</div>
                <a class="btn-amber-cta" href="{{ route('inventory') }}">راجع الآن ←</a>
            </div>
        @endif
        <div class="unified-qa-bar">
            <span class="unified-qa-label">إجراءات سريعة</span>
            @can('fms.post')
                <a class="btn" href="{{ route('operations','receipt') }}"><x-icon name="in"/>تسجيل وقود وارد</a>
                <a class="btn-secondary" href="{{ route('operations','issue') }}"><x-icon name="out"/>تسجيل وقود مصروف</a>
            @endcan
            <a class="btn-secondary" href="{{ route('inventory') }}"><x-icon name="stock"/>عرض المخزون</a>
            <a class="btn-secondary" href="{{ route('reports') }}"><x-icon name="report"/>إنشاء تقرير</a>
        </div>
    </section>

    <section class="unified-card">
        <div class="unified-card-head"><h2 class="unified-card-title">ملخص الأرصدة والعمليات</h2><span class="unified-card-sub">الحركات خلال آخر {{ count($chart) === 30 ? '30 يومًا' : '7 أيام' }}</span></div>
        <div class="unified-kpi-strip">
            @foreach($metrics as [$label, $value, $icon, $unit, $description])
                <div class="unified-kpi-cell">
                    <div class="ukpi-head">{{ $label }}<x-icon :name="$icon"/></div>
                    <div class="ukpi-val"><bdi>{{ $value }}</bdi> <small>{{ $unit }}</small></div>
                    <div class="ukpi-foot">{{ $description }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="unified-card">
        <div class="unified-card-head"><h2 class="unified-card-title">الحالة التشغيلية للوقود</h2><span class="unified-card-sub">الأرصدة الحالية وحركة الفترة باللتر</span></div>
        <div class="unified-ops-split">
            @foreach($fuels as $code => $label)
                <article class="unified-ops-pane {{ $code === 'diesel' ? 'diesel' : 'gasoline' }}">
                    <div class="ops-card-head">
                        <h3 class="ops-card-title"><x-icon name="fuel"/>مخزون {{ $label }}</h3>
                        <span class="badge {{ empty($totals[$code]) ? 'badge-danger' : (isset($low[$code]) ? 'badge-warning' : 'badge-success') }}">{{ empty($totals[$code]) ? 'نافد' : (isset($low[$code]) ? 'منخفض' : 'متوفر') }}</span>
                    </div>
                    <div class="ops-inner-box">
                        <div class="ops-inner-top">
                            <div><strong>الرصيد المتاح</strong><div class="hint">الحد الأدنى {{ $liters($thresholds[$code]) }} لتر</div></div>
                            <div class="ops-metric-box"><bdi class="ops-metric-val">{{ $liters($totals[$code] ?? 0) }}</bdi> لتر</div>
                        </div>
                        <div class="flow-pair">
                            <span><x-icon name="in"/>وارد <bdi>{{ $liters($incoming->where('fuel_code',$code)->sum('quantity_cl')) }}</bdi></span>
                            <span><x-icon name="out"/>مصروف <bdi>{{ $liters($outgoing->where('fuel_code',$code)->sum('quantity_cl')) }}</bdi></span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="unified-card">
        <div class="unified-card-head"><h2 class="unified-card-title">تحليل حركة الوقود</h2><span class="unified-card-sub">الكميات باللتر</span></div>
        <div class="unified-charts-grid">
            <div class="unified-chart-cell">
                <div class="uchart-head"><h3 class="uchart-title">الصرف اليومي</h3><div class="chart-key"><span>● سولار</span><span>● بنزين</span></div></div>
                @if($outgoing->isEmpty())
                    <p class="empty">لا توجد عمليات صرف خلال الفترة.</p>
                @else
                    <div class="chart-wrap" dir="ltr">
                        @foreach($chart as $day)
                            <div class="chart-group">
                                <div class="chart-bars">
                                    @foreach($fuels as $code => $label)
                                        <div class="{{ $code }}" style="height:{{ $day[$code] / $max * 100 }}%" title="{{ $label }} · {{ $liters($day[$code]) }} لتر"></div>
                                    @endforeach
                                </div>
                                <small>{{ $day['date'] }}</small>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="unified-chart-cell">
                <h3 class="uchart-title">الوارد والمصروف خلال الفترة</h3>
                @php($peak = max(1, $incoming->sum('quantity_cl'), $outgoing->sum('quantity_cl')))
                @foreach(['الوارد'=>$incoming, 'المصروف'=>$outgoing] as $label=>$rows)
                    <div class="meter"><div>{{ $label }} <bdi>{{ $liters($rows->sum('quantity_cl')) }}</bdi></div>
                        <div class="bar-track"><div class="bar-fill" style="background:var(--chart-{{ $loop->first ? 'in' : 'out' }});width:{{ $rows->sum('quantity_cl') / $peak * 100 }}%"></div></div>
                    </div>
                @endforeach
            </div>
            <div class="unified-chart-cell">
                <h3 class="uchart-title">أرصدة الجهات المانحة</h3>
                <div class="donor-list">
                    @forelse(collect($accounts)->sortByDesc('balance_cl') as $a)
                        <div class="meter"><div>{{ $a->name }} · {{ $a->fuel }} <bdi>{{ $liters($a->balance_cl) }}</bdi></div>
                            <div class="bar-track"><div class="bar-fill" style="width:{{ $a->balance_cl / max(1,array_sum($totals)) * 100 }}%"></div></div>
                        </div>
                    @empty
                        <p class="empty">لا توجد أرصدة.</p>
                    @endforelse
                </div>
            </div>
            <div class="unified-chart-cell">
                <h3 class="uchart-title">توزيع الرصيد الحالي</h3>
                @if(array_sum($totals))
                    @php($percent = round(($totals['diesel'] ?? 0) * 100 / array_sum($totals), 1))
                    <div class="split-chart">
                        <div class="ring" style="--share:{{ $percent }}%"><bdi>{{ $liters(array_sum($totals)) }}</bdi></div>
                        <div class="chart-key"><span>● سولار {{ $percent }}%</span><span>● بنزين {{ 100 - $percent }}%</span></div>
                    </div>
                @else
                    <p class="empty">لا يوجد رصيد متاح.</p>
                @endif
            </div>
        </div>
    </section>
    <section class="unified-card">
        <div class="unified-card-head"><h2 class="unified-card-title">أحدث العمليات</h2><a class="text-diesel" href="{{ route('inventory') }}">دفتر الحركات ←</a></div>
        <x-operations-table :rows="$recent"/>
    </section>
</div>
