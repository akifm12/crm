<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tfs_notices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_id')->unique();   // list_notices.id in Sentinel
            $table->string('title', 500);
            $table->string('press_ref')->nullable();
            $table->string('link', 1000)->nullable();
            $table->string('list_name');
            $table->date('notice_date')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->string('list_status')->nullable();           // verified once the lists in Sentinel carry the change
            $table->json('entries');
            $table->string('entries_hash', 40);
            $table->timestamps();
        });

        Schema::create('tfs_scans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tfs_notice_id');
            $table->unsignedBigInteger('tenant_id');
            $table->string('result', 20);                        // no_match | possible | confirmed | not_screened | incomplete
            $table->unsignedInteger('clients_checked')->default(0);
            $table->unsignedInteger('archived_checked')->default(0);
            $table->unsignedInteger('records_checked')->default(0);
            $table->json('matches')->nullable();
            $table->string('entries_hash', 40);
            $table->timestamp('scanned_at');
            $table->timestamps();
            $table->unique(['tfs_notice_id', 'tenant_id']);
            $table->foreign('tfs_notice_id')->references('id')->on('tfs_notices')->onDelete('cascade');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });

        Schema::table('tfs_submissions', function (Blueprint $table) {
            $table->unsignedBigInteger('tfs_notice_id')->nullable()->after('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::table('tfs_submissions', fn (Blueprint $table) => $table->dropColumn('tfs_notice_id'));
        Schema::dropIfExists('tfs_scans');
        Schema::dropIfExists('tfs_notices');
    }
};
