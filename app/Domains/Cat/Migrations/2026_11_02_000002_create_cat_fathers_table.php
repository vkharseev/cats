<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_fathers', static function (Blueprint $table): void {
            $table->foreignId('cat_id')->constrained('cats')->cascadeOnDelete();
            $table->foreignId('father_id')->constrained('cats')->cascadeOnDelete();

            $table->primary(['cat_id', 'father_id']);
            $table->index('father_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_fathers');
    }
};
