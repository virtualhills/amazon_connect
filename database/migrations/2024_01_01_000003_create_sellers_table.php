<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->string('selling_partner_id');
            $table->json('marketplace_ids')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'app_id', 'selling_partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
