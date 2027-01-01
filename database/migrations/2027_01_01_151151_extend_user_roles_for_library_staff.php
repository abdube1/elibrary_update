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
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('student', 'librarian', 'library_head', 'admin', 'delivery_person', 'library_security', 'cleaner', 'cashier', 'author') NOT NULL DEFAULT 'student'");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('student')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('users')->whereIn('role', ['library_security', 'cleaner', 'cashier', 'author'])->exists()) {
            throw new \RuntimeException('Reassign users with new roles before rolling back the role catalog.');
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('student', 'librarian', 'library_head', 'admin', 'delivery_person') NOT NULL DEFAULT 'student'");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('student')->change();
        });
    }
};
