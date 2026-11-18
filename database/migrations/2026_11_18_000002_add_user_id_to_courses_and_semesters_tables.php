<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Study List (modul Naufal) bersifat privat: semester dan mata kuliah
// dimiliki satu user, sama seperti tabel readings.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        Schema::table('semesters', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        // Kode mata kuliah sebelumnya unik global; sekarang cukup unik per user
        // supaya dua user boleh punya kode yang sama.
        $this->dropGlobalCodeUnique();

        Schema::table('courses', function (Blueprint $table) {
            $table->unique(['user_id', 'code']);
        });

        // Data lama (sebelum ada pemilik) diberikan ke user pertama agar tidak hilang.
        $firstUserId = DB::table('users')->orderBy('id')->value('id');

        if ($firstUserId) {
            DB::table('courses')->whereNull('user_id')->update(['user_id' => $firstUserId]);
            DB::table('semesters')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'code']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('semesters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unique('code');
        });
    }

    // Index unik global pada kolom code bisa saja tidak ada jika tabel courses
    // dibuat manual, jadi dicari dulu berdasarkan kolomnya.
    private function dropGlobalCodeUnique(): void
    {
        foreach (Schema::getIndexes('courses') as $index) {
            if ($index['unique'] && !$index['primary'] && $index['columns'] === ['code']) {
                Schema::table('courses', function (Blueprint $table) use ($index) {
                    $table->dropUnique($index['name']);
                });
            }
        }
    }
};
