<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('impact_galleries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impact_report_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::table('impact_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('impact_reports', 'beneficiary_count')) {
                $table->integer('beneficiary_count')->default(0)->after('description');
            }
            if (!Schema::hasColumn('impact_reports', 'impact_score')) {
                $table->integer('impact_score')->default(0)->after('beneficiary_count');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impact_galleries');
        Schema::table('impact_reports', function (Blueprint $table) {
            $table->dropColumn(['beneficiary_count', 'impact_score']);
        });
    }
};
