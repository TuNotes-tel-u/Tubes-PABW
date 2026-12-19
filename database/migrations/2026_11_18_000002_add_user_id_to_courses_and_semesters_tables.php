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
        if (! Schema::hasColumn('courses', 'user_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->nullable()->after('id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('semesters', 'user_id')) {
            Schema::table('semesters', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->nullable()->after('id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        // Kode mata kuliah sebelumnya unik global; sekarang cukup unik per user
        // supaya dua user boleh punya kode yang sama.
        $this->dropGlobalCodeUnique();

        if (! $this->hasUniqueIndexOn(['user_id', 'code'])) {
            Schema::table('courses', function (Blueprint $table) {
                $table->unique(['user_id', 'code']);
            });
        }

        // Data lama (sebelum ada pemilik) diberikan ke user pertama agar tidak hilang.
        $firstUserId = DB::table('users')->orderBy('id')->value('id');

        if ($firstUserId) {
            DB::table('courses')->whereNull('user_id')->update(['user_id' => $firstUserId]);
            DB::table('semesters')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('courses', 'user_id')) {
            $this->dropUniqueIndexOn(['user_id', 'code']);

            Schema::table('courses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('semesters', 'user_id')) {
            Schema::table('semesters', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }

    // Index unik global pada kolom code bisa saja tidak ada jika tabel courses
    // dibuat manual, jadi dicari dulu berdasarkan kolomnya.
    private function dropGlobalCodeUnique(): void
    {
        foreach (Schema::getIndexes('courses') as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === ['code']) {
                Schema::table('courses', function (Blueprint $table) use ($index) {
                    $table->dropUnique($index['name']);
                });
            }
        }
    }

    private function hasUniqueIndexOn(array $columns): bool
    {
        foreach (Schema::getIndexes('courses') as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === $columns) {
                return true;
            }
        }

        return false;
    }

    private function dropUniqueIndexOn(array $columns): void
    {
        foreach (Schema::getIndexes('courses') as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === $columns) {
                Schema::table('courses', function (Blueprint $table) use ($index) {
                    $table->dropUnique($index['name']);
                });
            }
        }
    }
};
