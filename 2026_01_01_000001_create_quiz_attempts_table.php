<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per answered question.
     *
     * question_json keeps the full engine payload (question, options, hints,
     * SymPy proof) so an attempt can be re-rendered or audited later, even if
     * the question came from Gemini and never existed in a question bank.
     */
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            // Who answered. Guests get a session-scoped "TAMU-XXXXXXXX" id in
            // student_nim, which is rewritten to the real NIM once they save a profile.
            $table->string('student_name', 60)->nullable();
            $table->string('student_nim', 20)->nullable();
            $table->string('faculty', 10)->nullable();

            // What was asked.
            $table->string('course_code', 10);
            $table->string('topic', 120);
            $table->string('difficulty', 10);
            $table->json('question_json');

            // How it went.
            $table->unsignedTinyInteger('hints_used')->default(0);
            $table->unsignedTinyInteger('user_answer')->nullable();
            $table->boolean('is_correct')->default(false);

            $table->timestamps();

            // Dashboard, Mastery Quest and the adaptive engine all read
            // "latest attempts of this student in this course".
            $table->index(['student_nim', 'course_code', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
