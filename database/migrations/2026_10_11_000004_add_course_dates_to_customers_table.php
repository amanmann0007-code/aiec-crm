<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCourseDatesToCustomersTable extends Migration
{
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'course_start_date')) {
                $table->date('course_start_date')->nullable()->after('intake_year');
            }
            if (!Schema::hasColumn('customers', 'course_end_date')) {
                $table->date('course_end_date')->nullable()->after('course_start_date');
            }
        });
    }

    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'course_end_date')) {
                $table->dropColumn('course_end_date');
            }
            if (Schema::hasColumn('customers', 'course_start_date')) {
                $table->dropColumn('course_start_date');
            }
        });
    }
}
