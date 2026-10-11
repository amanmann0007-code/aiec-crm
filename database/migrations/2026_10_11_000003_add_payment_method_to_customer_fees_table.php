<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentMethodToCustomerFeesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('customer_fees') && !Schema::hasColumn('customer_fees', 'payment_method')) {
            Schema::table('customer_fees', function (Blueprint $table) {
                $table->string('payment_method', 20)->nullable()->after('purpose');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('customer_fees') && Schema::hasColumn('customer_fees', 'payment_method')) {
            Schema::table('customer_fees', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }
    }
}
