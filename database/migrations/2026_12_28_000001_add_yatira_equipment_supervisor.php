<?php

use App\Services\YatiraEquipmentPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $divisionId = DB::table('divisions')->whereRaw('LOWER(name) = ?', ['yatira'])->value('id');
            if (! $divisionId) {
                return;
            }
            $departmentId = DB::table('departments')->where('division_id', $divisionId)->whereRaw('LOWER(name) = ?', ['equipment and maintenance'])->value('id');
            if (! $departmentId) {
                $departmentId = DB::table('departments')->insertGetId(['division_id' => $divisionId, 'name' => 'Equipment and Maintenance', 'created_at' => now(), 'updated_at' => now()]);
            }
            $position = ['division_id' => $divisionId, 'department_id' => $departmentId, 'code' => 'equipment-supervisor'];
            if (! DB::table('positions')->where($position)->exists()) {
                DB::table('positions')->insert([...$position, 'name' => 'Equipment Supervisor', 'legacy_role' => 'staff', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            app(YatiraEquipmentPermissions::class)->sync();
        });
    }

    public function down(): void
    {
        // Preserve positions and user assignments when rolling back.
    }
};
