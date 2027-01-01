<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <title>{{ $book->title }} | e-Library</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #fff;
            --text-body: #333;
            --text-primary: #1e4b8f;
            --border: #eee;
            --topbar: #1e4b8f;
        }

        [data-theme="dark"] {
            --bg-body: #121212;
            --bg-card: #1e1e2f;
            --text-body: #e0e0e0;
            --text-primary: #90caf9;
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
            background: linear-gradient(105deg, #063b78, #0878b6);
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
            font-size: 21px;
            font-weight: 700;
            letter-spacing: .02em;
            white-space: nowrap;
        }

        .brand-mark {
            display: inline-flex;
            width: 42px;
            height: 42px;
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

        .topbar nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px;
        }

        .topbar a {
            color: #fff;
            text-decoration: none;
            margin-left: 16px;
            font-size: 14px;
        }

        .topbar nav > a.active {
            border-bottom: 3px solid #f2b600;
            padding-bottom: 9px;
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

        .container {
            max-width: 1050px;
            margin: 30px auto;
            background: var(--bg-card);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.07);
        }

        .grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 28px;
        }

        .cover {
            background: #e8eef7;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 340px;
            font-size: 56px;
            color: #1e4b8f;
        }

        .cover img {
            width: 100%;
            height: 100%;
            border-radius: 10px;
            object-fit: cover;
        }

        [data-theme="dark"] .cover {
            background: #2a2a4a;
            color: #90caf9;
        }

        h1 {
            margin-top: 0;
            color: var(--text-primary);
        }

        .meta {
            margin: 8px 0;
            font-size: 15px;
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

        .actions {
            margin-top: 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-blue {
            background: #1e4b8f;
            color: #fff;
        }

        .btn-orange {
            background: #e6952e;
            color: #fff;
        }

        .btn-green {
            background: #157347;
            color: #fff;
        }

        .review-section { margin-top: 30px; padding-top: 22px; border-top: 1px solid var(--border); }
        .review-list { display: grid; gap: 12px; }
        .review-item { padding: 12px; border: 1px solid var(--border); border-radius: 6px; }
        .review-form { display: grid; max-width: 680px; gap: 10px; margin-top: 18px; }
        .review-form select, .review-form textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
        .delivery-form { display: grid; max-width: 760px; gap: 10px; margin-top: 20px; }
        .delivery-form input, .delivery-form textarea { padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
        #delivery-map { height: 320px; border: 1px solid var(--border); border-radius: 6px; }

        @media (max-width: 680px) {
            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar nav {
                justify-content: flex-start;
            }

            .topbar nav > a {
                margin-left: 0;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .cover {
                height: 240px;
            }

            .container {
                margin: 20px 12px;
                padding: 18px;
            }
        }
    </style>
    @include('partials.responsive-assets')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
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
        <nav aria-label="Main navigation">
            <a href="{{ route('home') }}" class="active">{{ __('Home') }}</a>
            <a href="{{ route('home') }}#catalogue">{{ __('Browse') }}</a>
            @auth
                @if(auth()->user()->role === 'student')
                    <a href="{{ route('my.loans') }}">{{ __('My Loans') }}</a>
                    <a href="{{ route('favorites.index') }}">{{ __('My Favorites') }}</a>
                @elseif(auth()->user()->role === 'librarian')
                    <a href="{{ route('librarian.dashboard') }}">Circulation Desk</a>
                @elseif(auth()->user()->role === 'library_head')
                    <a href="{{ route('reports.index') }}">Reports</a>
                @elseif(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.users') }}">Users</a>
                @endif
            @endauth
            @include('partials.profile-link')
            @include('partials.language-switcher')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </nav>
    </div>

    <div class="container">
        @if(session('success'))
            <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;">
        {{ session('success') }}</div> @endif
        @if(session('error'))
            <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
        {{ session('error') }}</div> @endif

        <div class="grid">
            <div class="cover">
                @if($book->cover_image)
                    <img src="{{ route('books.cover', $book) }}" alt="Cover of {{ $book->title }}">
                @else
                    📘
                @endif
            </div>
            <div>
                <h1>{{ $book->title }}</h1>
                <p class="meta"><strong>{{ __('Author:') }}</strong> {{ $book->author }}</p>
                <p class="meta"><strong>{{ __('Call Number:') }}</strong> {{ $book->call_number ?? __('N/A') }}</p>
                <p class="meta"><strong>ISBN-13:</strong> {{ $book->isbn_13 ?? 'N/A' }}</p>
                <p class="meta"><strong>Publisher:</strong> {{ $book->publisher ?? 'N/A' }}
                    ({{ $book->publication_year ?? 'N/A' }})</p>
                <p class="meta"><strong>{{ __('Category:') }}</strong> {{ $book->category->name ?? __('General') }}</p>
                <p class="meta"><strong>{{ __('Type:') }}</strong> {{ ucfirst($book->type) }}</p>
                <p class="meta"><strong>{{ __('Physical Copies:') }}</strong> {{ $book->copies->count() }} {{ __('total') }},
                    @if($book->availableCopies() > 0)
                        <span class="badge badge-available">{{ $book->availableCopies() }} {{ __('Available') }}</span>
                    @else
                        <span class="badge badge-onloan">{{ __('All On Loan') }}</span>
                    @endif
                </p>
                @if($book->description)
                    <p class="meta"><strong>{{ __('Description:') }}</strong> {{ $book->description }}</p>
                @endif

                <div class="actions">
                    @auth
                        @if(auth()->user()->role === 'student')
                            <form method="POST" action="{{ route('books.favorites.toggle', $book) }}">
                                @csrf
                                <button type="submit" class="btn btn-blue">{{ $isFavorite ? __('Remove favorite') : __('Add to favorites') }}</button>
                            </form>
                        @endif
                        @if($book->has_digital)
                            @if($book->is_downloadable)
                                <a href="{{ route('books.digital', ['book' => $book, 'download' => 1]) }}" class="btn btn-green">⬇️
                                    {{ __('Download Online Book') }}</a>
                            @else
                                <a href="{{ route('books.digital', $book) }}" target="_blank" class="btn btn-green">📖 Read
                                    {{ __('Read Online') }}</a>
                            @endif
                        @endif

                        @if(auth()->user()->role === 'student')
                            @if($hasActiveLoan)
                                <p class="meta">{{ __('You already have an active loan for this book.') }}</p>
                                @if($pendingReturnRequest)
                                    <p class="meta">Return request pending library receipt confirmation.</p>
                                @else
                                    <form method="POST" action="{{ route('loans.return-requests.store', $activeLoan) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-orange">Request return</button>
                                    </form>
                                @endif
                            @elseif($book->availableCopies() > 0)
                                <form method="POST" action="{{ route('books.borrow', $book) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-blue">📥 {{ __('Borrow Physical Book') }} (Pickup)</button>
                                </form>
                                <button id="delivery-form-open" class="btn btn-orange" type="button">📍 Request delivery</button>
                            @else
                                <form method="POST" action="{{ route('books.reserve', $book) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-orange">🔖 {{ __('Reserve Book (On Loan)') }}</button>
                                </form>
                            @endif
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-blue">{{ __('Login to Borrow / Read') }}</a>
                    @endauth
                </div>
                @auth
                    @if(auth()->user()->role === 'student' && $book->availableCopies() > 0 && ! $hasActiveLoan)
                        <form id="delivery-form" class="delivery-form" method="POST" action="{{ route('deliveries.store', $book) }}" hidden>
                            @csrf
                            <h2>Delivery address</h2>
                            <label for="delivery-campus">Campus</label>
                            <input id="delivery-campus" name="campus" maxlength="150" required>
                            <label for="delivery-building">Building or dormitory block</label>
                            <input id="delivery-building" name="building_block" maxlength="150" required>
                            <label for="delivery-room">Room or office number</label>
                            <input id="delivery-room" name="room_number" maxlength="80" required>
                            <label for="delivery-phone">Phone from profile</label>
                            @if(auth()->user()->phone)
                                <input id="delivery-phone" value="{{ trim((auth()->user()->phone_country_code ?? '') . ' ' . auth()->user()->phone) }}" readonly>
                                <input type="hidden" name="phone" value="{{ auth()->user()->phone }}">
                            @else
                                <p>Add a phone number to your profile before requesting delivery. <a href="{{ route('profile.edit') }}">Open profile</a></p>
                            @endif
                            <label for="delivery-directions">Extra directions (optional)</label>
                            <textarea id="delivery-directions" name="directions" rows="3" maxlength="1000"></textarea>
                            <input id="delivery-latitude" type="hidden" name="latitude" required>
                            <input id="delivery-longitude" type="hidden" name="longitude" required>
                            <button id="delivery-locate" class="btn btn-blue" type="button" @disabled(!auth()->user()->phone)>
                                <span aria-hidden="true">⌖</span> Use current location
                            </button>
                            <p id="delivery-map-status" role="status" aria-live="polite">Move the pin to set the delivery location.</p>
                            <div id="delivery-map" aria-label="Delivery location map"></div>
                            <button class="btn btn-orange" type="submit" @disabled(!auth()->user()->phone)>Submit delivery request</button>
                        </form>
                    @endif
                @endauth
            </div>
        </div>

        <section class="review-section" aria-labelledby="reviews-title">
            <h2 id="reviews-title">{{ __('Reviews and ratings') }}</h2>
            <p>{{ __('Average rating') }}: {{ $book->reviews_avg_rating ? number_format($book->reviews_avg_rating, 1) : __('No ratings yet') }} ({{ $book->reviews_count }})</p>
            <div class="review-list">
                @forelse($book->reviews as $review)
                    <article class="review-item">
                        <strong>{{ $review->user->name }}</strong>
                        <span>{{ $review->rating }}/5</span>
                        @if($review->review)
                            <p>{{ $review->review }}</p>
                        @endif
                    </article>
                @empty
                    <p>{{ __('No reviews yet.') }}</p>
                @endforelse
            </div>
            @auth
                @if(auth()->user()->role === 'student')
                    <form class="review-form" method="POST" action="{{ route('books.reviews.store', $book) }}">
                        @csrf
                        <label for="review-rating">{{ __('Your rating') }}</label>
                        <select id="review-rating" name="rating" required>
                            <option value="">{{ __('Choose a rating') }}</option>
                            @foreach(range(5, 1) as $rating)
                                <option value="{{ $rating }}" @selected(($myReview?->rating ?? old('rating')) == $rating)>{{ $rating }}/5</option>
                            @endforeach
                        </select>
                        <label for="review-text">{{ __('Your review') }}</label>
                        <textarea id="review-text" name="review" rows="4" maxlength="2000">{{ old('review', $myReview?->review) }}</textarea>
                        <button class="btn btn-blue" type="submit">{{ $myReview ? __('Update review') : __('Submit review') }}</button>
                    </form>
                    @if($myReview)
                        <form method="POST" action="{{ route('books.reviews.destroy', $book) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-orange" type="submit">{{ __('Delete my review') }}</button>
                        </form>
                    @endif
                @endif
            @endauth
        </section>
    </div>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const mapElement = document.getElementById('delivery-map');
            if (!mapElement || typeof L === 'undefined') {
                return;
            }

            const defaultLocation = [9.03, 38.74];
            const latitudeInput = document.getElementById('delivery-latitude');
            const longitudeInput = document.getElementById('delivery-longitude');
            const status = document.getElementById('delivery-map-status');
            const map = L.map(mapElement).setView(defaultLocation, 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            const marker = L.marker(defaultLocation, { draggable: true }).addTo(map);
            document.getElementById('delivery-form-open')?.addEventListener('click', () => {
                document.getElementById('delivery-form').hidden = false;
                document.getElementById('delivery-form').scrollIntoView({ behavior: 'smooth' });
                window.setTimeout(() => map.invalidateSize(), 120);
            });
            const saveCoordinates = (location) => {
                latitudeInput.value = location.lat.toFixed(7);
                longitudeInput.value = location.lng.toFixed(7);
            };

            saveCoordinates(marker.getLatLng());
            marker.on('dragend', () => saveCoordinates(marker.getLatLng()));
            map.on('click', (event) => {
                marker.setLatLng(event.latlng);
                saveCoordinates(event.latlng);
            });

            document.getElementById('delivery-locate')?.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    status.textContent = 'Geolocation is unavailable. Drag the pin to set your location.';
                    return;
                }

                status.textContent = 'Getting your current location…';
                navigator.geolocation.getCurrentPosition((position) => {
                    const location = [position.coords.latitude, position.coords.longitude];
                    map.setView(location, 17);
                    marker.setLatLng(location);
                    saveCoordinates(marker.getLatLng());
                    status.textContent = 'Location set. Drag the pin or tap the map to adjust it.';
                }, () => {
                    status.textContent = 'Location permission was denied or unavailable. Drag the pin or tap the map to set it manually.';
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        })();
    </script>
</body>

</html>