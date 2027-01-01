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
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body>
    <div class="topbar">
        <strong>📚 e-Library — Manage Books</strong>
        <div>
            <a href="<?php echo e(route('catalogue')); ?>">Home</a>
            <a href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
            <?php if(auth()->user()->role === 'librarian'): ?>
                <a href="<?php echo e(route('librarian.dashboard')); ?>">Circulation Desk</a>
            <?php elseif(auth()->user()->role === 'library_head'): ?>
                <a href="<?php echo e(route('reports.index')); ?>">Reports</a>
            <?php elseif(auth()->user()->role === 'admin'): ?>
                <a href="<?php echo e(route('admin.users')); ?>">Manage Users</a>
                <a href="#branches">Branches</a>
                <a href="#categories">Categories</a>
            <?php endif; ?>
            <a href="<?php echo e(route('departments.index')); ?>">Departments</a>
            <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    <?php if(session('success')): ?>
        <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;">
    <?php echo e(session('success')); ?></div> <?php endif; ?>
    <?php if(session('error')): ?>
        <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
    <?php echo e(session('error')); ?></div> <?php endif; ?>
    <?php if($errors->any()): ?>
        <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
    <?php echo e($errors->first()); ?></div> <?php endif; ?>

    <?php if(auth()->user()->role === 'admin'): ?>
        <section class="panel" id="branches" aria-labelledby="branches-title">
            <h3 id="branches-title">Manage Branches</h3>
            <form method="POST" action="<?php echo e(route('admin.branches.store')); ?>" class="form-row">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="Branch name" required>
                <input type="text" name="code" placeholder="Branch code" required>
                <input type="text" name="address" placeholder="Address (optional)">
                <button type="submit">Add Branch</button>
            </form>
            <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="form-row">
                    <form method="POST" action="<?php echo e(route('admin.branches.update', $branch)); ?>" class="form-row">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>
                        <input type="text" name="name" value="<?php echo e($branch->name); ?>" aria-label="Branch name" required>
                        <input type="text" name="code" value="<?php echo e($branch->code); ?>" aria-label="Branch code" required>
                        <input type="text" name="address" value="<?php echo e($branch->address); ?>" aria-label="Branch address">
                        <button type="submit">Save Branch</button>
                    </form>
                    <form method="POST" action="<?php echo e(route('admin.branches.destroy', $branch)); ?>" onsubmit="return confirm('Delete this branch?');">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn-danger" aria-label="Delete <?php echo e($branch->name); ?>">Delete</button>
                    </form>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>

        <section class="panel" id="categories" aria-labelledby="categories-title">
            <h3 id="categories-title">Manage Categories</h3>
            <form method="POST" action="<?php echo e(route('admin.categories.store')); ?>" class="form-row">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="Category name" required>
                <input type="text" name="ddc_code" placeholder="DDC code (optional)">
                <button type="submit">Add Category</button>
            </form>
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="form-row">
                    <form method="POST" action="<?php echo e(route('admin.categories.update', $category)); ?>" class="form-row">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>
                        <input type="text" name="name" value="<?php echo e($category->name); ?>" aria-label="Category name" required>
                        <input type="text" name="ddc_code" value="<?php echo e($category->ddc_code); ?>" aria-label="DDC code">
                        <button type="submit">Save Category</button>
                    </form>
                    <form method="POST" action="<?php echo e(route('admin.categories.destroy', $category)); ?>" onsubmit="return confirm('Delete this category?');">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn-danger" aria-label="Delete <?php echo e($category->name); ?>">Delete</button>
                    </form>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>
    <?php endif; ?>

    <div class="panel">
        <h3>Import Books from CSV</h3>
        <p>Excel users can save the sheet as CSV first. Headers: title, author, isbn_13, call_number, publisher, publication_year, type, category_id, copies_count, branch_id.</p>
        <form method="POST" action="<?php echo e(route('books.import')); ?>" enctype="multipart/form-data" class="form-row">
            <?php echo csrf_field(); ?>
            <input type="file" name="file" accept=".csv,text/csv" required>
            <button type="submit">Import CSV</button>
        </form>
    </div>

    <div class="panel">
        <h3>➕ Add New Book & Copies</h3>
        <form method="POST" action="<?php echo e(route('books.store')); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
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
                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($c->id); ?>"><?php echo e($c->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
                        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($b->id); ?>"><?php echo e($b->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
        <form method="GET" action="<?php echo e(route('books.index')); ?>" class="form-row" role="search">
            <input type="search" name="search" value="<?php echo e(request('search')); ?>" placeholder="Search title, author, ISBN, or call number" aria-label="Search books">
            <button type="submit">Search</button>
            <?php if(request()->filled('search')): ?>
                <a href="<?php echo e(route('books.index')); ?>">Clear search</a>
            <?php endif; ?>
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
                <?php $__empty_1 = true; $__currentLoopData = $books; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $book): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="book-row" tabindex="0" role="button" aria-expanded="false"
                        aria-label="Show book details for <?php echo e($book->title); ?>" aria-controls="book-details-<?php echo e($book->id); ?>"
                        data-details-row="book-details-<?php echo e($book->id); ?>">
                        <td>
                            <?php if($book->cover_image): ?>
                                <img class="book-cover-thumbnail" src="<?php echo e(route('books.cover', $book)); ?>" alt="">
                            <?php endif; ?>
                            <?php echo e($book->title); ?>

                        </td>
                        <td><?php echo e($book->author); ?></td>
                        <td><?php echo e($book->call_number); ?></td>
                        <td><?php echo e($book->isbn_13); ?></td>
                        <td>
                            <?php echo e($book->copies->count()); ?>

                            <details>
                                <summary>Manage copies</summary>
                                <form class="edit-form" method="POST" action="<?php echo e(route('books.copies.store', $book)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <strong>Add a copy</strong>
                                    <label for="new-copy-barcode-<?php echo e($book->id); ?>">Barcode</label>
                                    <input id="new-copy-barcode-<?php echo e($book->id); ?>" type="text" name="barcode" required>
                                    <label for="new-copy-branch-<?php echo e($book->id); ?>">Branch</label>
                                    <select id="new-copy-branch-<?php echo e($book->id); ?>" name="branch_id" required>
                                        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($branch->id); ?>"><?php echo e($branch->name); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <button type="submit">Add copy</button>
                                </form>
                                <?php $__currentLoopData = $book->copies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $copy): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="edit-form">
                                        <strong><?php echo e($copy->barcode); ?> — <?php echo e(ucfirst($copy->status)); ?> (<?php echo e($copy->branch->name); ?>)</strong>
                                        <?php if(in_array($copy->status, ['borrowed', 'reserved'], true)): ?>
                                            <p>This copy is managed by the circulation workflow.</p>
                                        <?php else: ?>
                                            <form method="POST" action="<?php echo e(route('books.copies.update', [$book, $copy])); ?>">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('PUT'); ?>
                                                <label for="copy-barcode-<?php echo e($copy->id); ?>">Barcode</label>
                                                <input id="copy-barcode-<?php echo e($copy->id); ?>" type="text" name="barcode" value="<?php echo e($copy->barcode); ?>" required>
                                                <label for="copy-branch-<?php echo e($copy->id); ?>">Branch</label>
                                                <select id="copy-branch-<?php echo e($copy->id); ?>" name="branch_id" required>
                                                    <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <option value="<?php echo e($branch->id); ?>" <?php if($copy->branch_id === $branch->id): echo 'selected'; endif; ?>><?php echo e($branch->name); ?></option>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                                <label for="copy-status-<?php echo e($copy->id); ?>">Status</label>
                                                <select id="copy-status-<?php echo e($copy->id); ?>" name="status" required>
                                                    <option value="available" <?php if($copy->status === 'available'): echo 'selected'; endif; ?>>Available</option>
                                                    <option value="maintenance" <?php if($copy->status === 'maintenance'): echo 'selected'; endif; ?>>Maintenance</option>
                                                    <option value="lost" <?php if($copy->status === 'lost'): echo 'selected'; endif; ?>>Lost</option>
                                                </select>
                                                <button type="submit">Save copy</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </details>
                        </td>
                        <td><?php echo e($book->has_digital ? 'Yes' : 'No'); ?></td>
                        <td><span class="row-indicator" aria-hidden="true">⌄</span></td>
                    </tr>
                    <tr id="book-details-<?php echo e($book->id); ?>" hidden>
                        <td class="book-details-cell" colspan="7">
                                <form class="edit-form" method="POST" action="<?php echo e(route('books.update', $book)); ?>" enctype="multipart/form-data">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PUT'); ?>
                                    <label for="title-<?php echo e($book->id); ?>">Title</label>
                                    <input id="title-<?php echo e($book->id); ?>" type="text" name="title" value="<?php echo e($book->title); ?>" required>
                                    <label for="subtitle-<?php echo e($book->id); ?>">Subtitle</label>
                                    <input id="subtitle-<?php echo e($book->id); ?>" type="text" name="subtitle" value="<?php echo e($book->subtitle); ?>">
                                    <label for="author-<?php echo e($book->id); ?>">Author</label>
                                    <input id="author-<?php echo e($book->id); ?>" type="text" name="author" value="<?php echo e($book->author); ?>" required>
                                    <label for="publisher-<?php echo e($book->id); ?>">Publisher</label>
                                    <input id="publisher-<?php echo e($book->id); ?>" type="text" name="publisher" value="<?php echo e($book->publisher); ?>">
                                    <label for="publication-year-<?php echo e($book->id); ?>">Publication year</label>
                                    <input id="publication-year-<?php echo e($book->id); ?>" type="number" name="publication_year" min="1000" max="9999" value="<?php echo e($book->publication_year); ?>">
                                    <label for="isbn-<?php echo e($book->id); ?>">ISBN-13</label>
                                    <input id="isbn-<?php echo e($book->id); ?>" type="text" name="isbn_13" value="<?php echo e($book->isbn_13); ?>">
                                    <label for="call-number-<?php echo e($book->id); ?>">Call number</label>
                                    <input id="call-number-<?php echo e($book->id); ?>" type="text" name="call_number" value="<?php echo e($book->call_number); ?>">
                                    <label for="category-<?php echo e($book->id); ?>">Category</label>
                                    <select id="category-<?php echo e($book->id); ?>" name="category_id">
                                        <option value="">No category</option>
                                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($category->id); ?>" <?php if($book->category_id === $category->id): echo 'selected'; endif; ?>><?php echo e($category->name); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <label for="type-<?php echo e($book->id); ?>">Type</label>
                                    <select id="type-<?php echo e($book->id); ?>" name="type">
                                        <option value="book" <?php if($book->type === 'book'): echo 'selected'; endif; ?>>Book</option>
                                        <option value="ebook" <?php if($book->type === 'ebook'): echo 'selected'; endif; ?>>Online eBook</option>
                                        <option value="journal" <?php if($book->type === 'journal'): echo 'selected'; endif; ?>>Journal</option>
                                    </select>
                                    <label for="description-<?php echo e($book->id); ?>">Description</label>
                                    <textarea id="description-<?php echo e($book->id); ?>" name="description" rows="3"><?php echo e($book->description); ?></textarea>
                                    <?php if($book->cover_image): ?>
                                        <img class="book-cover-preview" src="<?php echo e(route('books.cover', $book)); ?>" alt="Current cover for <?php echo e($book->title); ?>">
                                    <?php endif; ?>
                                    <label for="cover-image-<?php echo e($book->id); ?>">Replace book cover image (JPG, PNG, or WebP; max 10 MB)</label>
                                    <input id="cover-image-<?php echo e($book->id); ?>" type="file" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    <label><input type="checkbox" name="has_digital" value="1" <?php if($book->has_digital): echo 'checked'; endif; ?>> Has online PDF</label>
                                    <label for="digital-file-<?php echo e($book->id); ?>">Upload or replace digital PDF (max 50 MB)</label>
                                    <input id="digital-file-<?php echo e($book->id); ?>" type="file" name="digital_file" accept=".pdf,application/pdf">
                                    <?php if($book->has_digital && $book->digital_file_path): ?>
                                        <p>Current PDF is stored privately. Leave empty to keep it, or clear “Has online PDF” to remove it.</p>
                                    <?php endif; ?>
                                    <button type="submit">Save changes</button>
                                </form>
                            <form method="POST" action="<?php echo e(route('books.destroy', $book)); ?>"
                                onsubmit="return confirm('Delete this book?');">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="btn-danger" aria-label="Delete <?php echo e($book->title); ?>" title="Delete book">🗑</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;">No books found. Add a book using the form above.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php echo e($books->links()); ?>

    </div>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script src="<?php echo e(asset('theme.js')); ?>"></script>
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

</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/books/index.blade.php ENDPATH**/ ?>