<form method="GET" class="flex flex-wrap items-end gap-3">
    <label class="text-xs font-bold text-slate-600">Month / Year<input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="mt-1 block rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></label>
    <label class="text-xs font-bold text-slate-600">Week<select name="week" class="mt-1 block rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Whole month</option>@foreach(range(1,5) as $week)<option value="{{ $week }}" @selected(request('week') == $week)>Week {{ $week }} (days {{ ($week-1)*7+1 }}–{{ min($week*7,31) }})</option>@endforeach</select></label>
    <button class="rounded-xl bg-villa-800 px-4 py-2 text-sm font-bold text-white">View</button>
    <span class="py-2 text-xs text-slate-500">{{ $start->format('M d') }} – {{ $end->format('M d, Y') }}</span>
</form>
