<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secret_habit_marks', function (Blueprint $table) {
            $table->id();
            $table->date('marked_on')->unique();
            $table->string('status', 8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_habit_marks');
    }
};
