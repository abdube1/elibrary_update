<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <title>e-Library | Home</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --text-body: #333333;
            --border: #eeeeee;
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
        }

        .topbar {
            min-height: 78px;
            box-sizing: border-box;
            background: var(--topbar);
            color: #fff;
            padding: 12px clamp(18px, 5vw, 72px);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            border-bottom: 3px solid #f2b600;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 21px;
            letter-spacing: .02em;
            white-space: nowrap;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgb(255 255 255 / 45%);
            border-radius: 8px;
            background: rgb(255 255 255 / 10%);
        }

        .brand-mark svg {
            width: 28px;
            height: 28px;
            fill: none;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 1.7;
        }

        .nav-links a {
            color: #fff;
            text-decoration: none;
            margin-left: 15px;
            font-size: 14px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        .nav-links a.active {
            border-bottom: 3px solid #f2b600;
            padding: 10px 2px 8px;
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
            margin-left: 15px;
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

        .container {
            max-width: 1150px;
            margin: 34px auto;
            background: var(--bg-card);
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }

        .library-hero {
            position: relative;
            display: grid;
            min-height: 330px;
            grid-template-columns: minmax(0, 1.1fr) minmax(250px, .9fr);
            align-items: center;
            gap: 32px;
            overflow: hidden;
            padding: 48px clamp(24px, 7vw, 100px);
            background:
                radial-gradient(ellipse at 82% 48%, rgb(88 174 239 / 35%), transparent 31%),
                linear-gradient(112deg, #063b78 0%, #0668ad 58%, #0785bd 100%);
            color: #fff;
        }

        .library-hero::before,
        .library-hero::after {
            position: absolute;
            width: 330px;
            height: 330px;
            border: 1px solid rgb(255 255 255 / 13%);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .library-hero::before {
            top: -205px;
            right: 5%;
        }

        .library-hero::after {
            right: -150px;
            bottom: -245px;
            width: 440px;
            height: 440px;
        }

        .hero-content,
        .hero-art {
            position: relative;
            z-index: 1;
        }

        .hero-eyebrow {
            margin: 0 0 12px;
            color: #f8ce4d;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .hero-title {
            max-width: 640px;
            margin: 0;
            font-size: clamp(34px, 5vw, 58px);
            font-weight: 600;
            letter-spacing: -.035em;
            line-height: 1.08;
        }

        .hero-copy {
            max-width: 540px;
            margin: 16px 0 24px;
            color: rgb(255 255 255 / 86%);
            font-size: 17px;
            line-height: 1.6;
        }

        .hero-search {
            display: flex;
            max-width: 650px;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 12px 28px rgb(0 26 59 / 20%);
        }

        .hero-search input,
        .hero-search select {
            min-width: 0;
            min-height: 42px;
            padding: 10px 12px;
            border: 1px solid #d7e0eb;
            border-radius: 5px;
            background: #fff;
            color: #26374a;
        }

        .hero-search input {
            flex: 1 1 250px;
        }

        .hero-search select {
            flex: 0 1 145px;
        }

        .hero-search button {
            flex: 0 0 auto;
            min-height: 42px;
            padding: 10px 20px;
            border: 0;
            border-radius: 5px;
            background: #f2b600;
            color: #173454;
            cursor: pointer;
            font-weight: 700;
        }

        .hero-art {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 230px;
        }

        .hero-art svg {
            width: min(100%, 390px);
            height: auto;
            filter: drop-shadow(0 22px 22px rgb(0 22 55 / 28%));
        }

        .section-heading {
            margin: 0 0 18px;
            color: var(--topbar);
            font-size: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #1e4b8f;
            color: #fff;
            text-align: left;
            padding: 12px;
            font-size: 14px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        tbody tr[data-book-url] {
            cursor: pointer;
        }

        tbody tr[data-book-url]:hover,
        tbody tr[data-book-url]:focus {
            background: color-mix(in srgb, var(--topbar) 8%, transparent);
            outline: none;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-available {
            background: #d4f5e4;
            color: #157347;
        }

        .badge-onloan {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-reserved {
            background: #e9d8fd;
            color: #6b21a8;
        }

        .badge-digital {
            background: #fef3c7;
            color: #92400e;
            margin-left: 6px;
        }

        .discovery-shelves {
            display: grid;
            max-width: 1150px;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin: 24px auto 0;
            padding: 0 16px;
        }

        .discovery-shelf {
            min-width: 0;
            padding: 18px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--bg-card);
        }

        .discovery-shelf h2 { margin: 0 0 14px; color: var(--topbar); font-size: 19px; }
        .discovery-book { display: flex; align-items: center; gap: 12px; padding: 9px 0; border-top: 1px solid var(--border); }
        .discovery-book img { width: 42px; height: 56px; flex: 0 0 42px; border-radius: 4px; object-fit: cover; }
        .discovery-book a { color: var(--text-body); font-weight: 700; text-decoration: none; }
        .favorite-button { padding: 5px 9px; border: 1px solid var(--topbar); border-radius: 5px; background: transparent; color: var(--topbar); cursor: pointer; }

        .library-about {
            max-width: 1150px;
            margin: 0 auto 34px;
            padding: 36px 24px;
            border-top: 3px solid #f2b600;
            background: var(--bg-card);
            color: var(--text-body);
            animation: ui-enter .38s ease-out both;
        }

        .library-about-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(220px, .7fr);
            align-items: start;
            gap: 36px;
        }

        .library-about h2 {
            margin: 0 0 12px;
            color: var(--topbar);
            font-size: 30px;
        }

        .library-about p {
            max-width: 680px;
            line-height: 1.7;
        }

        .library-about ul {
            margin: 0;
            padding-left: 20px;
            line-height: 1.9;
        }

        .library-about a {
            color: var(--topbar);
            font-weight: 700;
        }

        @media (max-width: 850px) {
            .library-hero {
                grid-template-columns: 1fr;
                gap: 8px;
                padding-block: 40px;
            }

            .hero-art {
                display: none;
            }
        }

        @media (max-width: 680px) {
            .topbar {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
                padding-block: 12px;
            }

            .nav-links {
                justify-content: flex-start;
            }

            .nav-links a {
                margin-left: 0;
            }

            .hero-search {
                align-items: stretch;
                flex-direction: column;
            }

            .hero-search input,
            .hero-search select,
            .hero-search button {
                flex-basis: auto;
                width: 100%;
                box-sizing: border-box;
            }

            .container {
                margin: 20px 12px;
                padding: 16px;
                overflow-x: auto;
            }

            .library-about {
                margin: 0 12px 20px;
                padding: 24px 16px;
            }

            .library-about-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .discovery-shelves { grid-template-columns: 1fr; }

            .library-about h2 {
                font-size: 25px;
            }
        }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
      <div class="topbar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32">
                    <path d="M4 7.5c4.4-.9 8.4-.1 12 2.4v16c-3.6-2.5-7.6-3.3-12-2.4z"></path>
                    <path d="M28 7.5c-4.4-.9-8.4-.1-12 2.4v16c3.6-2.5 7.6-3.3 12-2.4z"></path>
                    <path d="M8 12c2.2-.2 4 .2 5.5 1.2M8 16c2.2-.2 4 .2 5.5 1.2m10.5-5.2c-2.2-.2-4 .2-5.5 1.2M24 16c-2.2-.2-4 .2-5.5 1.2"></path>
                </svg>
            </span>
            <span>e-Library</span>
        </div>
        <div class="nav-links">
            <a href="{{ route('home') }}" class="active">{{ __('Home') }}</a>
            <a href="#catalogue">{{ __('Browse') }}</a>
            @if(auth()->user()?->role === 'student')
                <a href="#about-library">ABOUT</a>
            @endif

            @auth
                @if(auth()->user()->role === 'student')
                    <a href="{{ route('my.loans') }}">{{ __('My Loans / Reservations') }}</a>
                    <a href="{{ route('favorites.index') }}">{{ __('My Favorites') }}</a>
                @elseif(auth()->user()->role === 'librarian')
                    <a href="{{ route('librarian.dashboard') }}">Circulation Desk</a>
                    <a href="{{ route('books.index') }}">Manage Books</a>
                @elseif(auth()->user()->role === 'library_head')
                    <a href="{{ route('librarian.dashboard') }}">Circulation Desk</a>
                    <a href="{{ route('books.index') }}">Manage Books</a>
                    <a href="{{ route('reports.index') }}">Reports</a>
                @elseif(auth()->user()->role === 'admin')
                    <a href="{{ route('books.index') }}">Manage Books</a>
                    <a href="{{ route('admin.users') }}">Manage Users</a>
                @endif

            @else
                <a href="{{ route('login') }}">{{ __('Login') }}</a>
            @endauth
            @include('partials.profile-link')
            @include('partials.language-switcher')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    <section class="library-hero" id="home-hero" aria-labelledby="hero-title">
        <div class="hero-content">
            <p class="hero-eyebrow">Explore • Learn • Grow</p>
            <h1 class="hero-title" id="hero-title">Find your next great read</h1>
            <p class="hero-copy">Discover books, digital resources, and new ideas from the library collection.</p>
        </div>
        <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 440 280" role="presentation">
                <defs>
                    <linearGradient id="book-left" x1="0" x2="1" y1="0" y2="1">
                        <stop offset="0" stop-color="#fff9df"></stop>
                        <stop offset="1" stop-color="#e9f4ff"></stop>
                    </linearGradient>
                    <linearGradient id="book-right" x1="0" x2="1" y1="0" y2="1">
                        <stop offset="0" stop-color="#fff"></stop>
                        <stop offset="1" stop-color="#d5e8ff"></stop>
                    </linearGradient>
                </defs>
                <circle cx="222" cy="138" r="119" fill="rgb(255 255 255 / 8%)"></circle>
                <path d="M51 65c52-17 106-10 168 25v139c-62-35-116-42-168-25z" fill="#103f70"></path>
                <path d="M389 65c-52-17-108-10-170 25v139c62-35 118-42 170-25z" fill="#0a315c"></path>
                <path d="M61 54c48-16 101-8 158 25v137c-57-33-110-41-158-25z" fill="url(#book-left)"></path>
                <path d="M379 54c-48-16-103-8-160 25v137c57-33 112-41 160-25z" fill="url(#book-right)"></path>
                <path d="M219 79v137" stroke="#a9c5e2" stroke-width="4"></path>
                <path d="M84 89c34-7 71 0 107 19M84 112c34-7 71 0 107 19M84 135c34-7 71 0 107 19M354 89c-34-7-73 0-109 19m109 4c-34-7-73 0-109 19m109 4c-34-7-73 0-109 19" fill="none" stroke="#a6bfd8" stroke-linecap="round" stroke-width="4"></path>
                <path d="M220 72c35-20 70-29 106-27" fill="none" stroke="#f4c443" stroke-linecap="round" stroke-width="7"></path>
                <circle cx="344" cy="43" r="9" fill="#f4c443"></circle>
            </svg>
        </div>
    </section>

    @unless($favoritesOnly)
        <section class="discovery-shelves" aria-label="{{ __('Book discovery') }}">
            <div class="discovery-shelf">
                <h2>{{ __('New Arrivals') }}</h2>
                @forelse($newBooks as $newBook)
                    <div class="discovery-book">
                        @if($newBook->cover_image)
                            <img src="{{ route('books.cover', $newBook) }}" alt="">
                        @endif
                        <a href="{{ route('books.show', $newBook) }}">{{ $newBook->title }}</a>
                    </div>
                @empty
                    <p>{{ __('No books found.') }}</p>
                @endforelse
            </div>
            <div class="discovery-shelf">
                <h2>{{ __('Popular Books') }}</h2>
                @forelse($popularBooks as $popularBook)
                    <div class="discovery-book">
                        @if($popularBook->cover_image)
                            <img src="{{ route('books.cover', $popularBook) }}" alt="">
                        @endif
                        <a href="{{ route('books.show', $popularBook) }}">{{ $popularBook->title }}</a>
                    </div>
                @empty
                    <p>{{ __('No books found.') }}</p>
                @endforelse
            </div>
        </section>
    @endunless

    <div class="container">
        <h2 class="section-heading" id="catalogue">{{ $favoritesOnly ? __('My Favorites') : __('Browse the collection') }}</h2>
        <form method="GET" action="{{ route('home') }}" class="hero-search" id="searchForm">
            <input type="search" name="search" value="{{ request('search') }}"
                placeholder="{{ __('Search by title, subject, author or ISBN...') }}" aria-label="{{ __('Search the library collection') }}">
            <select name="type" aria-label="Filter by resource type">
                <option value="">{{ __('All types') }}</option>
                <option value="book" @selected(request('type') == 'book')>{{ __('Books') }}</option>
                <option value="ebook" @selected(request('type') == 'ebook')>{{ __('Online eBooks') }}</option>
                <option value="journal" @selected(request('type') == 'journal')>{{ __('Journals') }}</option>
            </select>
            <select name="branch" aria-label="Filter by branch">
                <option value="">{{ __('All branches') }}</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" @selected(request('branch') == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <button type="submit">{{ __('Search') }}</button>
        </form>
        @if(session('success'))
            <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;">
        {{ session('success') }}</div> @endif
        @if(session('error'))
            <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
        {{ session('error') }}</div> @endif

        <table>
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Call no.') }}</th>
                    <th>ISBN-13</th>
                    <th>{{ __('Copies') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                    <tr data-book-url="{{ route('books.show', $book) }}" tabindex="0" role="link" aria-label="View details for {{ $book->title }}">
                        <td>
                            @if($book->cover_image)
                                <img src="{{ route('books.cover', $book) }}" alt="" width="40" height="54"
                                    style="float:left; object-fit:cover; margin-right:10px; border-radius:4px;">
                            @endif
                            <a href="{{ route('books.show', $book) }}" style="color:var(--text-body); text-decoration:none;"><strong>{{ $book->title }}</strong></a> <small>by {{ $book->author }}</small>
                            @if($book->has_digital) <span class="badge badge-digital">🌐 Online PDF</span> @endif
                        </td>
                            <td>{{ $book->call_number ?? __('N/A') }}</td>
                        <td>{{ $book->isbn_13 ?? '—' }}</td>
                        <td>{{ $book->copies->count() }}</td>
                        <td>
                            @if($book->availableCopies() > 0)
                                <span class="badge badge-available">Available</span>
                            @elseif($book->copies->count() > 0)
                                <span class="badge badge-onloan">On loan</span>
                            @else
                                <span class="badge badge-reserved">Online Only</span>
                            @endif
                        </td>
                        <td>
                            @if($book->has_digital)
                                @if($book->is_downloadable)
                                    <a href="{{ route('books.digital', ['book' => $book, 'download' => 1]) }}"
                                        style="color:#1e4b8f; font-weight:600;">Download PDF</a>
                                @else
                                    <a href="{{ route('books.digital', $book) }}" target="_blank"
                                        style="color:#1e4b8f; font-weight:600;">Read Online</a>
                                @endif
                            @endif
                            @auth
                                @if(auth()->user()->role === 'student' && $activeLoanBookIds->contains($book->id))
                                    <span>{{ __('Already borrowed') }}</span>
                                @elseif(auth()->user()->role === 'student' && $book->availableCopies() < 1)
                                        <form action="{{ route('books.reserve', $book) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit"
                                                style="background:#1e4b8f; color:#fff; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;">{{ __('Reserve') }}</button>
                                        </form>
                                @endif
                                @if(auth()->user()->role === 'student')
                                    <form action="{{ route('books.favorites.toggle', $book) }}" method="POST" style="display:inline;">
                                        @csrf
                                        <button class="favorite-button" type="submit">{{ in_array($book->id, $favoriteBookIds, true) ? __('Remove favorite') : __('Add to favorites') }}</button>
                                    </form>
                                @endif
                            @endauth
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;">{{ __('No books found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:15px;">{{ $books->links() }}</div>
    </div>

    @if(auth()->user()?->role === 'student')
        <section class="library-about" id="about-library" aria-labelledby="about-library-title">
            <div class="library-about-grid">
                <div>
                    <h2 id="about-library-title">ABOUT</h2>
                    <p>Our e-Library brings books and learning resources together in one place. Search the collection, check availability, reserve a book, and access digital titles offered by the library.</p>
                    <a href="#catalogue">Explore the collection</a>
                </div>
                <ul aria-label="Library services">
                    <li>Search books by title, author, subject, or ISBN.</li>
                    <li>Check copy availability and manage reservations.</li>
                    <li>Discover digital resources available to read or download.</li>
                </ul>
            </div>
        </section>
    @endif
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
    <script>
        document.querySelectorAll('tr[data-book-url]').forEach(row => {
            const openBook = () => window.location.assign(row.dataset.bookUrl);

            row.addEventListener('click', event => {
                if (!event.target.closest('a, button, form, input, select, label')) {
                    openBook();
                }
            });

            row.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openBook();
                }
            });
        });

        document.querySelectorAll('#searchForm select').forEach(el => {
            el.addEventListener('change', () => document.getElementById('searchForm').submit());
        });
    </script>
</body>

</html>