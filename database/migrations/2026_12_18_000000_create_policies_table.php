<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dokumen Panduan & Kebijakan platform TuNotes yang dikelola Admin.
     */
    public function up(): void
    {
        if (Schema::hasTable('policies')) {
            return;
        }

        // Tipe kolom created_by harus sama dengan users.id agar foreign key
        // valid, baik di database lama (int unsigned) maupun instalasi baru (bigint).
        $userIdType = strtolower((string) Schema::getColumnType('users', 'id'));
        $usesBigInt = str_contains($userIdType, 'big');

        Schema::create('policies', function (Blueprint $table) use ($usesBigInt) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 60)->default('Panduan');
            $table->string('version', 20)->default('v1.0');
            $table->text('description')->nullable();
            $table->longText('content');
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->unsignedInteger('reads_count')->default(0);
            $table->boolean('show_on_first_use')->default(false);

            // Relasi ke admin pembuat dokumen. Jika user dihapus, dokumen tetap
            // tersimpan dengan created_by = NULL.
            if ($usesBigInt) {
                $table->unsignedBigInteger('created_by')->nullable();
            } else {
                $table->unsignedInteger('created_by')->nullable();
            }

            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category'], 'idx_policies_status_category');
            $table->index('updated_at', 'idx_policies_updated_at');
            $table->foreign('created_by', 'fk_policies_created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
