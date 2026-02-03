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
        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
            $table->foreignId('contractor_id')->constrained('contractors')->onDelete('cascade');
            $table->text('details')->nullable();
            $table->double('amount')->nullable();
            $table->text('conditions')->nullable();
            $table->string('technical_hash', 255)->nullable();
            $table->string('encrypted_file_path')->nullable();
            $table->string('file_extension')->nullable();
            $table->string('bid_code')->nullable();
            $table->string('bid_hash', 255)->nullable();
            $table->string('on_chain_hash')->nullable();
            $table->string('transaction_hash')->nullable();
            $table->unsignedBigInteger('chain_block_number')->nullable();
            $table->text('encrypted_key')->nullable();
            $table->string('encryption_iv')->nullable();
            $table->integer('technical_status')->default(0);
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bids');
    }
};
