<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Portals created from the CRM were linked from the client side only; fill in tenants.crm_client_id
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('crm_clients')->whereNotNull('tenant_id')->get(['id', 'tenant_id']) as $c) {
            DB::table('tenants')->where('id', $c->tenant_id)->whereNull('crm_client_id')->update(['crm_client_id' => $c->id]);
        }
    }

    public function down(): void {}
};
