<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('z_discounts', function (Blueprint $table) {
            $table->id();
            $table->string('disc_code')->unique()->comment('DiscCode from Zeoniq');
            $table->string('disc_desc')->comment('DiscDesc from Zeoniq');
            $table->string('disc_short_desc')->nullable()->comment('DiscShortDesc from Zeoniq');
            $table->integer('source_flag')->nullable()->comment('SourceFlag from Zeoniq');
            $table->string('apply_method', 10)->nullable()->comment('ApplyMethod from Zeoniq');
            $table->string('disc_method', 10)->nullable()->comment('DiscMethod from Zeoniq');
            $table->string('base_flag', 10)->nullable()->comment('BaseFlag from Zeoniq');
            $table->boolean('open_flag')->default(false)->comment('OpenFlag from Zeoniq');
            $table->integer('member_flag')->nullable()->comment('MemberFlag from Zeoniq');
            $table->boolean('cust_credit_flag')->default(false)->comment('CustCreditFlag from Zeoniq');
            $table->boolean('inactive_flag')->default(false)->comment('InactiveFlag from Zeoniq');
            $table->timestamp('created_date')->nullable()->comment('CreatedDate from Zeoniq');
            $table->timestamp('last_rev_date')->nullable()->comment('LastRevDate from Zeoniq');
            $table->string('row_version')->nullable()->comment('RowVersion from Zeoniq');
            $table->timestamps(); // Laravel's created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('z_discounts');
    }
};
