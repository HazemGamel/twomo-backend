<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'subscription_status')) {
                $table->string('subscription_status')->default('none')->after('is_subscribed');
            }
            if (!Schema::hasColumn('users', 'subscription_plan')) {
                $table->string('subscription_plan')->nullable()->after('subscription_status');
            }
            if (!Schema::hasColumn('users', 'has_used_trial')) {
                $table->boolean('has_used_trial')->default(false)->after('subscription_plan');
            }
            if (!Schema::hasColumn('users', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('has_used_trial');
            }
            if (!Schema::hasColumn('users', 'subscription_ends_at')) {
                $table->timestamp('subscription_ends_at')->nullable()->after('trial_ends_at');
            }
            if (!Schema::hasColumn('users', 'card_token')) {
                $table->string('card_token')->nullable()->after('subscription_ends_at');
            }
            if (!Schema::hasColumn('users', 'card_brand')) {
                $table->string('card_brand')->nullable()->after('card_token');
            }
            if (!Schema::hasColumn('users', 'card_last4')) {
                $table->string('card_last4', 10)->nullable()->after('card_brand');
            }
            if (!Schema::hasColumn('users', 'card_holder_name')) {
                $table->string('card_holder_name')->nullable()->after('card_last4');
            }
            if (!Schema::hasColumn('users', 'card_expiry')) {
                $table->string('card_expiry', 16)->nullable()->after('card_holder_name');
            }
        });

        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('plan_id'); // free_trial, 10_days, 20_days, 30_days
                $table->decimal('amount', 10, 2)->default(0.00);
                $table->string('currency', 10)->default('SAR');
                $table->string('payment_method')->default('card'); // card, mada, visa, mastercard, apple_pay, google_pay
                $table->string('moyasar_payment_id')->nullable();
                $table->string('status')->default('paid'); // trial_card_linked, paid, failed
                $table->boolean('is_sandbox')->default(true);
                $table->string('card_brand')->nullable();
                $table->string('card_last4', 10)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('app_settings');
    }
};
