<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Move Cashier billing ownership from User to Organization (roadmap item #6).
 *
 * Billing is org-owned: the customer columns live on `organizations`, and the
 * `subscriptions` table is keyed by `organization_id` so Cashier's derived
 * foreign keys (Billable::subscriptions(), Subscription::owner()) resolve to the
 * organization once `Cashier::useCustomerModel(Organization::class)` is set.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();
        });

        // Repoint subscriptions from the user to the owning organization.
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'stripe_status']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->renameColumn('user_id', 'organization_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['organization_id', 'stripe_status']);
        });

        // Drop the now-unused customer columns from users.
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['stripe_id']);
            $table->dropColumn(['stripe_id', 'pm_type', 'pm_last_four', 'trial_ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'stripe_status']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->renameColumn('organization_id', 'user_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['user_id', 'stripe_status']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropIndex(['stripe_id']);
            $table->dropColumn(['stripe_id', 'pm_type', 'pm_last_four', 'trial_ends_at']);
        });
    }
};
