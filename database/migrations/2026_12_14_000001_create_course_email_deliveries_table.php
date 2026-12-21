<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourseEmailDeliveriesTable extends Migration
{
    public function up()
    {
        Schema::create('course_email_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('stage', 20);
            $table->string('status', 20);
            $table->date('scheduled_date');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'stage']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('course_email_deliveries');
    }
}
