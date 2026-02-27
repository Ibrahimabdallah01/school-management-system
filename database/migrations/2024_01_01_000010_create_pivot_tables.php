<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // classes <-> subjects
        Schema::create('class_subject', function (Blueprint $table) {
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->integer('full_marks')->nullable();
            $table->integer('pass_marks')->nullable();
            $table->decimal('credit_hours', 4, 1)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['class_id', 'subject_id']);
        });

        // classes <-> teachers
        Schema::create('class_teacher', function (Blueprint $table) {
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->boolean('is_class_teacher')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['class_id', 'teacher_id']);
        });

        // subjects <-> teachers <-> classes (3-way)
        Schema::create('subject_teacher', function (Blueprint $table) {
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['subject_id', 'teacher_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_teacher');
        Schema::dropIfExists('class_teacher');
        Schema::dropIfExists('class_subject');
    }
};
