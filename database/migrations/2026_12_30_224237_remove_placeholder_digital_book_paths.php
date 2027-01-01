<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('books')
            ->where('digital_file_path', 'sample.pdf')
            ->update([
                'digital_file_path' => null,
                'has_digital' => false,
                'is_downloadable' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // A placeholder file is not restored because it would advertise unavailable content.
    }
};
