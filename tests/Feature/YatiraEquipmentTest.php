<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\YatiraEquipment;
use App\Models\YatiraEquipmentLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class YatiraEquipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(18, 0));
    }

    private function user(string $company = 'Yatira', bool $admin = true): User
    {
        $key = (string) Str::uuid();

        return User::create(['name' => 'Equipment Tester', 'lastname' => 'Test', 'username' => $key, 'email' => $key.'@example.test', 'password' => 'testing-password', 'department_id' => DB::table('departments')->value('id'), 'division_id' => DB::table('divisions')->where('name', $company)->value('id'), 'role' => $admin ? 'admin' : 'staff', 'is_admin' => $admin, 'status' => true, 'must_change_password' => false]);
    }

    public function test_exports_include_all_filtered_records_and_valid_pdf_and_excel(): void
    {
        $admin = $this->user();
        $unit = $this->unit($admin);
        for ($i = 2; $i <= 12; $i++) {
            YatiraEquipment::create([...$this->payload(), 'unit_code' => 'CE-'.$i, 'division_id' => $admin->division_id, 'created_by' => $admin->id]);
        }
        $other = $this->user('JMV');
        $foreign = $this->unit($other);
        $foreign->update(['name' => 'Foreign Secret']);
        $this->actingAs($admin);
        $response = $this->get(route('yatira.equipment.export', ['format' => 'xlsx', 'page' => 2]));
        $response->assertOk()->assertDownload('yatira-equipment.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        // Excel requires a standard ZIP version header; Phar's ZIP was readable
        // by PHP but could not be opened by Microsoft Excel.
        $this->assertSame("PK\x03\x04\x14\x00", file_get_contents($path, false, null, 0, 6));
        $zip = new \PharData($path);
        $xml = $zip['xl/worksheets/sheet1.xml']->getContent();
        $this->assertStringContainsString('CE-12', $xml);
        $this->assertStringContainsString('CE-01', $xml);
        $this->assertStringNotContainsString('Foreign Secret', $xml);
        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/worksheets/sheet1.xml'] as $part) {
            $document = new \DOMDocument;
            $this->assertTrue($document->loadXML($zip[$part]->getContent()));
        }
        unset($zip);
        unlink($path);
        $pdf = $this->get(route('yatira.equipment.export', ['format' => 'pdf', 'search' => 'CE-01']));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->post(route('yatira.equipment.logs.store', $unit), $this->logPayload(['project' => '=FORMULA']))->assertSessionHasNoErrors();
        $response = $this->get(route('yatira.equipment.logs.export', ['equipment' => $unit, 'format' => 'xlsx', 'month' => '2026-12', 'week' => 3]));
        $response->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \PharData($path);
        $xml = $zip['xl/worksheets/sheet1.xml']->getContent();
        $this->assertStringContainsString('=FORMULA', $xml);
        $this->assertStringContainsString('<v>4.5</v>', $xml);
        $this->assertStringNotContainsString('<f>', $xml);
        unset($zip);
        unlink($path);
        $this->get(route('yatira.equipment.logs.export', ['equipment' => $foreign, 'format' => 'pdf']))->assertNotFound();
        $this->actingAs($this->user('Yatira', false))->get(route('yatira.equipment.export', ['format' => 'xlsx']))->assertForbidden();
    }

    private function unit(User $user): YatiraEquipment
    {
        return YatiraEquipment::create([...$this->payload(), 'division_id' => $user->division_id, 'created_by' => $user->id]);
    }

    public function test_equipment_supervisor_can_manage_units_and_utilization_without_admin_access(): void
    {
        $staff = $this->user('Yatira', false);
        $department = DB::table('departments')->where('division_id', $staff->division_id)->where('name', 'Equipment and Maintenance')->value('id');
        $position = DB::table('positions')->where('division_id', $staff->division_id)->where('department_id', $department)->where('code', 'equipment-supervisor')->sole();
        $staff->update(['department_id' => $department, 'position_id' => $position->id]);
        $staff = $staff->fresh();
        $this->assertFalse($staff->isSystemAdministrator());
        $this->assertTrue($staff->hasPermission('yatira.equipment.view'));
        $this->assertTrue($staff->hasPermission('yatira.equipment.manage'));
        $this->actingAs($staff)->get(route('yatira.equipment.index'))->assertOk()->assertSee('Add Equipment / Vehicle');
        $this->post(route('yatira.equipment.store'), $this->payload())->assertSessionHasNoErrors()->assertRedirect();
        $unit = YatiraEquipment::where('created_by', $staff->id)->sole();
        $this->put(route('yatira.equipment.update', $unit), [...$this->payload(), 'brand' => 'Supervisor update'])->assertSessionHasNoErrors();
        $this->assertSame('Supervisor update', $unit->fresh()->brand);
        $this->post(route('yatira.equipment.logs.store', $unit), $this->logPayload())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('yatira_equipment_logs', ['equipment_id' => $unit->id, 'created_by' => $staff->id]);
        $migration = require database_path('migrations/2026_12_28_000001_add_yatira_equipment_supervisor.php');
        $migration->up();
        $this->assertSame(1, DB::table('positions')->where('division_id', $staff->division_id)->where('department_id', $department)->where('code', 'equipment-supervisor')->count());
    }

    private function payload(): array
    {
        return ['kind' => 'Equipment', 'equipment_type' => 'Excavator', 'name' => 'Crawler Excavator', 'unit_code' => 'CE-01', 'acquisition_cost' => 3400000, 'hourly_rate' => 2300, 'budget_fuel_per_hour' => 14, 'monthly_capacity_hours' => 208, 'status' => 'Active'];
    }

    private function logPayload(array $overrides = []): array
    {
        return [...['submission_token' => (string) Str::uuid(), 'log_type' => 'utilization_refuel', 'log_date' => '2026-12-15', 'project' => 'Cebu road project', 'started_at' => '2026-12-15T08:00', 'ended_at' => '2026-12-15T12:30', 'meter_start' => 100, 'meter_end' => 104.5, 'refuel_liters' => 20, 'operator_name' => 'Operator One', 'confirmed_by' => 'Foreman One', 'document' => UploadedFile::fake()->create('signed.pdf', 30, 'application/pdf')], ...$overrides];
    }

    public function test_register_update_and_render_workspace_without_fixed_asset_records(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->post(route('yatira.equipment.store'), $this->payload())->assertSessionHasNoErrors()->assertRedirect();
        $unit = YatiraEquipment::firstOrFail();
        $this->assertDatabaseCount('yatira_fixed_assets', 0);
        $this->actingAs($admin)->put(route('yatira.equipment.update', $unit), [...$this->payload(), 'brand' => 'Test brand'])->assertSessionHasNoErrors();
        $this->assertSame('Test brand', $unit->fresh()->brand);
        foreach (['yatira.equipment.dashboard', 'yatira.equipment.index', 'yatira.applications'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('yatira.equipment.show', $unit))->assertOk()->assertSee('Crawler Excavator');
        $this->post(route('yatira.equipment.store'), $this->payload())->assertSessionHasErrors('unit_code');
    }

    public function test_log_computes_hours_meter_and_fuel_and_repeated_submission_is_idempotent(): void
    {
        $admin = $this->user();
        $unit = $this->unit($admin);
        $payload = $this->logPayload(['hours' => 999, 'meter_difference' => 999]);
        $this->actingAs($admin)->post(route('yatira.equipment.logs.store', $unit), $payload)->assertSessionHasNoErrors();
        $log = YatiraEquipmentLog::firstOrFail();
        $this->assertSame('4.50', $log->hours);
        $this->assertSame('4.50', $log->meter_difference);
        $this->assertSame('20.00', $log->refuel_liters);
        Storage::disk('local')->assertExists($log->document_path);
        $this->post(route('yatira.equipment.logs.store', $unit), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('yatira_equipment_logs', 1);
        $this->get(route('yatira.equipment.logs.document', [$unit, $log]))->assertOk();
        $this->get(route('yatira.equipment.dashboard', ['month' => '2026-12']))->assertViewHas('charts', fn ($charts) => $charts['Equipment']['used'] === 4.5 && $charts['Equipment']['capacity'] === 208.0);
    }

    public function test_overlap_reversed_meter_missing_proof_and_inactive_unit_are_rejected(): void
    {
        $admin = $this->user();
        $unit = $this->unit($admin);
        $url = route('yatira.equipment.logs.store', $unit);
        $this->actingAs($admin)->post($url, $this->logPayload())->assertSessionHasNoErrors();
        $this->post($url, $this->logPayload())->assertSessionHasErrors('started_at');
        $this->post($url, $this->logPayload(['meter_end' => 99]))->assertSessionHasErrors('meter_end');
        $this->post($url, $this->logPayload(['document' => null]))->assertSessionHasErrors('document');
        $unit->update(['status' => 'Under Maintenance']);
        $this->post($url, $this->logPayload(['log_type' => 'refuel', 'started_at' => null, 'ended_at' => null]))->assertSessionHasErrors('log_type');
        $this->assertDatabaseCount('yatira_equipment_logs', 1);
    }

    public function test_refuel_only_has_no_operating_hours_and_overnight_utilization_is_supported(): void
    {
        $admin = $this->user();
        $unit = $this->unit($admin);
        $url = route('yatira.equipment.logs.store', $unit);
        $this->actingAs($admin)->post($url, $this->logPayload(['log_type' => 'refuel', 'started_at' => null, 'ended_at' => null]))->assertSessionHasNoErrors();
        $this->assertSame('0.00', YatiraEquipmentLog::firstOrFail()->hours);
        $this->post($url, $this->logPayload(['log_type' => 'utilization', 'started_at' => '2026-12-15T22:00', 'ended_at' => '2026-12-16T02:00', 'refuel_liters' => null]))->assertSessionHasNoErrors();
        $log = YatiraEquipmentLog::latest('id')->firstOrFail();
        $this->assertSame('4.00', $log->hours);
        $this->assertSame('0.00', $log->refuel_liters);
    }

    public function test_unassigned_staff_and_other_company_are_denied_and_assigned_viewer_is_read_only(): void
    {
        $admin = $this->user();
        $unit = $this->unit($admin);
        $staff = $this->user('Yatira', false);
        $this->actingAs($staff)->get(route('yatira.equipment.index'))->assertForbidden();
        $position = DB::table('positions')->where('division_id', $staff->division_id)->where('code', 'accountant')->value('id');
        $staff->update(['position_id' => $position]);
        $this->actingAs($staff->fresh())->get(route('yatira.equipment.show', $unit))->assertOk()->assertDontSee('id="equipment-log-form"', false);
        $this->post(route('yatira.equipment.logs.store', $unit), $this->logPayload())->assertForbidden();
        $other = $this->user('JMV', false);
        $this->actingAs($other)->get(route('yatira.equipment.show', $unit))->assertForbidden();
    }
}
