<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('on_chain_id')->nullable();
            $table->string('transaction_hash')->nullable();
            $table->string('project_info_hash', 66)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('sub_category')->nullable();
            $table->timestamp('deadline')->nullable();
            $table->text('conditions')->nullable();
            $table->text('condition_fields')->nullable();
            $table->double('min_amount')->nullable();
            $table->double('max_amount')->nullable();
            $table->string('major')->nullable();
            $table->string('open_tx_hash')->nullable();
            $table->string('winner_tx_hash')->nullable();
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
