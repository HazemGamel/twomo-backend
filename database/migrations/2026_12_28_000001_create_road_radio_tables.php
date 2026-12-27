<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('road_radio_alerts')) {
            Schema::create('road_radio_alerts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('corridor')->default('haditha'); // haditha | halat_ammar | durrah
                $table->string('direction')->default('to_jordan'); // to_jordan | to_saudi
                $table->string('alert_type'); // accident | detour | border_jam | road_closed | fuel_closed | dust | camels
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->string('audio_url')->nullable();
                $table->integer('audio_duration_sec')->nullable();
                $table->string('status')->default('active'); // active | expired | cleared | removed
                $table->integer('confirm_count')->default(0);
                $table->integer('clear_count')->default(0);
                $table->timestamp('expires_at');
                $table->timestamps();

                $table->index(['corridor', 'direction', 'status']);
                $table->index('expires_at');
            });
        }

        if (!Schema::hasTable('road_radio_votes')) {
            Schema::create('road_radio_votes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alert_id')->constrained('road_radio_alerts')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('vote'); // still_there | cleared
                $table->timestamps();

                $table->unique(['alert_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('road_radio_sessions')) {
            Schema::create('road_radio_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('corridor')->default('haditha');
                $table->string('direction')->default('to_jordan');
                $table->decimal('last_latitude', 10, 7)->nullable();
                $table->decimal('last_longitude', 10, 7)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('road_radio_votes');
        Schema::dropIfExists('road_radio_sessions');
        Schema::dropIfExists('road_radio_alerts');
    }
};
