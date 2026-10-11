<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdateCustomerStatuses extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE customers MODIFY COLUMN status ENUM(
            'walkin', 'assigned', 'interested', 'wv again',
            'registered', 'pursuing ielts/pte', 'arranging docs',
            'arranging fees', 'loan assessment', 'in process', 'not eligible',
            'dropped course', 'plan drop', 'will visit', 'drop', 'jfi'
        ) NOT NULL DEFAULT 'walkin'");

        DB::table('customers')->where('status', 'pursuing ielts/pte')->update(['status' => 'registered']);
        DB::table('customers')->where('status', 'loan assessment')->update(['status' => 'arranging fees']);
        DB::table('customers')->where('status', 'plan drop')->update(['status' => 'dropped course']);

        DB::table('remarks')->where('status_update', 'pursuing ielts/pte')->update(['status_update' => 'registered']);
        DB::table('remarks')->where('status_update', 'loan assessment')->update(['status_update' => 'arranging fees']);
        DB::table('remarks')->where('status_update', 'plan drop')->update(['status_update' => 'dropped course']);
    }

    public function down()
    {
        DB::table('customers')->where('status', 'registered')->update(['status' => 'pursuing ielts/pte']);
        DB::table('customers')->where('status', 'arranging fees')->update(['status' => 'loan assessment']);
        DB::table('customers')->where('status', 'dropped course')->update(['status' => 'plan drop']);

        DB::table('remarks')->where('status_update', 'registered')->update(['status_update' => 'pursuing ielts/pte']);
        DB::table('remarks')->where('status_update', 'arranging fees')->update(['status_update' => 'loan assessment']);
        DB::table('remarks')->where('status_update', 'dropped course')->update(['status_update' => 'plan drop']);

        DB::statement("ALTER TABLE customers MODIFY COLUMN status ENUM(
            'walkin', 'assigned', 'interested', 'wv again', 'pursuing ielts/pte',
            'arranging docs', 'loan assessment', 'in process', 'not eligible',
            'plan drop', 'will visit', 'drop', 'jfi'
        ) NOT NULL DEFAULT 'walkin'");
    }
}
