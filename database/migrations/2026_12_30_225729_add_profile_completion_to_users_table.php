<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('profile_completed_at')->nullable();
        });

        DB::table('users')
            ->where(function ($query): void {
                $query->whereNotNull('phone')->orWhereNotNull('profile_photo_path');
            })
            ->update(['profile_completed_at' => now()]);

        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['book_copy_id']);
            $table->dropForeign(['user_id']);
            $table->foreign('book_copy_id')->references('id')->on('book_copies')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['book_copy_id']);
            $table->dropForeign(['user_id']);
            $table->foreign('book_copy_id')->references('id')->on('book_copies')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_completed_at');
        });
    }
};
