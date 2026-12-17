<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Low-risk clients get simplified due diligence, so the column needs the third value.
    // Appended at the end so MySQL adds it without rewriting the rows (some hold legacy 0000-00-00 dates).
    public function up(): void
    {
        DB::statement("ALTER TABLE bullion_clients MODIFY cdd_type ENUM('standard','enhanced','simplified') NOT NULL DEFAULT 'standard', ALGORITHM=INSTANT");
    }

    public function down(): void
    {
        DB::table('bullion_clients')->where('cdd_type', 'simplified')->update(['cdd_type' => 'standard']);
        DB::statement("ALTER TABLE bullion_clients MODIFY cdd_type ENUM('standard','enhanced') NOT NULL DEFAULT 'standard'");
    }
};
