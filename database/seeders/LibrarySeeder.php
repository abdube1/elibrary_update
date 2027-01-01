<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        // The start command seeds on every boot; only fill an empty library.
        if (User::query()->exists()) {
            return;
        }

        $main = Branch::create(['name' => 'Main', 'code' => 'MAIN', 'address' => 'Main Campus']);
        $science = Branch::create(['name' => 'Science', 'code' => 'SCI', 'address' => 'Science Faculty']);

        $cs = Category::create(['name' => 'Computer Science', 'ddc_code' => '004']);
        $math = Category::create(['name' => 'Mathematics', 'ddc_code' => '510']);

        User::create(['name' => 'Admin User', 'email' => 'admin@elibrary.local', 'password' => Hash::make('password'), 'role' => 'admin', 'member_id' => 'ADM-001']);
        User::create(['name' => 'Library Head', 'email' => 'head@elibrary.local', 'password' => Hash::make('password'), 'role' => 'library_head', 'member_id' => 'HD-001']);
        User::create(['name' => 'Librarian', 'email' => 'librarian@elibrary.local', 'password' => Hash::make('password'), 'role' => 'librarian', 'member_id' => 'LIB-001']);
        User::create(['name' => 'Student Member', 'email' => 'student@elibrary.local', 'password' => Hash::make('password'), 'role' => 'student', 'member_id' => 'STU-001']);

        $booksData = [
            ['Database Systems', 'QA76.9 .D3', '9780133970777', 5, $cs->id, false],
            ['Computer Networks', 'TK5105 .C6', '9780132126953', 3, $cs->id, false],
            ['Web Programming', 'QA76.76 .W4', '9781118019983', 4, $cs->id, false],
            ['Software Engineering', 'QA76.758', '9780133943030', 2, $cs->id, false],
            ['Discrete Mathematics', 'QA39.3', '9780321305152', 6, $math->id, false],
        ];

        foreach ($booksData as $i => $b) {
            $book = Book::create([
                'title' => $b[0],
                'call_number' => $b[1],
                'isbn_13' => $b[2],
                'author' => 'International Author '.($i + 1),
                'publisher' => 'Pearson / Springer',
                'publication_year' => 2024,
                'type' => 'book',
                'category_id' => $b[4],
                'has_digital' => $b[5],
                'is_downloadable' => $b[5],
                'digital_file_path' => null,
            ]);

            for ($c = 1; $c <= $b[3]; $c++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'branch_id' => $main->id,
                    'barcode' => 'BC-'.$book->id.'-'.$c,
                    'status' => 'available',
                ]);
            }
        }
    }
}
