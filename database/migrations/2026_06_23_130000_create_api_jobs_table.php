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
        Schema::create('api_jobs', function (Blueprint $table) {
            // Public, non-enumerable identifier exposed as the job id.
            $table->ulid('id')->primary();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_key_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('endpoint', 32);
            $table->string('status', 16)->default('queued');
            $table->unsignedInteger('credits')->default(0);
            $table->string('target', 2048)->nullable();
            $table->json('params')->nullable();
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->string('callback_url', 2048)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_jobs');
    }
};
