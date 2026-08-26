<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            // Per-org hard ceiling on overage credits beyond the plan allowance.
            // Null falls back to the plan's overage_ceiling.
            $table->unsignedBigInteger('overage_limit')->nullable()->after('plan');
            // Fired usage-alert thresholds for the current period (e.g. [80, 100]).
            $table->json('usage_alerts')->nullable()->after('overage_limit');
            // Overage credits already reported to Stripe meters this period.
            $table->unsignedBigInteger('usage_reported_credits')->default(0)->after('usage_alerts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['overage_limit', 'usage_alerts', 'usage_reported_credits']);
        });
    }
};
