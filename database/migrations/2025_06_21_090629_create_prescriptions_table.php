<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Existing installs already have this table (it was created outside migrations).
        if (Schema::hasTable('prescriptions')) {
            return;
        }

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->string('patient_name', 200)->nullable();
            $table->smallInteger('patient_age')->nullable();
            $table->string('contact_number', 50)->nullable();
            $table->string('duration', 50)->nullable();
            $table->string('delivery_method', 50)->nullable();
            $table->text('address')->nullable();
            $table->text('prescription')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('substitutes', 10)->nullable();
            $table->text('allergies')->nullable();
            $table->integer('user_id')->nullable()->index();
            $table->integer('seller_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('prescriptions');
    }
};
