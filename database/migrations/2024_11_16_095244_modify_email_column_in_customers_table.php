<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            // Drop the unique index on the 'email' column
            $table->dropUnique('customers_email_unique'); // Adjust the index name if necessary

            // Modify the 'email' column to make it non-unique
            $table->string('email', 150)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            // Restore the 'email' column to its original state (unique)
            $table->string('email', 50)->unique()->change();
        });
    }
};
