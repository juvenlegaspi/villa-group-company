<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        app(\App\Services\YatiraEquipmentPermissions::class)->sync();
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('slug', ['yatira.equipment.view', 'yatira.equipment.manage'])->pluck('id');
        DB::table('permission_position')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
