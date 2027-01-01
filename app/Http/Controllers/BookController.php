<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Category;
use App\Models\DigitalAccessLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $query = Book::with('category', 'copies.branch')->latest();
        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn_13', 'like', "%{$search}%")
                    ->orWhere('call_number', 'like', "%{$search}%");
            });
        }

        $books = $query->paginate(10)->withQueryString();
        $branches = Branch::query()->orderBy('name')->get();
        $categories = Category::query()->orderBy('name')->get();

        return view('books.index', compact('books', 'branches', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'author' => 'required|string|max:255',
            'isbn_13' => 'nullable|string|max:20|unique:books,isbn_13',
            'call_number' => 'nullable|string|max:50|unique:books,call_number',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1000|max:9999',
            'category_id' => 'nullable|exists:categories,id',
            'type' => 'required|in:book,ebook,journal',
            'copies_count' => 'required_unless:type,ebook|nullable|integer|min:0|max:100',
            'branch_id' => 'required_unless:type,ebook|nullable|exists:branches,id',
            'has_digital' => 'nullable|boolean',
            'description' => 'nullable|string',
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'digital_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
        ]);

        if ($request->boolean('has_digital') && ! $request->hasFile('digital_file')) {
            return back()->withErrors(['digital_file' => 'Upload a PDF file for an online book.'])->withInput();
        }

        $coverPath = null;
        $digitalPath = null;

        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('book-covers', 'local');

            if ($coverPath === false) {
                throw new RuntimeException('Unable to store the book cover image.');
            }
        }

        if ($request->hasFile('digital_file')) {
            $digitalPath = $request->file('digital_file')->store('digital-books', 'local');

            if ($digitalPath === false) {
                throw new RuntimeException('Unable to store the digital book file.');
            }
        }

        $physicalCopyCount = $data['type'] === 'ebook' ? 0 : (int) $data['copies_count'];

        DB::transaction(function () use ($data, $request, $coverPath, $digitalPath, $physicalCopyCount): void {
            $hasDigital = $request->boolean('has_digital') || $digitalPath !== null;
            $book = Book::create([
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'author' => $data['author'],
                'publisher' => $data['publisher'] ?? null,
                'publication_year' => $data['publication_year'] ?? null,
                'isbn_13' => $data['isbn_13'] ?? null,
                'call_number' => $data['call_number'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'cover_image' => $coverPath,
                'has_digital' => $hasDigital,
                'is_downloadable' => $hasDigital,
                'digital_file_path' => $digitalPath,
            ]);

            for ($i = 1; $i <= $physicalCopyCount; $i++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'branch_id' => $data['branch_id'],
                    'barcode' => 'BC-'.$book->id.'-'.$i,
                    'status' => 'available',
                ]);
            }

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'book.created',
                'subject_type' => Book::class,
                'subject_id' => $book->id,
                'metadata' => [
                    'title' => $book->title,
                    'copies_created' => $physicalCopyCount,
                ],
            ]);
        });

        return back()->with('success', 'Book and copies added successfully.');
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $stream = fopen($validated['file']->getRealPath(), 'r');
        if (! is_resource($stream)) {
            throw ValidationException::withMessages(['file' => 'Unable to read the uploaded CSV file.']);
        }

        $importedBooks = 0;
        $importedCopies = 0;
        $rowNumber = 1;

        try {
            $headers = fgetcsv($stream, 0, ',', '"', '');
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['file' => 'The CSV file is empty.']);
            }

            $headers = array_map(static function (string $header): string {
                return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $header)));
            }, $headers);

            if (! in_array('title', $headers, true) || ! in_array('author', $headers, true)) {
                throw ValidationException::withMessages(['file' => 'CSV headers must include title and author.']);
            }

            DB::transaction(function () use ($stream, $headers, &$importedBooks, &$importedCopies, &$rowNumber): void {
                while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                    $rowNumber++;
                    if ($values === [null] || $values === []) {
                        continue;
                    }
                    if ($rowNumber > 1001 || count($values) !== count($headers)) {
                        throw ValidationException::withMessages([
                            'file' => "CSV row {$rowNumber} has too many rows or a different number of values than the header.",
                        ]);
                    }

                    $row = array_combine($headers, array_map(
                        static fn (mixed $value): ?string => $value === null ? null : trim((string) $value),
                        $values,
                    ));
                    if (! is_array($row)) {
                        throw ValidationException::withMessages(['file' => "CSV row {$rowNumber} is invalid."]);
                    }

                    $validator = Validator::make($row, [
                        'title' => ['required', 'string', 'max:255'],
                        'author' => ['required', 'string', 'max:255'],
                        'isbn_13' => ['nullable', 'string', 'max:20', 'unique:books,isbn_13'],
                        'call_number' => ['nullable', 'string', 'max:50', 'unique:books,call_number'],
                        'publisher' => ['nullable', 'string', 'max:255'],
                        'publication_year' => ['nullable', 'integer', 'min:1000', 'max:9999'],
                        'type' => ['nullable', Rule::in(['book', 'ebook', 'journal'])],
                        'category_id' => ['nullable', 'integer', 'exists:categories,id'],
                        'copies_count' => ['nullable', 'integer', 'min:0', 'max:100'],
                        'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
                    ]);

                    if ($validator->fails()) {
                        throw ValidationException::withMessages([
                            'file' => "CSV row {$rowNumber}: ".$validator->errors()->first(),
                        ]);
                    }

                    $data = $validator->validated();
                    $type = $data['type'] ?? 'book';
                    $copiesCount = $type === 'ebook' ? 0 : (int) ($data['copies_count'] ?? 0);

                    if ($copiesCount > 0 && empty($data['branch_id'])) {
                        throw ValidationException::withMessages([
                            'file' => "CSV row {$rowNumber}: branch_id is required when copies_count is greater than zero.",
                        ]);
                    }

                    $book = Book::create([
                        'title' => $data['title'],
                        'author' => $data['author'],
                        'isbn_13' => $data['isbn_13'] ?? null,
                        'call_number' => $data['call_number'] ?? null,
                        'publisher' => $data['publisher'] ?? null,
                        'publication_year' => $data['publication_year'] ?? null,
                        'type' => $type,
                        'category_id' => $data['category_id'] ?? null,
                    ]);

                    for ($copyNumber = 1; $copyNumber <= $copiesCount; $copyNumber++) {
                        BookCopy::create([
                            'book_id' => $book->id,
                            'branch_id' => $data['branch_id'],
                            'barcode' => 'BC-'.$book->id.'-'.$copyNumber,
                            'status' => 'available',
                        ]);
                    }

                    AuditLog::create([
                        'actor_id' => auth()->id(),
                        'action' => 'book.imported',
                        'subject_type' => Book::class,
                        'subject_id' => $book->id,
                        'metadata' => ['title' => $book->title, 'copies_created' => $copiesCount],
                    ]);

                    $importedBooks++;
                    $importedCopies += $copiesCount;
                }
            });
        } finally {
            fclose($stream);
        }

        if ($importedBooks === 0) {
            return back()->withErrors(['file' => 'The CSV file contains no book rows.']);
        }

        return back()->with('success', "Imported {$importedBooks} book(s) and {$importedCopies} copies.");
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'author' => 'required|string|max:255',
            'isbn_13' => ['nullable', 'string', 'max:20', Rule::unique('books', 'isbn_13')->ignore($book->id)],
            'call_number' => ['nullable', 'string', 'max:50', Rule::unique('books', 'call_number')->ignore($book->id)],
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|integer|min:1000|max:9999',
            'category_id' => 'nullable|exists:categories,id',
            'type' => 'required|in:book,ebook,journal',
            'has_digital' => 'nullable|boolean',
            'description' => 'nullable|string',
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'digital_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
        ]);

        $oldCoverPath = $book->cover_image;
        $oldDigitalPath = $book->digital_file_path;
        if ($oldDigitalPath === 'sample.pdf' || ($oldDigitalPath !== null && ! Storage::disk('local')->exists($oldDigitalPath))) {
            $oldDigitalPath = null;
        }
        $newCoverPath = null;
        $newDigitalPath = null;

        $hasDigital = $request->boolean('has_digital') || $request->hasFile('digital_file');
        if ($hasDigital && ! $request->hasFile('digital_file') && $oldDigitalPath === null) {
            return back()->withErrors(['digital_file' => 'Upload a PDF file for an online book.'])->withInput();
        }

        if ($request->hasFile('cover_image')) {
            $newCoverPath = $request->file('cover_image')->store('book-covers', 'local');

            if ($newCoverPath === false) {
                throw new RuntimeException('Unable to store the book cover image.');
            }
        }

        if ($request->hasFile('digital_file')) {
            $newDigitalPath = $request->file('digital_file')->store('digital-books', 'local');

            if ($newDigitalPath === false) {
                throw new RuntimeException('Unable to store the digital book file.');
            }
        }

        $book->update([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'author' => $data['author'],
            'publisher' => $data['publisher'] ?? null,
            'publication_year' => $data['publication_year'] ?? null,
            'isbn_13' => $data['isbn_13'] ?? null,
            'call_number' => $data['call_number'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'cover_image' => $newCoverPath ?? $oldCoverPath,
            'has_digital' => $hasDigital,
            'is_downloadable' => $hasDigital,
            'digital_file_path' => $hasDigital ? ($newDigitalPath ?? $oldDigitalPath) : null,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'book.updated',
            'subject_type' => Book::class,
            'subject_id' => $book->id,
            'metadata' => ['title' => $book->title],
        ]);

        if ($newCoverPath !== null && $oldCoverPath !== null) {
            Storage::disk('local')->delete($oldCoverPath);
        }
        if ($oldDigitalPath !== null && (! $hasDigital || $newDigitalPath !== null)) {
            Storage::disk('local')->delete($oldDigitalPath);
        }

        return back()->with('success', 'Book updated successfully.');
    }

    public function storeCopy(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'barcode' => ['required', 'string', 'max:255', 'unique:book_copies,barcode'],
        ]);

        $copy = DB::transaction(function () use ($book, $data): BookCopy {
            $copy = BookCopy::create([
                'book_id' => $book->id,
                'branch_id' => $data['branch_id'],
                'barcode' => $data['barcode'],
                'status' => 'available',
            ]);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'book_copy.created',
                'subject_type' => BookCopy::class,
                'subject_id' => $copy->id,
                'metadata' => [
                    'book_id' => $book->id,
                    'barcode' => $copy->barcode,
                    'branch_id' => $copy->branch_id,
                ],
            ]);

            return $copy;
        });

        return back()->with('success', 'Book copy '.$copy->barcode.' added.');
    }

    public function updateCopy(Request $request, Book $book, BookCopy $copy): RedirectResponse
    {
        abort_unless($copy->book_id === $book->id, 404);

        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'barcode' => ['required', 'string', 'max:255', Rule::unique('book_copies', 'barcode')->ignore($copy->id)],
            'status' => ['required', Rule::in(['available', 'maintenance', 'lost'])],
        ]);

        return DB::transaction(function () use ($book, $copy, $data): RedirectResponse {
            $copy = BookCopy::where('book_id', $book->id)
                ->whereKey($copy->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($copy->status, ['borrowed', 'reserved'], true)) {
                abort(409, 'Copies currently borrowed or reserved must be processed through circulation.');
            }

            $previousStatus = $copy->status;
            $copy->update([
                'branch_id' => $data['branch_id'],
                'barcode' => $data['barcode'],
                'status' => $data['status'],
            ]);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'book_copy.updated',
                'subject_type' => BookCopy::class,
                'subject_id' => $copy->id,
                'metadata' => [
                    'book_id' => $book->id,
                    'barcode' => $copy->barcode,
                    'status_before' => $previousStatus,
                    'status_after' => $copy->status,
                    'branch_id' => $copy->branch_id,
                ],
            ]);

            return back()->with('success', 'Book copy '.$copy->barcode.' updated.');
        });
    }

    public function cover(Book $book): StreamedResponse
    {
        $coverPath = $book->cover_image;

        abort_if($coverPath === null || ! Storage::disk('local')->exists($coverPath), 404);

        return Storage::disk('local')->response($coverPath, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Book $book): RedirectResponse
    {
        if (
            $book->copies()->whereHas('loans')->exists()
            || $book->reservations()->exists()
            || DigitalAccessLog::where('book_id', $book->id)->exists()
        ) {
            return back()->with('error', 'This book has circulation history and cannot be deleted.');
        }

        $coverPath = $book->cover_image;
        $digitalPath = $book->digital_file_path;
        DB::transaction(function () use ($book): void {
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'book.deleted',
                'subject_type' => Book::class,
                'subject_id' => $book->id,
                'metadata' => ['title' => $book->title],
            ]);
            $book->delete();
        });

        if ($coverPath !== null) {
            Storage::disk('local')->delete($coverPath);
        }
        if ($digitalPath !== null && $digitalPath !== 'sample.pdf') {
            Storage::disk('local')->delete($digitalPath);
        }

        return back()->with('success', 'Book deleted.');
    }
}
