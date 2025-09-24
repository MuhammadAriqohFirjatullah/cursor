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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('original_filename');
            $table->string('stored_filename');
            $table->string('file_path');
            $table->string('mime_type');
            $table->bigInteger('file_size');
            $table->string('file_hash', 64); // SHA-256 hash
            $table->enum('sensitivity_level', ['public', 'internal', 'confidential', 'restricted'])->default('internal');
            $table->boolean('is_encrypted')->default(false);
            $table->string('encryption_key_id')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_processed')->default(false);
            $table->boolean('is_clean')->default(false); // ClamAV scan result
            $table->string('scan_result')->nullable();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            $table->index(['sensitivity_level', 'is_encrypted']);
            $table->index(['user_id', 'created_at']);
            $table->index('file_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
