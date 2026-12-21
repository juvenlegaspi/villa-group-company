@extends('layouts.app')
@section('title', $equipment->unit_code.' | Equipment Utilization')
@section('content')
<main class="unit-workspace min-h-screen bg-slate-50 px-4 py-5 sm:px-7 lg:px-10">
    <nav class="unit-breadcrumb"><a href="{{ route('yatira.equipment.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Equipment & vehicles</a><span>/</span><span>{{ $equipment->unit_code }}</span></nav>
    <header class="unit-hero mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl p-5 text-white"><div class="unit-hero-main"><span class="unit-hero-icon"><i class="bi {{ $equipment->kind==='Vehicle' ? 'bi-truck' : 'bi-gear-wide-connected' }}" aria-hidden="true"></i></span><div><p class="mb-1 text-xs uppercase tracking-widest text-amber-200">Yatira / {{ $equipment->kind }} / {{ $equipment->unit_code }}</p><h1 class="m-0 text-2xl font-black">{{ $equipment->name }}</h1><p class="mb-0 mt-1 text-sm text-blue-100">{{ $equipment->equipment_type }} · Plate: {{ $equipment->plate_number ?: 'N/A' }}</p></div></div><div class="unit-header-actions"><span class="unit-status {{ $equipment->status==='Active' ? 'unit-status-active' : '' }}"><span aria-hidden="true">●</span> {{ $equipment->status }}</span>@if($canManage)<button type="button" id="open-equipment-edit" class="unit-edit-button" aria-haspopup="dialog" aria-controls="equipment-edit-dialog"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit {{ $equipment->kind }}</button>@endif</div></header>
    @include('yatira.equipment.messages')
    @include('yatira.equipment.exports', ['utilization'=>true])
    <section class="unit-specifications mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
        @foreach(['Brand'=>$equipment->brand,'Model'=>$equipment->model,'Serial no.'=>$equipment->serial_number,'Acquired'=>$equipment->date_acquired?->format('M d, Y'),'Cost'=>'₱'.number_format($equipment->acquisition_cost,2),'Rate / hour'=>'₱'.number_format($equipment->hourly_rate,2)] as $label=>$value)<div><small class="block text-slate-500">{{ $label }}</small><strong>{{ $value ?: '—' }}</strong></div>@endforeach
    </section>
    @if($canManage)
    <dialog id="equipment-edit-dialog" class="utilization-dialog" aria-labelledby="equipment-edit-title">
        <header class="utilization-dialog-header"><div><span>YATIRA / {{ $equipment->unit_code }}</span><h2 id="equipment-edit-title">Edit {{ strtolower($equipment->kind) }}</h2><p>{{ $equipment->name }}</p></div><button type="button" data-close-equipment-edit aria-label="Close equipment update form">&times;</button></header>
        <form method="POST" action="{{ route('yatira.equipment.update',$equipment) }}">
            @csrf @method('PUT')
            <div class="utilization-dialog-body">@if($errors->any() && !old('log_type')) @include('yatira.equipment.messages') @endif @include('yatira.equipment.fields',['unit'=>$equipment])</div>
            <footer class="utilization-dialog-footer"><button type="button" data-close-equipment-edit class="utilization-cancel">Cancel</button><button type="submit" class="utilization-add-button"><i class="bi bi-check2" aria-hidden="true"></i> Save changes</button></footer>
        </form>
    </dialog>
    @endif
    <section class="unit-period mb-4 rounded-2xl border border-slate-200 bg-white p-4"><div class="unit-section-label"><i class="bi bi-calendar3" aria-hidden="true"></i> Reporting period</div>@include('yatira.equipment.period')</section>
    <section class="unit-metrics mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([['Operating hours',number_format($hours,2).' h','bi-clock','blue'],['Utilization',($capacity>0 ? number_format($hours/$capacity*100,1).'%' : '—'),'bi-speedometer2','green'],['Refuel recorded',number_format($fuel,2).' L','bi-fuel-pump','amber'],['Recorded fuel / hour',($hours>0 ? number_format($fuel/$hours,2).' L/h' : '—'),'bi-activity','violet']] as [$label,$value,$icon,$tone])<article class="unit-metric unit-tone-{{ $tone }} rounded-2xl border border-slate-200 bg-white p-4"><span class="unit-metric-icon"><i class="bi {{ $icon }}" aria-hidden="true"></i></span><p class="mb-1 text-xs font-bold text-slate-500">{{ $label }}</p><strong class="text-xl text-villa-900">{{ $value }}</strong>@if($label==='Utilization')<div class="unit-meter" role="img" aria-label="Utilization {{ $value }}"><span style="width:{{ $capacity>0 ? min(100,max(0,$hours/$capacity*100)) : 0 }}%"></span></div>@endif</article>@endforeach
    </section>
    <p class="mb-4 text-xs text-slate-500">Period capacity: {{ number_format($capacity,2) }} hours · Budgeted fuel: {{ number_format($equipment->budget_fuel_per_hour,2) }} L/hour. Recorded fuel/hour uses refuel entries, not actual tank consumption.</p>
    @if($canManage && $equipment->status==='Active')
    <dialog id="utilization-dialog" class="utilization-dialog" aria-labelledby="utilization-dialog-title">
        <header class="utilization-dialog-header"><div><span>YATIRA / {{ $equipment->unit_code }}</span><h2 id="utilization-dialog-title">Add utilization log</h2><p>{{ $equipment->name }}</p></div><button type="button" data-close-utilization aria-label="Close utilization form">&times;</button></header>
        <form method="POST" enctype="multipart/form-data" action="{{ route('yatira.equipment.logs.store',$equipment) }}" id="equipment-log-form">
            <div class="utilization-dialog-body">
            @include('yatira.equipment.messages')
            <p class="utilization-form-note">Choose the log type, then enter the activity details. <span>* Required fields</span></p>
            @csrf<input type="hidden" name="submission_token" value="{{ old('submission_token',(string) Str::uuid()) }}">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <label class="text-xs font-bold">Log type *<select id="equipment-log-type" name="log_type" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm">@foreach(['utilization'=>'Utilization Only','utilization_refuel'=>'Utilization and Refuel','refuel'=>'Refuel Only'] as $value=>$label)<option value="{{ $value }}" @selected(old('log_type')===$value)>{{ $label }}</option>@endforeach</select></label>
                <label class="text-xs font-bold">Date used *<input type="date" name="log_date" value="{{ old('log_date',today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label class="text-xs font-bold">Project / site *<input name="project" maxlength="255" value="{{ old('project') }}" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label class="text-xs font-bold sm:col-span-2 lg:col-span-3">Purpose<textarea name="purpose" maxlength="2000" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm">{{ old('purpose') }}</textarea></label>
                <label data-utilization class="text-xs font-bold">Start date & time *<input type="datetime-local" name="started_at" value="{{ old('started_at') }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label data-utilization class="text-xs font-bold">End date & time *<input type="datetime-local" name="ended_at" value="{{ old('ended_at') }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <div data-utilization class="rounded-xl bg-blue-50 p-3 text-xs"><span class="block text-slate-500">Operating hours (automatic)</span><output id="equipment-hours" class="text-lg font-bold">—</output></div>
                <label data-utilization class="text-xs font-bold">Kilometer / SMR start<input type="number" min="0" step="0.01" name="meter_start" value="{{ old('meter_start') }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label data-utilization class="text-xs font-bold">Kilometer / SMR end<input type="number" min="0" step="0.01" name="meter_end" value="{{ old('meter_end') }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <div data-utilization class="rounded-xl bg-blue-50 p-3 text-xs"><span class="block text-slate-500">Meter difference (automatic)</span><output id="equipment-meter" class="text-lg font-bold">—</output></div>
                <label data-refuel class="text-xs font-bold">Refuel (liters) *<input type="number" min="0.01" step="0.01" name="refuel_liters" value="{{ old('refuel_liters') }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label class="text-xs font-bold">Operator / driver *<input name="operator_name" maxlength="255" value="{{ old('operator_name') }}" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label class="text-xs font-bold">PIC / guard / foreman *<input name="confirmed_by" maxlength="255" value="{{ old('confirmed_by') }}" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
                <label class="rounded-xl border border-dashed border-blue-300 bg-blue-50 p-3 text-xs font-bold sm:col-span-2 lg:col-span-3">Attach signed utilization / refuel form *<input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full text-sm"><span class="mt-1 block font-normal text-slate-500">PDF, JPG or PNG · maximum 10 MB. Confirm that the source form has complete signatures before saving.</span></label>
            </div>
            </div>
            <footer class="utilization-dialog-footer"><button type="button" data-close-utilization class="utilization-cancel">Cancel</button><button class="utilization-add-button" id="equipment-save-log"><i class="bi bi-check2" aria-hidden="true"></i> Save log</button></footer>
        </form>
    </dialog>
    @endif
    <section class="unit-history overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="unit-history-heading"><div><h2 class="m-0 text-lg font-black">Utilization & refuel history</h2><p>{{ number_format($logs->total()) }} {{ Str::plural('record',$logs->total()) }} · Operating activity and signed supporting records</p></div>@if($canManage && $equipment->status==='Active')<button type="button" id="open-utilization-dialog" class="utilization-add-button" aria-haspopup="dialog" aria-controls="utilization-dialog"><span class="utilization-plus"><i class="bi bi-plus-lg" aria-hidden="true"></i></span> Add Utilization Log</button>@endif</div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead class="bg-slate-100 uppercase text-slate-500"><tr>@foreach(['Date / type','Project / purpose','Start / end','Hours','Meter start / end','Difference','Refuel','Operator / PIC','Source / recorded by'] as $heading)<th class="px-3 py-3">{{ $heading }}</th>@endforeach</tr></thead><tbody class="divide-y divide-slate-100">@forelse($logs as $log)<tr><td class="px-3 py-3 whitespace-nowrap">{{ $log->log_date->format('M d, Y') }}<small class="block">{{ str_replace('_',' + ',$log->log_type) }}</small></td><td class="px-3 py-3">{{ $log->project }}<span class="block text-slate-500">{{ $log->purpose }}</span></td><td class="px-3 py-3 whitespace-nowrap">{{ $log->started_at?->format('M d g:i A') ?? '—' }}<br>{{ $log->ended_at?->format('M d g:i A') ?? '—' }}</td><td class="px-3 py-3 font-bold">{{ $log->hours }}</td><td class="px-3 py-3">{{ $log->meter_start ?? '—' }}<br>{{ $log->meter_end ?? '—' }}</td><td class="px-3 py-3">{{ $log->meter_difference ?? '—' }}</td><td class="px-3 py-3">{{ $log->refuel_liters }} L</td><td class="px-3 py-3">{{ $log->operator_name }}<br><span class="text-slate-500">{{ $log->confirmed_by }}</span></td><td class="px-3 py-3"><a target="_blank" rel="noopener" class="font-bold text-villa-800" href="{{ route('yatira.equipment.logs.document',[$equipment,$log]) }}">View signed form ↗</a><small class="block text-slate-500">{{ $log->creator?->name }} · {{ $log->created_at->format('M d, Y g:i A') }}</small></td></tr>@empty<tr><td colspan="9" class="p-8 text-center text-slate-500">No logs recorded for this period.</td></tr>@endforelse</tbody></table></div><div class="p-4">{{ $logs->links() }}</div>
    </section>
</main>
@endsection
@push('styles')
<style>
.unit-header-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; position:relative; z-index:1; }
.unit-edit-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:36px; padding:8px 13px; border:1px solid #ffffff50; border-radius:10px; background:white; color:#234a7b; font-size:12px; font-weight:700; box-shadow:0 3px 10px #071c3020; }
.unit-edit-button:hover { background:#edf3fc; }
.unit-edit-button:focus-visible { outline:3px solid #f5d38c; outline-offset:3px; }
.unit-workspace { color:#24364b; background:linear-gradient(145deg,#f5f7fb,#f9fafc); }
.utilization-add-button { display:inline-flex; align-items:center; justify-content:center; gap:9px; border:0; border-radius:11px; padding:10px 16px; background:linear-gradient(115deg,#17345f,#2d5994); color:white; font-size:12px; font-weight:700; box-shadow:0 4px 12px #17345f20; transition:transform .18s,box-shadow .18s; white-space:nowrap; }
.utilization-add-button:hover { transform:translateY(-1px); box-shadow:0 6px 16px #17345f30; }
.utilization-add-button:focus-visible { outline:3px solid #87afe2; outline-offset:3px; }
.utilization-plus { display:grid; place-items:center; width:24px; height:24px; background:#ffffff20; border-radius:7px; }
.utilization-dialog { margin:auto; width:min(940px,calc(100% - 32px)); max-height:92dvh; padding:0; border:0; border-radius:20px; color:#24364b; background:white; box-shadow:0 30px 100px #02061755; }
.utilization-dialog::backdrop { background:#0f172a99; backdrop-filter:blur(4px); }
.utilization-dialog-header { display:flex; align-items:flex-start; justify-content:space-between; gap:15px; padding:21px 24px; background:linear-gradient(115deg,#122b48,#234a7b); border-bottom:3px solid #d4af58; color:white; }
.utilization-dialog-header span { color:#f4d795; font-size:10px; font-weight:800; letter-spacing:.1em; }
.utilization-dialog-header h2 { margin:5px 0; font-size:21px; font-weight:800; }
.utilization-dialog-header p { margin:0; color:#d2deef; font-size:12px; }
.utilization-dialog-header button { border:1px solid #ffffff30; border-radius:9px; background:#ffffff0a; color:white; padding:1px 11px; font-size:25px; }
.utilization-dialog-body { max-height:calc(92dvh - 210px); overflow-y:auto; padding:20px 24px; }
.utilization-form-note { display:flex; justify-content:space-between; flex-wrap:wrap; gap:5px; margin-bottom:20px; color:#8190a2; font-size:11px; }
.utilization-dialog label { color:#536276; font-size:11px; }
.utilization-dialog input,.utilization-dialog select,.utilization-dialog textarea { min-height:40px; padding:9px 11px; background:#fbfcfe; border-color:#dce3ec; color:#24364b; }
.utilization-dialog input:focus,.utilization-dialog select:focus,.utilization-dialog textarea:focus { outline:none; border-color:#527db5; box-shadow:0 0 0 3px #28579414; }
.utilization-dialog-footer { display:flex; justify-content:flex-end; gap:9px; padding:14px 24px; background:#f8fafc; border-top:1px solid #e8edf3; }
.utilization-cancel { padding:9px 17px; border:1px solid #dce3ec; border-radius:11px; background:white; color:#536276; font-size:12px; font-weight:700; }
html.utilization-dialog-open { overflow:hidden; }
.utilization-dialog[open] { animation:utilization-enter .18s ease-out; }
@keyframes utilization-enter { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
@media(prefers-reduced-motion:reduce) { .utilization-dialog[open] { animation:none; } .utilization-add-button { transition:none; } }
@media(max-width:640px) { .unit-history-heading { flex-wrap:wrap; } .utilization-dialog { width:calc(100% - 16px); } .utilization-dialog-body,.utilization-dialog-header { padding:16px; } }
.unit-breadcrumb { display:flex; align-items:center; gap:12px; margin-bottom:16px; font-size:12px; color:#8a96a7; }
.unit-breadcrumb a { color:#4c6585; text-decoration:none; font-weight:600; }
.unit-breadcrumb a:hover { color:#17345f; }
.unit-hero { position:relative; overflow:hidden; background:linear-gradient(115deg,#122b48,#234a7b 75%,#365d83); border:1px solid #ffffff20; box-shadow:0 8px 24px #17345f14; padding:24px; }
.unit-hero:after { content:''; position:absolute; width:200px; height:200px; border:30px solid #ffffff06; border-radius:50%; right:40px; top:-120px; pointer-events:none; }
.unit-hero-main { display:flex; align-items:center; gap:16px; }
.unit-hero h1 { font-size:24px; line-height:1.3; letter-spacing:-.025em; }
.unit-hero-icon { display:grid; place-items:center; width:56px; height:56px; flex-shrink:0; border:1px solid #ffffff25; border-radius:16px; background:#ffffff0d; color:#f5d38c; font-size:27px; }
.unit-status { display:inline-flex; align-items:center; gap:8px; padding:7px 13px; border:1px solid #ffffff30; border-radius:30px; background:#ffffff12; font-size:11px; font-weight:700; }
.unit-status-active { color:#b8f3d5; border-color:#92e8bd40; background:#81d9ae12; }
.unit-specifications { box-shadow:0 3px 14px #17345f05; padding:18px 20px; }
.unit-specifications>div { padding:2px 10px; border-left:2px solid #edf1f6; }
.unit-specifications small { font-size:10px; text-transform:uppercase; letter-spacing:.07em; margin-bottom:6px; }
.unit-specifications strong { font-size:12px; overflow-wrap:anywhere; }
.unit-section-label { display:flex; gap:8px; align-items:center; margin-bottom:12px; color:#38516d; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; }
.unit-period input,.unit-period select { min-height:38px; padding:7px 11px; background:#fbfcfe; border-color:#e0e6ee; }
.unit-metric { position:relative; padding:18px; min-height:110px; box-shadow:0 3px 14px #17345f05; }
.unit-metric p { padding-right:30px; font-size:11px; }
.unit-metric strong { display:block; margin-top:10px; font-size:24px; letter-spacing:-.035em; font-variant-numeric:tabular-nums; }
.unit-metric-icon { position:absolute; right:16px; top:14px; display:grid; place-items:center; width:32px; height:32px; border-radius:10px; background:#edf3fc; color:#3265a2; font-size:16px; }
.unit-tone-green .unit-metric-icon { background:#eaf8f0; color:#22825a; }
.unit-tone-amber .unit-metric-icon { background:#fff6e4; color:#b77a15; }
.unit-tone-violet .unit-metric-icon { background:#f2edfc; color:#7a56a8; }
.unit-meter { height:4px; margin-top:12px; background:#edf2f5; border-radius:5px; overflow:hidden; }
.unit-meter span { display:block; height:100%; background:#3b9b79; border-radius:5px; }
.unit-history { box-shadow:0 4px 20px #17345f06; }
.unit-history-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:19px 20px; }
.unit-history-heading h2 { font-size:15px; color:#1c3654; }
.unit-history-heading p { margin:4px 0 0; font-size:11px; color:#8b96a6; }
.unit-history-heading>span { white-space:nowrap; background:#edf2f8; color:#48627e; font-size:10px; padding:5px 10px; border-radius:20px; font-weight:700; }
.unit-history thead { background:#f3f6fa; }
.unit-history th { padding-top:12px; padding-bottom:12px; font-size:9px; letter-spacing:.035em; white-space:nowrap; }
.unit-history td { line-height:1.7; vertical-align:top; }
.unit-history tbody tr:hover { background:#fafcff; }
.unit-workspace details { box-shadow:0 3px 14px #17345f04; }
.unit-workspace details summary { display:flex; align-items:center; gap:10px; padding:1px 0; font-size:12px; }
.unit-workspace details summary:before { content:'+'; display:grid; place-items:center; width:25px; height:25px; border-radius:8px; background:#edf3fc; color:#285794; font-size:17px; }
.unit-workspace details[open] summary:before { content:'−'; }
.unit-workspace details input,.unit-workspace details select,.unit-workspace details textarea { background:#fbfcfe; border-color:#dce3ec; }
.unit-workspace details input:focus,.unit-workspace details select:focus,.unit-workspace details textarea:focus { outline:none; border-color:#527db5; box-shadow:0 0 0 3px #28579414; }
.unit-workspace .equipment-field-heading { display:flex; align-items:center; gap:10px; border-bottom:1px solid #e8edf3; padding:10px 0; }
.unit-workspace .equipment-field-heading>span { color:#285794; background:#edf3fc; padding:5px 8px; border-radius:8px; font-size:11px; }
.unit-workspace .equipment-field-heading strong { display:block; font-size:12px; }
.unit-workspace .equipment-field-heading small { display:block; font-size:11px; color:#8290a3; }
@media(max-width:640px) { .unit-hero { padding:18px; } .unit-hero h1 { font-size:20px; } .unit-hero-icon { width:42px; height:42px; font-size:22px; border-radius:12px; } .unit-hero-main { gap:10px; } .unit-specifications { grid-template-columns:repeat(2,minmax(0,1fr)); } .unit-history-heading { padding:16px; } }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const editDialog = document.getElementById('equipment-edit-dialog');
    const editButton = document.getElementById('open-equipment-edit');
    if (editDialog && editButton) {
        const openEdit = () => { editDialog.showModal(); document.documentElement.classList.add('utilization-dialog-open'); };
        editButton.addEventListener('click',openEdit);
        editDialog.querySelectorAll('[data-close-equipment-edit]').forEach(button => button.addEventListener('click',() => editDialog.close()));
        editDialog.addEventListener('close',() => { document.documentElement.classList.remove('utilization-dialog-open'); editButton.focus(); });
        @if($errors->any() && !old('log_type')) openEdit(); @endif
    }
    const form = document.getElementById('equipment-log-form');
    if (!form) return;
    const dialog = document.getElementById('utilization-dialog');
    const openButton = document.getElementById('open-utilization-dialog');
    const openDialog = () => { dialog.showModal(); document.documentElement.classList.add('utilization-dialog-open'); };
    openButton?.addEventListener('click',openDialog);
    dialog.querySelectorAll('[data-close-utilization]').forEach(button => button.addEventListener('click',() => dialog.close()));
    dialog.addEventListener('close',() => { document.documentElement.classList.remove('utilization-dialog-open'); openButton?.focus(); });
    @if(old('log_type')) openDialog(); @endif
    const field = name => form.elements.namedItem(name);
    const refresh = () => {
        const utilization = field('log_type').value !== 'refuel';
        const refuel = field('log_type').value !== 'utilization';
        form.querySelectorAll('[data-utilization]').forEach(node => { node.hidden = !utilization; node.querySelectorAll('input').forEach(input => { input.disabled = !utilization; }); });
        form.querySelectorAll('[data-refuel]').forEach(node => { node.hidden = !refuel; node.querySelectorAll('input').forEach(input => { input.disabled = !refuel; input.required = refuel; }); });
        field('started_at').required = utilization;
        field('ended_at').required = utilization;
        const from = new Date(field('started_at').value), to = new Date(field('ended_at').value);
        const hours = (to-from)/3600000;
        document.getElementById('equipment-hours').textContent = utilization && hours > 0 ? hours.toFixed(2)+' h' : '—';
        const first = field('meter_start').value, last = field('meter_end').value;
        document.getElementById('equipment-meter').textContent = first !== '' && last !== '' ? (Number(last)-Number(first)).toFixed(2) : '—';
    };
    form.addEventListener('input',refresh);
    form.addEventListener('change',refresh);
    form.addEventListener('submit', () => { const button = document.getElementById('equipment-save-log'); button.disabled = true; button.textContent = 'Saving…'; });
    refresh();
});
</script>
@endpush
