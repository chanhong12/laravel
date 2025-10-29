<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndexesForPerformance extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_uploads', function (Blueprint $table) {
            $table->index('status');
            $table->index('created_at');
            $table->index('file_hash');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('file_upload_id');
            $table->index('created_at');
            $table->index(['unique_key', 'file_upload_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_uploads', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['file_hash']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['file_upload_id']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['unique_key', 'file_upload_id']);
        });
    }
}
