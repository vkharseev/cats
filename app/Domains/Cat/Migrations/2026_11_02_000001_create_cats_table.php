<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cats', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('sex')->comment('1 = male, 2 = female');
            $table->unsignedSmallInteger('age');
            $table->foreignId('mother_id')->nullable()->constrained('cats')->nullOnDelete();
            $table->timestamps();

            $table->index('sex');
            $table->index('age');
            $table->index('mother_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cats');
    }
};
