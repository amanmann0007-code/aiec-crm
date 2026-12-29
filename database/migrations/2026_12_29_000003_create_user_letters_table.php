<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserLettersTable extends Migration
{
    public function up()
    {
        Schema::create('user_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['offer_letter', 'experience_certificate']);
            $table->string('reference_number', 40)->unique();
            $table->timestamp('issued_at');
            $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('candidate_name');
            $table->string('designation', 120)->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'internship'])->nullable();
            $table->decimal('salary', 12, 2)->nullable();
            $table->string('working_hours', 120)->nullable();
            $table->date('date_of_joining');
            $table->date('date_of_leaving')->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->boolean('currently_working')->default(false);
            $table->string('file_path');
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_letters');
    }
}
