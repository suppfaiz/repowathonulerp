<?php

use App\Modules\Inventaris\Services\AssetSetup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        AssetSetup::install();
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_assets');
        DB::table('permissions')->where('module', 'inventaris')->whereIn('slug', ['assets.view', 'assets.manage'])->delete();
    }
};
