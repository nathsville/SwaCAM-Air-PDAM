<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer')->index();
            $table->boolean('active')->default(true);
        });

        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('version')->unique();
            $table->string('group');
            $table->json('blocks');
            $table->unsignedInteger('fixed_fee')->default(0);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('simulation')->default(true);
            $table->timestamps();
        });

        Schema::create('connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('customer_number')->unique();
            $table->string('address');
            $table->string('area');
            $table->unsignedTinyInteger('digits')->default(6);
            $table->unsignedInteger('initial_stand');
            $table->timestamps();
        });

        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique();
            $table->timestamp('opens_at');
            $table->timestamp('closes_at');
            $table->timestamps();
        });

        Schema::create('meter_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('path');
            $table->string('extraction_status')->default('pending');
            $table->unsignedInteger('ai_stand')->nullable();
            $table->boolean('simulated')->default(false);
            $table->timestamps();
        });

        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained()->restrictOnDelete();
            $table->foreignId('period_id')->constrained()->restrictOnDelete();
            $table->foreignId('meter_photo_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('baseline_id')->nullable()->constrained('readings')->restrictOnDelete();
            $table->foreignId('replaces_id')->nullable()->constrained('readings')->restrictOnDelete();
            $table->uuid('request_key')->unique();
            $table->char('request_hash', 64);
            $table->unsignedInteger('previous_stand');
            $table->unsignedInteger('customer_stand');
            $table->unsignedInteger('approved_stand')->nullable();
            $table->unsignedInteger('consumption');
            $table->unsignedInteger('original_consumption');
            $table->unsignedBigInteger('estimate')->nullable();
            $table->unsignedBigInteger('original_estimate')->nullable();
            $table->json('tariff_snapshot')->nullable();
            $table->json('flags');
            $table->json('original_flags');
            $table->string('source');
            $table->string('status')->default('submitted')->index();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('operator_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->boolean('seeded')->default(false);
            $table->unsignedBigInteger('active_period')->nullable()
                ->virtualAs("CASE WHEN status IN ('submitted', 'approved') THEN period_id ELSE NULL END");
            $table->unique(['connection_id', 'active_period']);
            $table->index(['connection_id', 'period_id']);
            $table->timestamps();
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('reading_id')->constrained()->restrictOnDelete();
            $table->string('action');
            $table->json('before')->nullable();
            $table->json('after');
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('readings');
        Schema::dropIfExists('meter_photos');
        Schema::dropIfExists('periods');
        Schema::dropIfExists('connections');
        Schema::dropIfExists('tariffs');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'active']));
    }
};
