<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Isi detail mata kuliah: tab Notes (type note) dan tab Homework (type homework)
return new class extends Migration
{
    public function up(): void
    {
        // Tipe kolom user harus sama dengan users.id (di database lama users.id = INT UNSIGNED)
        $usesBigInt = str_contains(strtolower((string) Schema::getColumnType('users', 'id')), 'big');
        Schema::create('course_entries', function (Blueprint $table) use ($usesBigInt) {
            $table->id();
            $usesBigInt ? $table->unsignedBigInteger('user_id') : $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // note | homework
            $table->string('title', 150);
            $table->text('content')->nullable();
            // note: tanggal catatan, homework: tenggat (deadline)
            $table->date('entry_date');
            // khusus homework: sudah dikerjakan atau belum
            $table->boolean('is_done')->default(false);
            $table->timestamps();

            $table->index(['course_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_entries');
    }
};
