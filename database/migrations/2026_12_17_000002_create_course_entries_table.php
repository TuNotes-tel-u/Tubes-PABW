<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Isi detail mata kuliah: tab Notes (type note) dan tab Homework (type homework)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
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
