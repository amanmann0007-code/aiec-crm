<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCertificatesTable extends Migration
{
    public function up()
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained()->restrictOnDelete();
            $table->string('certificate_number', 40)->nullable()->unique();
            $table->date('course_completed_date');
            $table->string('grade', 2);
            $table->string('issued_by_name', 120);
            $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('candidate_name', 120);
            $table->string('candidate_gender', 10);
            $table->string('father_name', 255);
            $table->string('course_name', 120);
            $table->date('course_start_date');
            $table->date('course_end_date');
            $table->char('signature', 64)->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('certificates');
    }
}
