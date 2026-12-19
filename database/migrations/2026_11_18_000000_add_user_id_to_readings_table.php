<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('readings', 'user_id')) {
            Schema::table('readings', function (Blueprint $table) {
                $table->unsignedInteger('user_id')
                    ->nullable()
                    ->after('id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        // Reading lama (sebelum ada pemilik) diberikan ke user pertama agar tidak hilang.
        $firstUserId = DB::table('users')->orderBy('id')->value('id');

        if ($firstUserId) {
            DB::table('readings')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }
    }

    public function down(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
