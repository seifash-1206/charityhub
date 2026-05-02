<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('campaign_id')->nullable()->constrained();
            $table->string('certificate_number')->unique();
            $table->enum('type', ['donation', 'volunteer'])->default('donation');
            $table->decimal('amount_or_hours', 10, 2)->nullable();
            $table->string('file_path')->nullable();
            $table->boolean('downloaded')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
