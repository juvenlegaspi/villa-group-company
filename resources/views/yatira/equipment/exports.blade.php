<div class="mb-4 flex flex-wrap justify-end gap-2">
@foreach(['pdf'=>'PDF','xlsx'=>'Excel'] as $format=>$label)
<a class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-villa-800 shadow-sm hover:bg-slate-100" href="{{ $utilization ? route('yatira.equipment.logs.export', ['equipment'=>$equipment,'format'=>$format,...request()->only('month','week')]) : route('yatira.equipment.export', ['format'=>$format,...request()->only('search','kind')]) }}"><i class="bi {{ $format==='pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-excel' }}" aria-hidden="true"></i> Download {{ $label }}</a>
@endforeach
</div>
