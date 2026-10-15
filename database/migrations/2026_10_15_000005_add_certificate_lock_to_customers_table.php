<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCertificateLockToCustomersTable extends Migration
{
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'certificate_issued_at')) {
                $table->timestamp('certificate_issued_at')->nullable();
            }
        });
    }

    public function down()
    {
        if (Schema::hasColumn('customers', 'certificate_issued_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('certificate_issued_at');
            });
        }
    }
}
