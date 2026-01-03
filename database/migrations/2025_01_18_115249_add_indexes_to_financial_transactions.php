<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            // Add indexes for better query performance
            // Note: transactionable index already exists in table creation, skip it
            $table->index('transaction_date', 'ft_trans_date_idx');
            $table->index('type', 'ft_type_idx');
            $table->index('status', 'ft_status_idx');
            $table->index('category', 'ft_category_idx');
        });
    }

    public function down()
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropIndex('ft_trans_date_idx');
            $table->dropIndex('ft_type_idx');
            $table->dropIndex('ft_status_idx');
            $table->dropIndex('ft_category_idx');
        });
    }
}; 