<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('locations')->where('code', 'DK')->where('name', 'Dayeuh Kolot')->update(['name' => 'Dayeuhkolot']);
    }

    public function down(): void
    {
        DB::table('locations')->where('code', 'DK')->where('name', 'Dayeuhkolot')->update(['name' => 'Dayeuh Kolot']);
    }
};
