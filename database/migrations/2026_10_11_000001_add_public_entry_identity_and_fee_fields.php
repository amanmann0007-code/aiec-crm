<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPublicEntryIdentityAndFeeFields extends Migration
{
    public function up()
    {
        foreach (['customer_entries', 'customers'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'passport')) {
                    $table->string('passport', 100)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'total_fees')) {
                    $table->decimal('total_fees', 12, 2)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'discount_code')) {
                    $table->string('discount_code', 100)->nullable();
                }
            });
        }
    }

    public function down()
    {
        foreach (['customer_entries', 'customers'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $columns = array_values(array_filter(
                    ['passport', 'total_fees', 'discount_code'],
                    fn ($column) => Schema::hasColumn($tableName, $column)
                ));

                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
}
