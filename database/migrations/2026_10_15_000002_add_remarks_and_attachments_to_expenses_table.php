<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRemarksAndAttachmentsToExpensesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('expenses')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'remarks')) {
                $table->text('remarks')->nullable();
            }
            if (!Schema::hasColumn('expenses', 'attachment_path')) {
                $table->string('attachment_path')->nullable();
            }
            if (!Schema::hasColumn('expenses', 'attachment_name')) {
                $table->string('attachment_name', 255)->nullable();
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('expenses')) {
            return;
        }

        $columns = array_values(array_filter(
            ['remarks', 'attachment_path', 'attachment_name'],
            fn ($column) => Schema::hasColumn('expenses', $column)
        ));

        if ($columns) {
            Schema::table('expenses', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
}
