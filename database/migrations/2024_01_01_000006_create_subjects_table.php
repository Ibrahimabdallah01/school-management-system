<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 20);
            $table->enum('type', ['theory', 'practical', 'both'])->default('theory');
            $table->integer('full_marks')->default(100);
            $table->integer('pass_marks')->default(40);
            $table->decimal('credit_hours', 4, 1)->nullable();
            $table->boolean('is_optional')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'code']);
            $table->index('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
