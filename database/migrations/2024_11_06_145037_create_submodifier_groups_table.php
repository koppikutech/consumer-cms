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
        Schema::create('sub_modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_group_id')->constrained('modifier_groups')->onDelete('cascade');
            $table->string('name', 100);
            $table->enum('status', ['A', 'U'])->comment('A = Available, U = Unavailable');
            $table->integer('min_selection');
            $table->integer('max_selection');
            $table->integer('sequence_number')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_modifier_groups');
    }
};
