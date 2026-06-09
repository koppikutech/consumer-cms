<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Customer;

return new class extends Migration
{
    public function up()
    {
        // First update existing NULL or empty records
        Customer::where(function($query) {
            $query->whereNull('latitude')
                  ->orWhere('latitude', '');
        })->update([
            'latitude' => 3.1655967,
            'longitude' => 101.6508078,
            'current_loc_code' => 'PMK-KUL-001'
        ]);

        Customer::where(function($query) {
            $query->whereNull('longitude')
                  ->orWhere('longitude', '');
        })->update([
            'latitude' => 3.1655967,
            'longitude' => 101.6508078,
            'current_loc_code' => 'PMK-KUL-001'
        ]);

        Customer::where(function($query) {
            $query->whereNull('current_loc_code')
                  ->orWhere('current_loc_code', '');
        })->update([
            'latitude' => 3.1655967,
            'longitude' => 101.6508078,
            'current_loc_code' => 'PMK-KUL-001'
        ]);

        // Then modify the columns to have default values
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->default(3.1655967)->change();
            $table->decimal('longitude', 11, 8)->default(101.6508078)->change();
            $table->string('current_loc_code')->default('PMK-KUL-001')->change();
        });
    }

    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable()->change();
            $table->decimal('longitude', 11, 8)->nullable()->change();
            $table->string('current_loc_code')->nullable()->change();
        });
    }
}; 