<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        // One row per fee paid (or per free admin post). Fee, product count and period are
        // copied here so later setting changes never alter what a seller already bought.
        Schema::create('wholesale_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id')->index();
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('products_allowed');
            $table->unsignedInteger('period_days');
            // unpaid | pending_approval | active | rejected | expired
            $table->string('status', 20)->default('unpaid')->index();
            $table->string('payment_method', 30)->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });

        // Deliberately separate from `products`, so nothing here can be put in a cart.
        Schema::create('wholesale_listings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('payment_id')->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('thumbnail_img')->nullable();
            $table->text('photos')->nullable();
            $table->unsignedInteger('min_order_qty');
            $table->string('unit', 30);
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
        });

        // The fee has no default: sellers cannot buy until the super admin sets it.
        foreach (['wholesale_listing_days' => 30, 'wholesale_listing_products' => 1] as $type => $value) {
            if (!DB::table('business_settings')->where('type', $type)->exists()) {
                DB::table('business_settings')->insert(['type' => $type, 'value' => $value]);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('wholesale_listings');
        Schema::dropIfExists('wholesale_payments');
        DB::table('business_settings')
            ->whereIn('type', ['wholesale_listing_fee', 'wholesale_listing_days', 'wholesale_listing_products'])
            ->delete();
    }
};
