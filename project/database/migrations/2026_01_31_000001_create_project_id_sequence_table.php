<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Reserves project IDs for blockchain-first flow: prepare returns next_id, store creates project with that id after user signs.
     */
    public function up(): void
    {
        Schema::create('project_id_sequence', function (Blueprint $table) {
            $table->unsignedBigInteger('next_id')->primary();
        });

        $maxId = DB::table('projects')->max('id');
        DB::table('project_id_sequence')->insert(['next_id' => ($maxId ?? 0) + 1]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_id_sequence');
    }
};
