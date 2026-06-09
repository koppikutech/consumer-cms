<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('z_voucher_types', function (Blueprint $table) {
            $table->id();
            $table->string('VchTypCode')->unique();
            $table->string('VchTypDesc');
            $table->integer('ApplyMethod');
            $table->integer('ValueType');
            $table->decimal('DefVchValue', 10, 2);
            $table->string('InterfaceCode')->nullable();
            $table->timestamp('CreatedDate');
            $table->timestamp('LastRevDate');
            $table->timestamps();
        });

        Schema::create('z_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('VoucherNo')->unique();
            $table->string('BarcodeNo')->nullable();
            $table->string('VchTypCode');
            $table->timestamp('EffectiveDate');
            $table->timestamp('ExpiryDate');
            $table->integer('ApplyMethod');
            $table->integer('ValueType');
            $table->decimal('VchValue', 10, 2);
            $table->integer('StatusFlag');
            $table->text('Remarks')->nullable();
            $table->timestamp('CreatedDate');
            $table->timestamp('LastRevDate');
            $table->timestamps();

            $table->foreign('VchTypCode')
                  ->references('VchTypCode')
                  ->on('z_voucher_types')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('z_voucher_types');
        Schema::dropIfExists('z_vouchers');
    }
};
