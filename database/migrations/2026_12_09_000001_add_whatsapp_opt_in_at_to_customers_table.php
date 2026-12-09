<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWhatsappOptInAtToCustomersTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'whatsapp_opt_in_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->timestamp('whatsapp_opt_in_at')->nullable()->after('email');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'whatsapp_opt_in_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_in_at');
            });
        }
    }
}
