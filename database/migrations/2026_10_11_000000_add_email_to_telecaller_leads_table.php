<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEmailToTelecallerLeadsTable extends Migration
{
    public function up()
    {
        Schema::table('telecaller_leads', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
        });
    }

    public function down()
    {
        Schema::table('telecaller_leads', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
}
