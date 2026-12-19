<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan per user bahwa sebuah Panduan & Kebijakan sudah dibaca.
     * Dipakai untuk menghitung badge pesan yang belum dibaca per pengguna.
     */
    public function up(): void
    {
        if (Schema::hasTable('policy_reads')) {
            return;
        }

        $userIdType = strtolower((string) Schema::getColumnType('users', 'id'));
        $usesBigIntUser = str_contains($userIdType, 'big');

        $policyIdType = strtolower((string) Schema::getColumnType('policies', 'id'));
        $usesBigIntPolicy = str_contains($policyIdType, 'big');

        Schema::create('policy_reads', function (Blueprint $table) use ($usesBigIntUser, $usesBigIntPolicy) {
            $table->id();

            if ($usesBigIntPolicy) {
                $table->unsignedBigInteger('policy_id');
            } else {
                $table->unsignedInteger('policy_id');
            }

            if ($usesBigIntUser) {
                $table->unsignedBigInteger('user_id');
            } else {
                $table->unsignedInteger('user_id');
            }

            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['policy_id', 'user_id'], 'uniq_policy_reads_policy_user');
            $table->index('user_id', 'idx_policy_reads_user');

            $table->foreign('policy_id', 'fk_policy_reads_policy')
                ->references('id')
                ->on('policies')
                ->cascadeOnDelete();
            $table->foreign('user_id', 'fk_policy_reads_user')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_reads');
    }
};
