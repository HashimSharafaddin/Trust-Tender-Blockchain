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
        Schema::table('clients', function (Blueprint $table) {
            $table->text('encrypted_private_key')->nullable()->after('public_key');
        });

        Schema::table('bids', function (Blueprint $table) {
            $table->string('decrypted_file_path')->nullable()->after('encrypted_file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('encrypted_private_key');
        });

        Schema::table('bids', function (Blueprint $table) {
            $table->dropColumn('decrypted_file_path');
        });
    }
};
