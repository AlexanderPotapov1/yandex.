<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('external_id')->nullable();
            $table->string('author')->nullable();
            $table->date('reviewed_at')->nullable();
            $table->text('text')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('hash');
            $table->timestamps();

            $table->index('organization_id');
            $table->index(['organization_id', 'reviewed_at']);
            $table->unique(['organization_id', 'hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
