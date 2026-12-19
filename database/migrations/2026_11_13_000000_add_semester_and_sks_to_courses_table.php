<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambah kolom Study List (modul Naufal) ke tabel courses yang dibuat modul notes.
return new class extends Migration
{
    public function up(): void
    {
        // Kolom semester_id bisa sudah ada pada tabel courses database lama.
        if (! Schema::hasColumn('courses', 'semester_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->foreignId('semester_id')->nullable()->after('user_id')->constrained('semesters')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('courses', 'sks')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->unsignedTinyInteger('sks')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('semester_id');
            $table->dropColumn('sks');
        });
    }
};
