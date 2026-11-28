<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fiecare cerere de date SEO, din cache sau nu. De aici calculăm
     * consumul fiecărui utilizator pe lună și cheltuiala zilnică totală.
     */
    public function up(): void
    {
        Schema::create('seo_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('feature', 64);
            $table->string('provider', 32);
            $table->string('query', 255);
            $table->string('market', 8)->nullable();
            $table->boolean('from_cache')->default(false);
            $table->decimal('cost_usd', 10, 5)->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'feature', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_requests');
    }
};
