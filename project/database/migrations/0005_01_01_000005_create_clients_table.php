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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->text('public_key')->nullable();
            $table->string('evm_address', 42)->nullable();
            $table->text('evm_encrypted_private_key')->nullable();
            $table->string('password');
            $table->string('phone_number')->nullable();
            $table->string('mobile_number')->nullable();
            $table->text('address')->nullable();
            $table->string('person_name')->nullable();
            $table->string('company_name')->nullable();
            $table->string('license_number')->nullable();
            $table->rememberToken();
            $table->boolean('verification_status')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
