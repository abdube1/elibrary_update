<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Manage Books | e-Library</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #fff;
            --text-body: #333;
            --border: #eee;
            --topbar: #1e4b8f;
        }

        [data-theme="dark"] {
            --bg-body: #121212;
            --bg-card: #1e1e2f;
            --text-body: #e0e0e0;
            --border: #333355;
            --topbar: #0f3460;
        }

        body {
            background: var(--bg-body);
            color: var(--text-body);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 24px;
        }

        .topbar {
            background: var(--topbar);
            color: #fff;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .topbar a {
            color: #fff;
            text-decoration: none;
            margin-left: 16px;
            font-size: 14px;
        }

        .theme-btn {
            background: none;
            border: 1px solid #fff;
            color: #fff;
            width: 34px;
            height: 34px;
            padding: 7px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .theme-btn svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .panel {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .form-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .edit-form {
            min-width: 300px;
            max-width: 560px;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
        }

        .edit-form input,
        .edit-form select,
        .edit-form textarea {
            width: 100%;
            box-sizing: border-box;
            margin: 4px 0;
        }

        .book-cover-preview {
            display: block;
            width: 88px;
            height: 112px;
            margin: 8px 0;
            border-radius: 5px;
            object-fit: cover;
        }

        .book-cover-thumbnail {
            width: 42px;
            height: 56px;
            margin-right: 8px;
            border-radius: 4px;
            object-fit: cover;
            vertical-align: middle;
        }

        input,
        select {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            background: #1e4b8f;
            color: #fff;
            border: none;
            padding: 9px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th {
            background: #1e4b8f;
            color: #fff;
            text-align: left;
            padding: 10px;
            font-size: 13px;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        .btn-danger {
            background: #b91c1c;
            padding: 5px 10px;
            font-size: 12px;
        }

        .book-row {
            cursor: pointer;
        }

        .book-row:hover,
        .book-row:focus {
            background: rgba(30, 75, 143, .08);
            outline: 2px solid #1e4b8f;
            outline-offset: -2px;
        }

        .book-details-cell {
            padding: 18px;
            background: var(--bg-body);
        }

        .row-indicator {
            color: #1e4b8f;
            font-size: 18px;
        }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <div class="topbar">
        <strong>📚 e-Library — Manage Books</strong>
        <div>
            <a href="{{ route('catalogue') }}">Home</a>
            <a href="{{ route('dashboard') }}">Dashboard</a>
            @if(auth()->user()->role === 'librarian')
                <a href="{{ route('librarian.dashboard') }}">Circulation Desk</a>
            @elseif(auth()->user()->role === 'library_head')
                <a href="{{ route('reports.index') }}">Reports</a>
            @elseif(auth()->user()->role === 'admin')
                <a href="{{ route('admin.users') }}">Manage Users</a>
                <a href="#branches">Branches</a>
                <a href="#categories">Categories</a>
            @endif
            <a href="{{ route('departments.index') }}">Departments</a>
            @include('partials.profile-link')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;">
    {{ session('success') }}</div> @endif
    @if(session('error'))
        <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
    {{ session('error') }}</div> @endif
    @if($errors->any())
        <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
    {{ $errors->first() }}</div> @endif

    @if(auth()->user()->role === 'admin')
        <section class="panel" id="branches" aria-labelledby="branches-title">
            <h3 id="branches-title">Manage Branches</h3>
            <form method="POST" action="{{ route('admin.branches.store') }}" class="form-row">
                @csrf
                <input type="text" name="name" placeholder="Branch name" required>
                <input type="text" name="code" placeholder="Branch code" required>
                <input type="text" name="address" placeholder="Address (optional)">
                <button type="submit">Add Branch</button>
            </form>
            @foreach($branches as $branch)
                <div class="form-row">
                    <form method="POST" action="{{ route('admin.branches.update', $branch) }}" class="form-row">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $branch->name }}" aria-label="Branch name" required>
                        <input type="text" name="code" value="{{ $branch->code }}" aria-label="Branch code" required>
                        <input type="text" name="address" value="{{ $branch->address }}" aria-label="Branch address">
                        <button type="submit">Save Branch</button>
                    </form>
                    <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" onsubmit="return confirm('Delete this branch?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger" aria-label="Delete {{ $branch->name }}">Delete</button>
                    </form>
                </div>
            @endforeach
        </section>

        <section class="panel" id="categories" aria-labelledby="categories-title">
            <h3 id="categories-title">Manage Categories</h3>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="form-row">
                @csrf
                <input type="text" name="name" placeholder="Category name" required>
                <input type="text" name="ddc_code" placeholder="DDC code (optional)">
                <button type="submit">Add Category</button>
            </form>
            @foreach($categories as $category)
                <div class="form-row">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="form-row">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $category->name }}" aria-label="Category name" required>
                        <input type="text" name="ddc_code" value="{{ $category->ddc_code }}" aria-label="DDC code">
                        <button type="submit">Save Category</button>
                    </form>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger" aria-label="Delete {{ $category->name }}">Delete</button>
                    </form>
                </div>
            @endforeach
        </section>
    @endif

    <div class="panel">
        <h3>Import Books from CSV</h3>
        <p>Excel users can save the sheet as CSV first. Headers: title, author, isbn_13, call_number, publisher, publication_year, type, category_id, copies_count, branch_id.</p>
        <form method="POST" action="{{ route('books.import') }}" enctype="multipart/form-data" class="form-row">
            @csrf
            <input type="file" name="file" accept=".csv,text/csv" required>
            <button type="submit">Import CSV</button>
        </form>
    </div>

    <div class="panel">
        <h3>➕ Add New Book & Copies</h3>
        <form method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row">
                <input type="text" name="title" placeholder="Book Title" required>
                <input type="text" name="subtitle" placeholder="Subtitle (optional)">
                <input type="text" name="author" placeholder="Author" required>
                <input type="text" name="isbn_13" placeholder="ISBN-13 (optional)">
                <input type="text" name="call_number" placeholder="Call Number">
                <input type="text" name="publisher" placeholder="Publisher (optional)">
                <input type="number" name="publication_year" placeholder="Publication year" min="1000" max="9999">
            </div>
            <div class="form-row">
                <select name="category_id">
                    <option value="">Select Category</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <select id="new-book-type" name="type">
                    <option value="book">Book</option>
                    <option value="ebook">Online eBook</option>
                    <option value="journal">Journal</option>
                </select>
                <div id="physical-copy-fields" class="form-row">
                    <label for="new-book-copies-count">Physical copy quantity</label>
                    <input id="new-book-copies-count" type="number" name="copies_count" value="1" min="0" max="100" required>
                    <label for="new-book-branch">Branch</label>
                    <select id="new-book-branch" name="branch_id" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label style="display:flex; align-items:center; gap:5px; font-size:13px;">
                    <input type="checkbox" name="has_digital" value="1"> Has Online PDF
                </label>
                <label for="new-book-digital">Digital book PDF (max 50 MB)</label>
                <input id="new-book-digital" type="file" name="digital_file" accept=".pdf,application/pdf">
                <button type="submit">Add Book</button>
            </div>
            <textarea name="description" rows="3" placeholder="Description (optional)" style="width:100%; box-sizing:border-box;"></textarea>
            <label for="new-book-cover">Book cover image (JPG, PNG, or WebP; max 10 MB)</label>
            <input id="new-book-cover" type="file" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </form>
    </div>

    <div class="panel">
        <h3>📚 Existing Books</h3>
        <form method="GET" action="{{ route('books.index') }}" class="form-row" role="search">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title, author, ISBN, or call number" aria-label="Search books">
            <button type="submit">Search</button>
            @if(request()->filled('search'))
                <a href="{{ route('books.index') }}">Clear search</a>
            @endif
        </form>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Call No</th>
                    <th>ISBN-13</th>
                    <th>Copies</th>
                    <th>Digital</th>
                    <th aria-label="Details"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                    <tr class="book-row" tabindex="0" role="button" aria-expanded="false"
                        aria-label="Show book details for {{ $book->title }}" aria-controls="book-details-{{ $book->id }}"
                        data-details-row="book-details-{{ $book->id }}">
                        <td>
                            @if($book->cover_image)
                                <img class="book-cover-thumbnail" src="{{ route('books.cover', $book) }}" alt="">
                            @endif
                            {{ $book->title }}
                        </td>
                        <td>{{ $book->author }}</td>
                        <td>{{ $book->call_number }}</td>
                        <td>{{ $book->isbn_13 }}</td>
                        <td>
                            {{ $book->copies->count() }}
                            <details>
                                <summary>Manage copies</summary>
                                <form class="edit-form" method="POST" action="{{ route('books.copies.store', $book) }}">
                                    @csrf
                                    <strong>Add a copy</strong>
                                    <label for="new-copy-barcode-{{ $book->id }}">Barcode</label>
                                    <input id="new-copy-barcode-{{ $book->id }}" type="text" name="barcode" required>
                                    <label for="new-copy-branch-{{ $book->id }}">Branch</label>
                                    <select id="new-copy-branch-{{ $book->id }}" name="branch_id" required>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit">Add copy</button>
                                </form>
                                @foreach($book->copies as $copy)
                                    <div class="edit-form">
                                        <strong>{{ $copy->barcode }} — {{ ucfirst($copy->status) }} ({{ $copy->branch->name }})</strong>
                                        @if(in_array($copy->status, ['borrowed', 'reserved'], true))
                                            <p>This copy is managed by the circulation workflow.</p>
                                        @else
                                            <form method="POST" action="{{ route('books.copies.update', [$book, $copy]) }}">
                                                @csrf
                                                @method('PUT')
                                                <label for="copy-barcode-{{ $copy->id }}">Barcode</label>
                                                <input id="copy-barcode-{{ $copy->id }}" type="text" name="barcode" value="{{ $copy->barcode }}" required>
                                                <label for="copy-branch-{{ $copy->id }}">Branch</label>
                                                <select id="copy-branch-{{ $copy->id }}" name="branch_id" required>
                                                    @foreach($branches as $branch)
                                                        <option value="{{ $branch->id }}" @selected($copy->branch_id === $branch->id)>{{ $branch->name }}</option>
                                                    @endforeach
                                                </select>
                                                <label for="copy-status-{{ $copy->id }}">Status</label>
                                                <select id="copy-status-{{ $copy->id }}" name="status" required>
                                                    <option value="available" @selected($copy->status === 'available')>Available</option>
                                                    <option value="maintenance" @selected($copy->status === 'maintenance')>Maintenance</option>
                                                    <option value="lost" @selected($copy->status === 'lost')>Lost</option>
                                                </select>
                                                <button type="submit">Save copy</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </details>
                        </td>
                        <td>{{ $book->has_digital ? 'Yes' : 'No' }}</td>
                        <td><span class="row-indicator" aria-hidden="true">⌄</span></td>
                    </tr>
                    <tr id="book-details-{{ $book->id }}" hidden>
                        <td class="book-details-cell" colspan="7">
                                <form class="edit-form" method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')
                                    <label for="title-{{ $book->id }}">Title</label>
                                    <input id="title-{{ $book->id }}" type="text" name="title" value="{{ $book->title }}" required>
                                    <label for="subtitle-{{ $book->id }}">Subtitle</label>
                                    <input id="subtitle-{{ $book->id }}" type="text" name="subtitle" value="{{ $book->subtitle }}">
                                    <label for="author-{{ $book->id }}">Author</label>
                                    <input id="author-{{ $book->id }}" type="text" name="author" value="{{ $book->author }}" required>
                                    <label for="publisher-{{ $book->id }}">Publisher</label>
                                    <input id="publisher-{{ $book->id }}" type="text" name="publisher" value="{{ $book->publisher }}">
                                    <label for="publication-year-{{ $book->id }}">Publication year</label>
                                    <input id="publication-year-{{ $book->id }}" type="number" name="publication_year" min="1000" max="9999" value="{{ $book->publication_year }}">
                                    <label for="isbn-{{ $book->id }}">ISBN-13</label>
                                    <input id="isbn-{{ $book->id }}" type="text" name="isbn_13" value="{{ $book->isbn_13 }}">
                                    <label for="call-number-{{ $book->id }}">Call number</label>
                                    <input id="call-number-{{ $book->id }}" type="text" name="call_number" value="{{ $book->call_number }}">
                                    <label for="category-{{ $book->id }}">Category</label>
                                    <select id="category-{{ $book->id }}" name="category_id">
                                        <option value="">No category</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" @selected($book->category_id === $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="type-{{ $book->id }}">Type</label>
                                    <select id="type-{{ $book->id }}" name="type">
                                        <option value="book" @selected($book->type === 'book')>Book</option>
                                        <option value="ebook" @selected($book->type === 'ebook')>Online eBook</option>
                                        <option value="journal" @selected($book->type === 'journal')>Journal</option>
                                    </select>
                                    <label for="description-{{ $book->id }}">Description</label>
                                    <textarea id="description-{{ $book->id }}" name="description" rows="3">{{ $book->description }}</textarea>
                                    @if($book->cover_image)
                                        <img class="book-cover-preview" src="{{ route('books.cover', $book) }}" alt="Current cover for {{ $book->title }}">
                                    @endif
                                    <label for="cover-image-{{ $book->id }}">Replace book cover image (JPG, PNG, or WebP; max 10 MB)</label>
                                    <input id="cover-image-{{ $book->id }}" type="file" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    <label><input type="checkbox" name="has_digital" value="1" @checked($book->has_digital)> Has online PDF</label>
                                    <label for="digital-file-{{ $book->id }}">Upload or replace digital PDF (max 50 MB)</label>
                                    <input id="digital-file-{{ $book->id }}" type="file" name="digital_file" accept=".pdf,application/pdf">
                                    @if($book->has_digital && $book->digital_file_path)
                                        <p>Current PDF is stored privately. Leave empty to keep it, or clear “Has online PDF” to remove it.</p>
                                    @endif
                                    <button type="submit">Save changes</button>
                                </form>
                            <form method="POST" action="{{ route('books.destroy', $book) }}"
                                onsubmit="return confirm('Delete this book?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger" aria-label="Delete {{ $book->title }}" title="Delete book">🗑</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;">No books found. Add a book using the form above.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        {{ $books->links() }}
    </div>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
    <script>
        const newBookType = document.getElementById('new-book-type');
        const physicalCopyFields = document.getElementById('physical-copy-fields');
        const physicalCopyInputs = physicalCopyFields.querySelectorAll('input, select');

        const updatePhysicalCopyFields = () => {
            const isOnlineBook = newBookType.value === 'ebook';
            physicalCopyFields.hidden = isOnlineBook;
            physicalCopyInputs.forEach((field) => {
                field.disabled = isOnlineBook;
                field.required = !isOnlineBook;
            });
        };

        newBookType.addEventListener('change', updatePhysicalCopyFields);
        updatePhysicalCopyFields();

        document.querySelectorAll('[data-details-row]').forEach((row) => {
            const toggleDetails = () => {
                const details = document.getElementById(row.dataset.detailsRow);
                details.hidden = !details.hidden;
                row.setAttribute('aria-expanded', String(!details.hidden));
            };

            row.addEventListener('click', (event) => {
                if (event.target.closest('a, button, input, select, textarea, summary, details, form')) {
                    return;
                }

                toggleDetails();
            });
            row.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    toggleDetails();
                }
            });
        });
    </script>
</body>

</html>