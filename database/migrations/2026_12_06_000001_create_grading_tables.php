<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel periode penilaian, nilai akhir ekskul, dan kunci nilai per ekskul.
     */
    public function up(): void
    {
        Schema::create('grading_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('academic_year', 9);
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['academic_year', 'semester']);
        });

        Schema::create('grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grading_period_id')->constrained('grading_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['grading_period_id', 'student_id', 'extracurricular_id'], 'grades_period_student_ekskul_unique');
        });

        Schema::create('grade_locks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grading_period_id')->constrained('grading_periods')->cascadeOnDelete();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->cascadeOnDelete();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['grading_period_id', 'extracurricular_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_locks');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('grading_periods');
    }
};
