<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFeeProofToCustomerFees extends Migration
{
    public function up()
    {
        Schema::table('customer_fees', function (Blueprint $table) {
            $table->foreignId('proof_document_id')->nullable()->constrained('documents')->nullOnDelete();
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->string('storage_disk')->default('public');
        });
    }

    public function down()
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('storage_disk');
        });
        Schema::table('customer_fees', function (Blueprint $table) {
            $table->dropForeign(['proof_document_id']);
            $table->dropColumn('proof_document_id');
        });
    }
}
