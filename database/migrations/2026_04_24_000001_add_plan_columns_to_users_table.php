<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('plan_slug', 32)->nullable()->after('team_role_id');
            $table->string('plan_status', 32)->nullable()->after('plan_slug');
            $table->string('plan_interval', 16)->nullable()->after('plan_status');
            $table->timestamp('plan_started_at')->nullable()->after('plan_interval');
            $table->timestamp('plan_ends_at')->nullable()->after('plan_started_at');
            $table->string('stripe_customer_id', 64)->nullable()->after('plan_ends_at');
            $table->string('stripe_subscription_id', 64)->nullable()->after('stripe_customer_id');

            $table->index('plan_slug');
            $table->index('stripe_customer_id');
            $table->index('stripe_subscription_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['plan_slug']);
            $table->dropIndex(['stripe_customer_id']);
            $table->dropIndex(['stripe_subscription_id']);
            $table->dropColumn([
                'plan_slug',
                'plan_status',
                'plan_interval',
                'plan_started_at',
                'plan_ends_at',
                'stripe_customer_id',
                'stripe_subscription_id',
            ]);
        });
    }
};
