<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menandai user yang sudah pernah melihat pop-up Panduan & Kebijakan
     * pertama kali. User lama dianggap sudah pernah melihat agar pop-up
     * hanya muncul untuk user baru.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'guide_intro_seen_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('guide_intro_seen_at')->nullable()->after('last_active_at');
            });

            DB::table('users')
                ->whereNull('guide_intro_seen_at')
                ->update(['guide_intro_seen_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'guide_intro_seen_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('guide_intro_seen_at');
            });
        }
    }
};
