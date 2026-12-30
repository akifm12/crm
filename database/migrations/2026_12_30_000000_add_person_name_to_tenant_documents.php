<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set on KYC pack files that belong to one owner. By name, because the CRM recreates owner rows on every save.
        Schema::table('tenant_documents', function (Blueprint $table) {
            $table->string('person_name')->nullable()->after('document_type');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_documents', function (Blueprint $table) {
            $table->dropColumn('person_name');
        });
    }
};
