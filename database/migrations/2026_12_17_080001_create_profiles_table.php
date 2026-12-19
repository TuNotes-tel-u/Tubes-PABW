<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tipe kolom user harus sama dengan users.id (di database lama users.id = INT UNSIGNED)
        $usesBigInt = str_contains(strtolower((string) Schema::getColumnType('users', 'id')), 'big');
        Schema::create('profiles', function (Blueprint $table) use ($usesBigInt) {
            $table->id();
            $usesBigInt ? $table->unsignedBigInteger('user_id')->unique() : $table->unsignedInteger('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->text('bio')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('avatar')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
