<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedSmallInteger('visits_total')->default(0);
            $table->unsignedSmallInteger('visits_left')->default(0);
            $table->timestamps();

            $table->index(['client_id', 'starts_at', 'ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
