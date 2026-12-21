@php($unit = $unit ?? null)
<div class="equipment-fields grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
<div class="equipment-field-heading sm:col-span-2 lg:col-span-3"><span>01</span><div><strong>Unit identification</strong><small>Classification, reference and manufacturer details</small></div></div>
    <label class="text-xs font-bold">Classification *<select name="kind" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm">@foreach(['Equipment','Vehicle'] as $kind)<option @selected(old('kind',$unit?->kind)===$kind)>{{ $kind }}</option>@endforeach</select></label>
    <label class="text-xs font-bold">Equipment type *<select name="equipment_type" required class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm">@foreach($types as $type)<option @selected(old('equipment_type',$unit?->equipment_type)===$type)>{{ $type }}</option>@endforeach</select></label>
    @foreach(['name'=>'Equipment / vehicle name','unit_code'=>'Unit code','brand'=>'Brand','serial_number'=>'Serial number','model'=>'Model','plate_number'=>'Plate number'] as $field=>$label)
    <label class="text-xs font-bold">{{ $label }} {{ in_array($field,['name','unit_code']) ? '*' : '' }}<input name="{{ $field }}" value="{{ old($field,$unit?->$field) }}" maxlength="{{ $field==='unit_code' ? 60 : 255 }}" @required(in_array($field,['name','unit_code'])) class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
    @endforeach
    <div class="equipment-field-heading sm:col-span-2 lg:col-span-3"><span>02</span><div><strong>Acquisition & operating plan</strong><small>Purchase information, rates and planned capacity</small></div></div>
    <label class="text-xs font-bold">Date acquired<input type="date" name="date_acquired" max="{{ today()->toDateString() }}" value="{{ old('date_acquired',$unit?->date_acquired?->toDateString()) }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
    @foreach(['acquisition_cost'=>['Acquisition cost (₱)',0],'hourly_rate'=>['Rate per hour (₱)',0],'budget_fuel_per_hour'=>['Budgeted fuel (L/hour)',0],'monthly_capacity_hours'=>['Monthly capacity (hours)',208]] as $field=>[$label,$default])
    <label class="text-xs font-bold">{{ $label }} *<input type="number" step="0.01" min="{{ $field==='monthly_capacity_hours' ? '0.01' : 0 }}" name="{{ $field }}" required value="{{ old($field,$unit?->$field ?? $default) }}" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label>
    @endforeach
    <label class="text-xs font-bold">Status *<select name="status" class="mt-1 block w-full rounded-xl border border-slate-300 p-2 text-sm">@foreach(['Active','Under Maintenance','Retired'] as $status)<option @selected(old('status',$unit?->status)===$status)>{{ $status }}</option>@endforeach</select></label>
</div>
<p class="mt-3 text-xs text-slate-500">Default monthly capacity: 208 hours (8 hours × 26 days). Change this to match the unit's planned schedule.</p>
