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
            DB::statement("ALTER TABLE users MODIFY role ENUM('student', 'librarian', 'library_head', 'admin', 'delivery_person') NOT NULL DEFAULT 'student'");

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
        if (DB::table('users')->where('role', 'delivery_person')->exists()) {
            throw new RuntimeException('Remove delivery-person accounts before rolling back their role.');
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('student', 'librarian', 'library_head', 'admin') NOT NULL DEFAULT 'student'");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['student', 'librarian', 'library_head', 'admin'])->default('student')->change();
        });
    }
};
