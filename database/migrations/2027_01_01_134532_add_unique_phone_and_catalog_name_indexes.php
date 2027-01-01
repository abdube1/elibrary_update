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
        Schema::table('users', function (Blueprint $table) {
            $table->unique('phone', 'users_phone_unique');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->unique('name', 'branches_name_unique');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->unique('call_number', 'books_call_number_unique');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('name', 'categories_name_unique');
            $table->unique('ddc_code', 'categories_ddc_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_ddc_code_unique');
            $table->dropUnique('categories_name_unique');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropUnique('branches_name_unique');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique('books_call_number_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_phone_unique');
        });
    }
};
