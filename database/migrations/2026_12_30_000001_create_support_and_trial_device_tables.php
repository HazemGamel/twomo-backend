<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('support_messages')) {
            Schema::create('support_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('sender_role', 20)->default('user'); // user | admin
                $table->text('message');
                $table->boolean('is_read')->default(false);
                $table->timestamps();
                $table->index(['user_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('trial_device_claims')) {
            Schema::create('trial_device_claims', function (Blueprint $table) {
                $table->id();
                $table->string('device_id', 191)->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
                $table->string('phone', 40)->nullable();
                $table->timestamp('claimed_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('trial_device_claims');
    }
};
