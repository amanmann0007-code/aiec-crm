<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddCompletedCustomerStatus extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE customers MODIFY COLUMN status ENUM(
            'walkin', 'assigned', 'interested', 'wv again', 'registered',
            'pursuing ielts/pte', 'arranging docs', 'arranging fees',
            'loan assessment', 'in process', 'not eligible', 'dropped course',
            'plan drop', 'will visit', 'drop', 'jfi', 'completed'
        ) NOT NULL DEFAULT 'walkin'");
    }

    public function down()
    {
        DB::table('customers')->where('status', 'completed')->update(['status' => 'registered']);
        DB::table('remarks')->where('status_update', 'completed')->update(['status_update' => 'registered']);

        DB::statement("ALTER TABLE customers MODIFY COLUMN status ENUM(
            'walkin', 'assigned', 'interested', 'wv again', 'registered',
            'pursuing ielts/pte', 'arranging docs', 'arranging fees',
            'loan assessment', 'in process', 'not eligible', 'dropped course',
            'plan drop', 'will visit', 'drop', 'jfi'
        ) NOT NULL DEFAULT 'walkin'");
    }
}
