<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cryptids', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location');
            $table->unsignedTinyInteger('danger_level');
            $table->integer('credibility_score');
            $table->timestamps();

            $table->unique(['name', 'location']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cryptids');
    }
};
