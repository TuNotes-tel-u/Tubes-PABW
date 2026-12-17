<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kolom tambahan untuk halaman Detail Study List (lokasi, tanggal mulai, link, status)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('location', 120)->nullable()->after('lecturer_name');
            $table->date('start_date')->nullable()->after('location');
            $table->string('link', 255)->nullable()->after('start_date');
            $table->string('status', 20)->default('active')->after('link');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['location', 'start_date', 'link', 'status']);
        });
    }
};
