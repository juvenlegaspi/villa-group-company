<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\YatiraEquipment;
use App\Models\YatiraEquipmentLog;
use App\Services\YatiraEquipmentWorkbook;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class YatiraEquipmentController extends Controller
{
    public const TYPES = ['Excavator', 'Excavator with Breaker', 'Excavator with Vibro Hammer', 'Grader', 'Road Roller Compactor', 'Kettle', 'Paver', 'Dump Truck', 'Transit Mixer', 'Boom Truck', 'Other'];

    public function index(Request $request)
    {
        $this->authorizeAccess();
        [$start, $end, $periodFraction] = $this->period($request);
        $units = YatiraEquipment::where('division_id', $this->divisionId())->withSum(['logs as used_hours' => fn ($q) => $q->whereBetween('log_date', [$start->toDateString(), $end->toDateString()])], 'hours')->get();
        $charts = collect(['Equipment', 'Vehicle'])->mapWithKeys(function ($kind) use ($units, $periodFraction) {
            $group = $units->where('kind', $kind);
            $used = (float) $group->sum('used_hours');
            $capacity = (float) $group->where('status', '!=', 'Retired')->sum('monthly_capacity_hours') * $periodFraction;

            return [$kind => ['used' => round($used, 2), 'unused' => round(max(0, $capacity - $used), 2), 'capacity' => round($capacity, 2), 'rate' => $capacity > 0 ? round($used / $capacity * 100, 2) : 0]];
        })->all();
        $fuel = YatiraEquipmentLog::whereHas('equipment', fn ($q) => $q->where('division_id', $this->divisionId()))->whereBetween('log_date', [$start->toDateString(), $end->toDateString()])->sum('refuel_liters');

        return view('yatira.equipment.dashboard', compact('units', 'charts', 'fuel', 'start', 'end'));
    }

    public function listing(Request $request)
    {
        $this->authorizeAccess();
        $units = $this->equipmentQuery($request)->paginate(10)->withQueryString();

        return view('yatira.equipment.index', ['units' => $units, 'types' => self::TYPES, 'canManage' => $this->canManage()]);
    }

    private function equipmentQuery(Request $request)
    {
        return YatiraEquipment::where('division_id', $this->divisionId())
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($n) => $n->where('name', 'like', '%'.$request->string('search').'%')->orWhere('unit_code', 'like', '%'.$request->string('search').'%')->orWhere('plate_number', 'like', '%'.$request->string('search').'%')))
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->input('kind')))
            ->latest()->orderByDesc('id');
    }

    public function exportEquipment(Request $request, string $format)
    {
        $this->authorizeAccess();
        $units = $this->equipmentQuery($request)->get();
        $report = [
            'title' => 'Equipment & Vehicle Register',
            'subtitle' => 'Search: '.($request->input('search') ?: 'All').' | Kind: '.($request->input('kind') ?: 'All'),
            'period' => 'Current register as of '.today()->toDateString(),
            'summary' => [['Units', $units->count()], ['Total acquisition cost (PHP)', (float) $units->sum('acquisition_cost')]],
            'headers' => ['Unit code', 'Kind / type', 'Name', 'Brand / model / serial', 'Plate', 'Acquired', 'Cost (PHP)', 'Rate/hour (PHP)', 'Fuel budget (L/h)', 'Monthly capacity (h)', 'Status', 'Registered'],
            'rows' => $units->map(fn ($u) => [$u->unit_code, $u->kind."\n".$u->equipment_type, $u->name, implode("\n", array_filter([$u->brand, $u->model, $u->serial_number])), $u->plate_number, $u->date_acquired?->format('Y-m-d'), (float) $u->acquisition_cost, (float) $u->hourly_rate, (float) $u->budget_fuel_per_hour, (float) $u->monthly_capacity_hours, $u->status, $u->created_at->format('Y-m-d')])->all(),
        ];

        return $this->downloadReport($report, $format, 'yatira-equipment');
    }

    public function exportUtilization(Request $request, YatiraEquipment $equipment, string $format)
    {
        $this->authorizeEquipment($equipment);
        [$start, $end, $fraction] = $this->period($request);
        $logs = $equipment->logs()->with('creator:id,name,lastname')->whereBetween('log_date', [$start->toDateString(), $end->toDateString()])->orderByDesc('log_date')->latest('id')->get();
        $hours = (float) $logs->sum('hours');
        $capacity = (float) $equipment->monthly_capacity_hours * $fraction;
        $report = [
            'title' => 'Utilization & Refuel Report',
            'subtitle' => $equipment->unit_code.' | '.$equipment->name.' | Plate: '.($equipment->plate_number ?: 'N/A'),
            'period' => $start->toDateString().' to '.$end->toDateString(),
            'summary' => [['Records', $logs->count()], ['Operating hours', $hours], ['Period capacity (hours)', round($capacity, 2)], ['Utilization (%)', $capacity > 0 ? round($hours / $capacity * 100, 2) : 0], ['Refuel (L)', (float) $logs->sum('refuel_liters')], ['Basis', 'Selected by log date. Weekly capacity prorated by calendar days. Refuel is not actual tank consumption.']],
            'headers' => ['Date / type', 'Project / purpose', 'Start / end', 'Hours', 'Meter start', 'Meter end', 'Difference', 'Refuel (L)', 'Operator / PIC', 'Signed document', 'Recorded by'],
            'rows' => $logs->map(fn ($l) => [$l->log_date->format('Y-m-d')."\n".str_replace('_', ' + ', $l->log_type), $l->project."\n".$l->purpose, ($l->started_at?->format('Y-m-d H:i') ?? 'N/A')."\n".($l->ended_at?->format('Y-m-d H:i') ?? 'N/A'), (float) $l->hours, $l->meter_start === null ? null : (float) $l->meter_start, $l->meter_end === null ? null : (float) $l->meter_end, $l->meter_difference === null ? null : (float) $l->meter_difference, (float) $l->refuel_liters, $l->operator_name."\n".$l->confirmed_by, $l->document_name, trim($l->creator?->name.' '.$l->creator?->lastname)])->all(),
        ];

        return $this->downloadReport($report, $format, 'yatira-utilization-'.$equipment->id.'-'.$start->format('Ymd').'-'.$end->format('Ymd'));
    }

    private function downloadReport(array $report, string $format, string $filename)
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        if ($format === 'pdf') {
            return Pdf::loadView('yatira.equipment.report', compact('report'))->setPaper('a3', 'landscape')->download($filename.'.pdf');
        }

        return response()->download(app(YatiraEquipmentWorkbook::class)->create($report), $filename.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess(true);
        $data = $this->validateEquipment($request);
        $unit = YatiraEquipment::create([...$data, 'division_id' => $this->divisionId(), 'created_by' => auth()->id()]);

        return redirect()->route('yatira.equipment.show', $unit)->with('success', 'Equipment / vehicle registered.');
    }

    public function update(Request $request, YatiraEquipment $equipment)
    {
        $this->authorizeEquipment($equipment, true);
        $equipment->update($this->validateEquipment($request, $equipment));

        return back()->with('success', 'Equipment / vehicle updated.');
    }

    public function show(Request $request, YatiraEquipment $equipment)
    {
        $this->authorizeEquipment($equipment);
        [$start, $end, $fraction] = $this->period($request);
        $query = $equipment->logs()->whereBetween('log_date', [$start->toDateString(), $end->toDateString()]);
        $hours = (float) (clone $query)->sum('hours');
        $fuel = (float) (clone $query)->sum('refuel_liters');
        $capacity = (float) $equipment->monthly_capacity_hours * $fraction;
        $logs = $query->with('creator:id,name,lastname')->orderByDesc('log_date')->latest('id')->paginate(10)->withQueryString();

        return view('yatira.equipment.show', ['equipment' => $equipment, 'logs' => $logs, 'hours' => $hours, 'fuel' => $fuel, 'capacity' => $capacity, 'start' => $start, 'end' => $end, 'types' => self::TYPES, 'canManage' => $this->canManage()]);
    }

    public function storeLog(Request $request, YatiraEquipment $equipment)
    {
        $this->authorizeEquipment($equipment, true);
        $data = $request->validate([
            'submission_token' => 'required|uuid',
            'log_type' => ['required', Rule::in(['utilization', 'utilization_refuel', 'refuel'])],
            'log_date' => 'required|date|before_or_equal:today',
            'project' => 'required|string|max:255', 'purpose' => 'nullable|string|max:2000',
            'started_at' => 'nullable|required_unless:log_type,refuel|date',
            'ended_at' => 'nullable|required_unless:log_type,refuel|date|after:started_at',
            'meter_start' => 'nullable|required_with:meter_end|numeric|min:0|max:99999999999.99',
            'meter_end' => 'nullable|required_with:meter_start|numeric|gte:meter_start|max:99999999999.99',
            'refuel_liters' => 'nullable|required_unless:log_type,utilization|numeric|min:0.01|max:99999999.99',
            'operator_name' => 'required|string|max:255', 'confirmed_by' => 'required|string|max:255',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);
        // Repeated mobile submits must never create another utilization or refuel entry.
        if (YatiraEquipmentLog::where('submission_token', $data['submission_token'])->exists()) {
            return back()->with('success', 'This log has already been recorded.');
        }
        $path = null;
        try {
            DB::transaction(function () use ($request, $equipment, $data, &$path): void {
                $locked = YatiraEquipment::whereKey($equipment->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'Active') {
                    throw ValidationException::withMessages(['log_type' => 'Only active equipment / vehicles can receive new logs.']);
                }
                if (YatiraEquipmentLog::where('submission_token', $data['submission_token'])->exists()) {
                    return;
                }
                $hours = 0;
                if ($data['log_type'] !== 'refuel') {
                    $from = Carbon::parse($data['started_at']);
                    $to = Carbon::parse($data['ended_at']);
                    $hours = round($from->diffInMinutes($to) / 60, 2);
                    if ($from->toDateString() !== Carbon::parse($data['log_date'])->toDateString() || $to->isFuture() || $hours <= 0 || $hours > 24) {
                        throw ValidationException::withMessages(['ended_at' => 'Use the log date as the start date and an elapsed period of up to 24 hours, ending no later than now.']);
                    }
                    if ($locked->logs()->whereNotNull('started_at')->where('started_at', '<', $to)->where('ended_at', '>', $from)->exists()) {
                        throw ValidationException::withMessages(['started_at' => 'This unit already has a utilization log overlapping these times.']);
                    }
                }
                $path = $request->file('document')->store('yatira-equipment/documents', 'local');
                unset($data['document']);
                $locked->logs()->create([...$data,
                    'started_at' => $data['log_type'] === 'refuel' ? null : $data['started_at'],
                    'ended_at' => $data['log_type'] === 'refuel' ? null : $data['ended_at'],
                    'hours' => $hours,
                    'meter_start' => $data['log_type'] === 'refuel' ? null : ($data['meter_start'] ?? null),
                    'meter_end' => $data['log_type'] === 'refuel' ? null : ($data['meter_end'] ?? null),
                    'meter_difference' => $data['log_type'] !== 'refuel' && isset($data['meter_start'], $data['meter_end']) ? round($data['meter_end'] - $data['meter_start'], 2) : null,
                    'refuel_liters' => $data['log_type'] === 'utilization' ? 0 : $data['refuel_liters'],
                    'document_path' => $path, 'document_name' => $request->file('document')->getClientOriginalName(), 'created_by' => auth()->id(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return back()->with('success', 'Utilization / refuel log recorded.');
    }

    public function document(YatiraEquipment $equipment, YatiraEquipmentLog $log)
    {
        $this->authorizeEquipment($equipment);
        abort_unless((int) $log->equipment_id === (int) $equipment->id && Storage::disk('local')->exists($log->document_path), 404);

        return response()->file(Storage::disk('local')->path($log->document_path), ['X-Content-Type-Options' => 'nosniff']);
    }

    private function validateEquipment(Request $request, ?YatiraEquipment $equipment = null): array
    {
        $request->merge(['unit_code' => strtoupper(trim((string) $request->input('unit_code')))]);

        return $request->validate([
            'kind' => ['required', Rule::in(['Equipment', 'Vehicle'])],
            'equipment_type' => ['required', Rule::in(self::TYPES)], 'name' => 'required|string|max:255',
            'unit_code' => ['required', 'string', 'max:60', Rule::unique('yatira_equipment')->where('division_id', $this->divisionId())->ignore($equipment?->id)],
            'brand' => 'nullable|string|max:255', 'serial_number' => 'nullable|string|max:255', 'model' => 'nullable|string|max:255', 'plate_number' => 'nullable|string|max:255',
            'date_acquired' => 'nullable|date|before_or_equal:today', 'acquisition_cost' => 'required|numeric|min:0|max:999999999999.99',
            'hourly_rate' => 'required|numeric|min:0|max:9999999999.99', 'budget_fuel_per_hour' => 'required|numeric|min:0|max:99999999.99',
            'monthly_capacity_hours' => 'required|numeric|min:0.01|max:744', 'status' => ['required', Rule::in(['Active', 'Under Maintenance', 'Retired'])],
        ]);
    }

    private function period(Request $request): array
    {
        $data = $request->validate(['month' => 'nullable|date_format:Y-m', 'week' => 'nullable|integer|min:1|max:5']);
        $month = Carbon::createFromFormat('!Y-m', $data['month'] ?? now()->format('Y-m'));
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        if (! empty($data['week'])) {
            $start->addDays(((int) $data['week'] - 1) * 7);
            abort_if($start->month !== $month->month, 422, 'This month has no fifth week.');
            $end = $start->copy()->addDays(6)->min($end);
        }
        $fraction = ! empty($data['week']) ? ($start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1) / $month->daysInMonth : 1;

        return [$start, $end, $fraction];
    }

    private function divisionId(): int
    {
        return (int) Division::whereRaw('LOWER(name) = ?', ['yatira'])->value('id');
    }

    private function canManage(): bool
    {
        return ! auth()->user()->isExecutiveViewer() && (auth()->user()->isSystemAdministrator() || auth()->user()->hasPermission('yatira.equipment.manage'));
    }

    private function authorizeAccess(bool $write = false): void
    {
        abort_unless($write ? $this->canManage() : (auth()->user()->isSystemAdministrator() || auth()->user()->hasPermission('yatira.equipment.view')), 403);
    }

    private function authorizeEquipment(YatiraEquipment $equipment, bool $write = false): void
    {
        $this->authorizeAccess($write);
        abort_unless((int) $equipment->division_id === $this->divisionId(), 404);
    }
}
