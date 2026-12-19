<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyelaraskan tabel semesters & courses dari database lama dengan
     * kolom yang dipakai aplikasi (model, controller, dan tampilan):
     * - semesters: name -> nama, tambah updated_at
     * - courses: instructor -> lecturer_name, tambah sks (jika belum ada)
     *
     * Semua langkah dicek dulu sehingga aman untuk database baru maupun lama.
     */
    public function up(): void
    {
        if (Schema::hasTable('semesters')) {
            if (! Schema::hasColumn('semesters', 'nama') && Schema::hasColumn('semesters', 'name')) {
                Schema::table('semesters', function (Blueprint $table) {
                    $table->renameColumn('name', 'nama');
                });
            }

            if (! Schema::hasColumn('semesters', 'updated_at')) {
                Schema::table('semesters', function (Blueprint $table) {
                    $table->timestamp('updated_at')->nullable();
                });
            }
        }

        if (Schema::hasTable('courses')) {
            if (! Schema::hasColumn('courses', 'lecturer_name') && Schema::hasColumn('courses', 'instructor')) {
                Schema::table('courses', function (Blueprint $table) {
                    $table->renameColumn('instructor', 'lecturer_name');
                });
            }

            if (! Schema::hasColumn('courses', 'sks')) {
                Schema::table('courses', function (Blueprint $table) {
                    $table->unsignedTinyInteger('sks')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        // Sengaja tidak mengembalikan nama kolom: data pengguna bergantung pada kolom baru.
    }
};
