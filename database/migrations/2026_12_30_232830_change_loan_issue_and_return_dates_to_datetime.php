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
        Schema::table('loans', function (Blueprint $table) {
            $table->dateTime('issue_date')->change();
            $table->dateTime('return_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasIssueTimes = DB::table('loans')
            ->whereRaw("TIME(issue_date) <> '00:00:00'")
            ->exists();
        $hasReturnTimes = DB::table('loans')
            ->whereNotNull('return_date')
            ->whereRaw("TIME(return_date) <> '00:00:00'")
            ->exists();

        if ($hasIssueTimes || $hasReturnTimes) {
            throw new RuntimeException('Loan timestamps contain time data and cannot be safely converted back to dates.');
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->date('issue_date')->change();
            $table->date('return_date')->nullable()->change();
        });
    }
};
