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
        Schema::create('import_sessions', function (Blueprint $table) {
            $table->id();
            $table->integer('type');
            $table->string('file_path');
            $table->string('file_name');
            $table->string('encoding')->default('UTF-8');
            $table->string('status')->default('uploaded');
            $table->integer('total_rows')->default(0);
            $table->integer('processed_rows')->default(0);
            $table->json('commands_data')->nullable();
            $table->json('validation_errors')->nullable();
            $table->json('import_errors')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_sessions');
    }
};
