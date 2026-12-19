<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Admin: Manajemen Notifikasi (pengumuman massal ke pengguna)
// Nama tabel bukan "notifications" supaya tidak bentrok dengan notifikasi bawaan Laravel
return new class extends Migration
{
    public function up(): void
    {
        // Tipe kolom user harus sama dengan users.id (di database lama users.id = INT UNSIGNED)
        $usesBigInt = str_contains(strtolower((string) Schema::getColumnType('users', 'id')), 'big');
        Schema::create('system_notifications', function (Blueprint $table) use ($usesBigInt) {
            $table->id();
            $usesBigInt ? $table->unsignedBigInteger('created_by')->nullable() : $table->unsignedInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->string('title', 150);
            $table->text('message');
            $table->string('type', 30)->default('info'); // pemeliharaan | info | akademik
            $table->string('target', 30)->default('all'); // all | active | mahasiswa | admin
            $table->dateTime('scheduled_at');
            $table->timestamps();

            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_notifications');
    }
};
