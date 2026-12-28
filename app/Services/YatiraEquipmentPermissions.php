<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class YatiraEquipmentPermissions
{
    public static function forPosition(string $department, string $code): array
    {
        if (! in_array(strtolower($department), ['equipment and maintenance', 'project operations', 'engineering', 'finance and accounting'], true)) {
            return [];
        }
        $permissions = ['yatira.equipment.view'];
        if ((strtolower($department) === 'equipment and maintenance' && $code === 'equipment-supervisor')
            || (in_array(strtolower($department), ['equipment and maintenance', 'project operations'], true) && in_array($code, ['maintenance-manager', 'project-manager', 'site-supervisor'], true))) {
            $permissions[] = 'yatira.equipment.manage';
        }

        return $permissions;
    }

    public function sync(): void
    {
        foreach (['view' => 'View equipment and utilization', 'manage' => 'Manage equipment and utilization'] as $action => $name) {
            DB::table('permissions')->updateOrInsert(['slug' => 'yatira.equipment.'.$action], ['name' => $name, 'module' => 'yatira.equipment', 'description' => $name, 'updated_at' => now(), 'created_at' => now()]);
        }
        $division = DB::table('divisions')->whereRaw('LOWER(name) = ?', ['yatira'])->value('id');
        if (! $division) {
            return;
        }
        $positions = DB::table('positions')->join('departments', 'positions.department_id', '=', 'departments.id')->where('positions.division_id', $division)->select('positions.id', 'positions.code', 'departments.name')->get();
        foreach ($positions as $position) {
            foreach (self::forPosition($position->name, $position->code) as $slug) {
                DB::table('permission_position')->insertOrIgnore(['position_id' => $position->id, 'permission_id' => DB::table('permissions')->where('slug', $slug)->value('id')]);
            }
        }
    }
}
