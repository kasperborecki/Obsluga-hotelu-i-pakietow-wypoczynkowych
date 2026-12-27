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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('CLIENT');
            $table->boolean('is_active')->default(true);
        });

        Schema::create('service_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('client_id')->unique();
            $table->string('name');
            $table->string('kind');
            $table->string('client_secret_hash');
            $table->json('scopes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id')->unique();
            $table->string('number')->unique();
            $table->string('type');
            $table->unsignedSmallInteger('capacity');
            $table->json('amenities');
            $table->decimal('price_per_night', 10, 2);
            $table->string('currency', 3)->default('PLN');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id')->unique();
            $table->string('name');
            $table->text('description');
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('PLN');
            $table->unsignedSmallInteger('duration_days');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('package_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->string('partner_code', 1);
            $table->string('service_name');
            $table->timestamps();
            $table->unique(['package_id', 'partner_code', 'service_name']);
        });

        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code_hash')->unique();
            $table->string('partner_reference')->nullable();
            $table->string('status')->default('DOSTEPNY');
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id')->unique();
            $table->foreignId('room_id')->constrained();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedSmallInteger('guests');
            $table->string('status')->default('AKTYWNA');
            $table->string('guest_first_name');
            $table->string('guest_last_name');
            $table->string('guest_email');
            $table->string('guest_phone');
            $table->decimal('total_price', 10, 2);
            $table->string('currency', 3)->default('PLN');
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamps();
            $table->index(['room_id', 'status', 'check_in', 'check_out']);
        });

        Schema::create('voucher_references', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('partner_reference')->nullable();
            $table->string('status')->default('ZAREZERWOWANY');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
            $table->unique('voucher_id');
            $table->unique('reservation_id');
        });

        Schema::create('reservation_partner_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('partner_code', 1);
            $table->string('service_name');
            $table->string('external_reference')->nullable();
            $table->string('status')->default('AKTYWNA');
            $table->timestamps();
            $table->unique(['reservation_id', 'partner_code', 'service_name'], 'reservation_partner_service_unique');
        });

        Schema::create('partner_operations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('partner_code', 1)->nullable();
            $table->string('operation');
            $table->string('idempotency_key')->unique();
            $table->string('status')->default('PENDING');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('last_error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('entity_public_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('partner_operations');
        Schema::dropIfExists('reservation_partner_services');
        Schema::dropIfExists('voucher_references');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('package_services');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('service_accounts');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
