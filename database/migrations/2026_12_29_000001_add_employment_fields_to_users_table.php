<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEmploymentFieldsToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('salary', 12, 2)->nullable()->after('status');
            $table->string('working_hours', 120)->nullable()->after('salary');
            $table->enum('employment_type', ['full_time', 'part_time', 'internship'])
                ->nullable()
                ->after('working_hours');
            $table->date('date_of_joining')->nullable()->after('employment_type');
            $table->date('date_of_leaving')->nullable()->after('date_of_joining');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'salary',
                'working_hours',
                'employment_type',
                'date_of_joining',
                'date_of_leaving',
            ]);
        });
    }
}
