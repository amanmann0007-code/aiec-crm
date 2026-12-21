<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDocumentCategory extends Migration
{
    public function up()
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('category', 30)->default('general');
        });

        DB::table('documents')->where('document_name', 'like', 'Identity proof - %')->update(['category' => 'identity']);
        DB::table('documents')->where('document_name', 'like', 'Fee proof - %')->update(['category' => 'fee']);
        DB::table('documents')->whereIn('id', DB::table('customer_fees')->whereNotNull('proof_document_id')->select('proof_document_id'))
            ->update(['category' => 'fee']);
    }

    public function down()
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
}
