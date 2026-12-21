@extends('layouts.app')
@section('title', 'Equipment & Vehicle Dashboard | Yatira')
@section('content')
<main class="min-h-screen bg-slate-50 px-4 py-5 sm:px-7 lg:px-10">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-villa-900 to-villa-700 p-5 text-white">
        <div><p class="mb-1 text-xs font-bold uppercase tracking-widest text-amber-200">Yatira Construction / Equipment and Vehicle</p><h1 class="m-0 text-2xl font-black">Utilization overview</h1><p class="mb-0 mt-1 text-sm text-blue-100">Operating hours, fuel records and availability.</p></div>
        <a href="{{ route('yatira.equipment.index') }}" class="rounded-xl bg-amber-400 px-4 py-3 text-sm font-bold text-slate-900 no-underline">Equipment / Vehicle List &rarr;</a>
    </header>
    <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-4">@include('yatira.equipment.period')</section>
    <section class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([['Registered units',$units->count()],['Active units',$units->where('status','Active')->count()],['Under maintenance',$units->where('status','Under Maintenance')->count()],['Fuel recorded',number_format($fuel,2).' L']] as [$label,$value])
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="mb-2 text-xs font-bold uppercase text-slate-500">{{ $label }}</p><strong class="text-2xl text-villa-900">{{ $value }}</strong></article>
        @endforeach
    </section>
    <section class="grid gap-5 lg:grid-cols-2">
        @foreach($charts as $kind=>$chart)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between"><h2 class="m-0 text-lg font-black">{{ $kind }}</h2><span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-bold text-blue-800">{{ number_format($chart['rate'],1) }}% utilized</span></div>
            @if($chart['capacity'] > 0 || $chart['used'] > 0)
            <div class="relative mx-auto mb-5 h-52 w-52 rounded-full" role="img" aria-label="{{ $kind }}: {{ $chart['used'] }} utilized hours, {{ $chart['unused'] }} unutilized hours" style="background:conic-gradient(#285794 0% {{ min(100,$chart['rate']) }}%,#fda4af {{ min(100,$chart['rate']) }}% 100%)"><div class="absolute inset-7 grid place-content-center rounded-full bg-white text-center"><strong class="text-2xl text-villa-900">{{ number_format($chart['used'],1) }}</strong><span class="text-xs text-slate-500">hours utilized</span></div></div>
            @else<p class="my-10 text-center text-slate-500">No capacity or utilization recorded yet.</p>@endif
            <div class="grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center text-xs"><div><span class="block text-slate-500">Utilized</span><strong>{{ number_format($chart['used'],2) }} h</strong></div><div><span class="block text-slate-500">Unutilized</span><strong>{{ number_format($chart['unused'],2) }} h</strong></div><div><span class="block text-slate-500">Capacity</span><strong>{{ number_format($chart['capacity'],2) }} h</strong></div></div>
        </article>
        @endforeach
    </section>
    <p class="mt-4 text-xs text-slate-500">Utilization = logged operating hours ÷ configured capacity. Weekly capacity is prorated by calendar days. Retired units are excluded from capacity; historical hours remain included. Refuel liters are recorded purchases, not a measured tank-consumption value.</p>
</main>
@endsection
