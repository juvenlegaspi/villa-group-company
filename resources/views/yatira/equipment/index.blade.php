@extends('layouts.app')
@section('title', 'Equipment & Vehicles | Yatira')
@section('content')
<main class="min-h-screen bg-slate-50 px-4 py-5 sm:px-7 lg:px-10">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-villa-900 p-5 text-white"><div><p class="mb-1 text-xs uppercase tracking-widest text-amber-200">Yatira / Equipment and Vehicle</p><h1 class="m-0 text-2xl font-black">Equipment & vehicles</h1></div><a href="{{ route('yatira.equipment.dashboard') }}" class="text-sm font-bold text-white">Dashboard &rarr;</a></header>
    @include('yatira.equipment.messages')
    @include('yatira.equipment.exports', ['utilization'=>false])
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="m-0 text-base font-black text-slate-900">Equipment & vehicle register</h2><p class="mb-0 mt-1 text-xs text-slate-500">{{ number_format($units->total()) }} units matching your filters</p></div>
        @if($canManage)
        <button type="button" id="add-equipment-button" class="equipment-add-button inline-flex min-h-11 items-center justify-center gap-3 rounded-xl px-5 py-3 text-sm font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600" aria-haspopup="dialog" aria-controls="add-equipment-dialog"><span class="equipment-add-icon"><i class="bi bi-plus-lg" aria-hidden="true"></i></span> Add Equipment / Vehicle <i class="bi bi-arrow-up-right" aria-hidden="true"></i></button>
        @endif
    </div>
    @if($canManage)
    <dialog id="add-equipment-dialog" aria-labelledby="add-equipment-title" class="equipment-dialog rounded-2xl border-0 bg-white p-0 text-slate-800 shadow-xl">
        <header class="equipment-dialog-header flex items-start justify-between gap-4 p-5 text-white"><div class="flex items-start gap-3"><span class="equipment-dialog-icon"><i class="bi bi-truck" aria-hidden="true"></i></span><div><p class="mb-1 text-xs font-bold uppercase tracking-widest text-amber-200">Yatira fleet register</p><h2 id="add-equipment-title" class="m-0 text-xl font-black">Add equipment / vehicle</h2><p class="mb-0 mt-1 text-sm text-blue-100">Give your unit a home in the register.</p></div></div><button type="button" data-close-equipment aria-label="Close add equipment form" class="equipment-dialog-close rounded-lg border border-white/30 px-3 py-1 text-xl text-white">&times;</button></header>
        <form method="POST" action="{{ route('yatira.equipment.store') }}" id="add-equipment-form">
            @csrf
            <div class="equipment-dialog-body p-5"><div class="equipment-form-caption"><span>UNIT DETAILS</span><span>* Required fields</span></div>@include('yatira.equipment.messages') @include('yatira.equipment.fields')</div>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4"><button type="button" data-close-equipment class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-600">Cancel</button><button type="submit" class="rounded-xl bg-villa-800 px-5 py-2 text-sm font-bold text-white">Register unit</button></footer>
        </form>
    </dialog>
    @endif
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form class="flex flex-wrap gap-2 p-4"><input name="search" value="{{ request('search') }}" placeholder="Code, name or plate number" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><select name="kind" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">All classifications</option>@foreach(['Equipment','Vehicle'] as $kind)<option @selected(request('kind')===$kind)>{{ $kind }}</option>@endforeach</select><button class="rounded-xl bg-villa-800 px-4 py-2 text-sm text-white">Filter</button><a href="{{ route('yatira.equipment.index') }}" class="px-3 py-2 text-sm">Reset</a></form>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-100 text-xs uppercase text-slate-500"><tr>@foreach(['Unit code','Equipment / vehicle','Acquisition cost','Year acquired','Status','Registered',''] as $heading)<th class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead><tbody class="divide-y divide-slate-100">@forelse($units as $unit)<tr class="equipment-register-row"><td class="px-4 py-3"><a class="equipment-code-link" href="{{ route('yatira.equipment.show',$unit) }}">{{ $unit->unit_code }}</a></td><td class="px-4 py-3"><a class="equipment-name-link" href="{{ route('yatira.equipment.show',$unit) }}">{{ $unit->name }}</a><small class="block text-slate-500">{{ $unit->kind }} · {{ $unit->equipment_type }}</small></td><td class="px-4 py-3">₱{{ number_format($unit->acquisition_cost,2) }}</td><td class="px-4 py-3">{{ $unit->date_acquired?->format('Y') ?? '—' }}</td><td class="px-4 py-3">{{ $unit->status }}</td><td class="px-4 py-3">{{ $unit->created_at->format('M d, Y') }}</td><td class="px-4 py-3"><a class="equipment-view-link" href="{{ route('yatira.equipment.show',$unit) }}" aria-label="View details for {{ $unit->unit_code }}"><i class="bi bi-eye" aria-hidden="true"></i> View details <i class="bi bi-arrow-right" aria-hidden="true"></i></a></td></tr>@empty<tr><td colspan="7" class="p-8 text-center text-slate-500">No equipment or vehicles registered yet.</td></tr>@endforelse</tbody></table></div>
        <div class="p-4">{{ $units->links() }}</div>
    </section>
</main>
@endsection
@push('styles')
<style>
.equipment-register-row { transition:background .16s; }
.equipment-register-row:hover,.equipment-register-row:focus-within { background:#f3f7fc; }
.equipment-code-link { display:inline-flex; align-items:center; padding:5px 10px; border:1px solid #d7e3f3; border-radius:8px; background:#edf3fc; color:#285794; font-size:12px; font-weight:800; text-decoration:none; white-space:nowrap; }
.equipment-name-link { color:#233f62; font-weight:700; text-decoration:underline; text-decoration-color:#bdcde1; text-underline-offset:4px; }
.equipment-name-link:hover { color:#285794; text-decoration-color:currentColor; }
.equipment-view-link { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:36px; padding:7px 12px; border:1px solid #d1ddeb; border-radius:9px; background:white; color:#285794; font-size:11px; font-weight:700; text-decoration:none; white-space:nowrap; transition:background .16s,color .16s,box-shadow .16s; }
.equipment-view-link:hover { color:white; background:#285794; border-color:#285794; box-shadow:0 3px 10px #28579420; }
.equipment-code-link:focus-visible,.equipment-name-link:focus-visible,.equipment-view-link:focus-visible { outline:3px solid #8bb1df; outline-offset:3px; }
@media(prefers-reduced-motion:reduce) { .equipment-register-row,.equipment-view-link { transition:none; } }
.equipment-add-button { background:linear-gradient(120deg,#17345f,#2c5997); box-shadow:0 5px 14px #17345f26; transition:transform .18s,box-shadow .18s; }
.equipment-add-button:hover { transform:translateY(-2px); box-shadow:0 8px 20px #17345f38; }
.equipment-add-icon { display:grid; place-items:center; width:28px; height:28px; border-radius:8px; background:#ffffff21; }
.equipment-dialog { margin:auto; width:min(940px,calc(100% - 32px)); max-height:90dvh; border-radius:22px; box-shadow:0 30px 100px #02061755; }
.equipment-dialog-header { background:linear-gradient(115deg,#122944,#204575 75%,#365b7b); border-bottom:3px solid #d4af58; padding:24px; }
.equipment-dialog-icon { display:grid; place-items:center; flex-shrink:0; width:46px; height:46px; border:1px solid #ffffff30; background:#ffffff12; border-radius:13px; color:#f6d68b; font-size:23px; }
.equipment-dialog-close:hover { background:#ffffff20; }
.equipment-form-caption { display:flex; justify-content:space-between; gap:12px; margin-bottom:18px; color:#7b8797; font-size:10px; font-weight:700; letter-spacing:.08em; }
.equipment-field-heading { display:flex; align-items:center; gap:10px; padding:10px 0 9px; border-bottom:1px solid #e8edf3; }
.equipment-field-heading>span { display:grid; place-items:center; width:29px; height:29px; border-radius:9px; background:#eaf0f8; color:#285794; font-size:11px; font-weight:800; }
.equipment-field-heading strong { display:block; font-size:13px; color:#193554; }
.equipment-field-heading small { display:block; margin-top:2px; color:#8290a3; font-size:11px; font-weight:400; }
.equipment-fields label { color:#536276; font-size:11px; }
.equipment-fields input,.equipment-fields select { min-height:41px; background:#fbfcfe; border-color:#dce3ec; padding:9px 11px; color:#1c314c; font-weight:500; transition:border-color .18s,box-shadow .18s; }
.equipment-fields input:focus,.equipment-fields select:focus { outline:none; border-color:#527db5; box-shadow:0 0 0 3px #28579414; background:white; }
.equipment-dialog::backdrop { background:rgba(15,23,42,.6); backdrop-filter:blur(4px); }
.equipment-dialog-body { max-height:calc(90dvh - 225px); overflow-y:auto; padding:20px 24px; }
.equipment-dialog[open] { animation:equipment-enter .2s ease-out; }
@keyframes equipment-enter { from { opacity:0; transform:translateY(12px) scale(.99); } to { opacity:1; transform:none; } }
@media(prefers-reduced-motion:reduce) { .equipment-dialog[open] { animation:none; } .equipment-add-button { transition:none; } }
@media(max-width:640px) { .equipment-dialog { width:calc(100% - 16px); } .equipment-dialog-header,.equipment-dialog-body { padding:16px; } .equipment-dialog-icon { display:none; } .equipment-add-button { width:100%; } }
html.equipment-dialog-open { overflow:hidden; }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('add-equipment-dialog');
    const button = document.getElementById('add-equipment-button');
    if (!dialog || !button) return;
    const open = () => { dialog.showModal(); document.documentElement.classList.add('equipment-dialog-open'); };
    button.addEventListener('click', open);
    dialog.querySelectorAll('[data-close-equipment]').forEach(close => close.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => { document.documentElement.classList.remove('equipment-dialog-open'); button.focus(); });
    @if($errors->any()) open(); @endif
});
</script>
@endpush
