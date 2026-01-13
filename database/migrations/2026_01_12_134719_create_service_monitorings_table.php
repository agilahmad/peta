<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('service_monitoring', function (Blueprint $table) {
            $table->id();
            $table->string('service_id')->unique();
            $table->string('sid_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->text('description')->nullable();
            $table->string('circuit_id')->nullable();
            $table->string('rx_hostname')->nullable();
            $table->string('tx_hostname')->nullable();
            $table->text('rx_name')->nullable();
            $table->text('tx_name')->nullable();
            $table->string('rx_interface')->nullable();
            $table->string('tx_interface')->nullable();
            $table->decimal('rx_kbps', 12, 2)->default(0);
            $table->decimal('tx_kbps', 12, 2)->default(0);
            $table->integer('item_pooler')->nullable();
            $table->bigInteger('clock')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamp('scraped_at')->nullable();
            $table->timestamps();

            $table->index('service_id');
            $table->index('scraped_at');
            $table->index('clock');
        });
    }

    public function down()
    {
        Schema::dropIfExists('service_monitoring');
    }
};