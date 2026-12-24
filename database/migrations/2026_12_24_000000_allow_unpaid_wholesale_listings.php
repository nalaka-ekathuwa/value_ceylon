<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        // Sellers may save a product before paying. No payment means it is not public.
        // Raw SQL because column changes need doctrine/dbal on this Laravel version.
        DB::statement('ALTER TABLE wholesale_listings MODIFY payment_id BIGINT UNSIGNED NULL');
    }

    public function down()
    {
        // Unpaid drafts keep their rows; 0 matches no payment, so they stay hidden.
        DB::table('wholesale_listings')->whereNull('payment_id')->update(['payment_id' => 0]);
        DB::statement('ALTER TABLE wholesale_listings MODIFY payment_id BIGINT UNSIGNED NOT NULL');
    }
};
