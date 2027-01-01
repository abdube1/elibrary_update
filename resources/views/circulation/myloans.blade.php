<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>My Loans & Reservations</title>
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

        [data-theme="dark"] body {
            background: radial-gradient(ellipse at 18% 12%, rgba(84, 66, 176, .48), transparent 34%),
                radial-gradient(ellipse at 82% 48%, rgba(28, 117, 168, .35), transparent 36%),
                radial-gradient(ellipse at 86% 78%, rgba(165, 49, 126, .28), transparent 32%),
                #07080b;
            background-attachment: fixed;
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

        [data-theme="dark"] .panel {
            background: rgba(26, 27, 42, .84);
            border: 1px solid rgba(255, 255, 255, .08);
            backdrop-filter: blur(12px);
        }

        .empty-action {
            display: inline-block;
            margin-top: 8px;
            color: #8e9bff;
            font-weight: 600;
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
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <div class="topbar">
        <strong>📚 e-Library — My Account</strong>
        <div>
            <a href="{{ route('catalogue') }}">Home</a>
            <a href="{{ route('deliveries.mine') }}">My Deliveries</a>
            @include('partials.profile-link')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    <div class="panel">
        <h3>My Book Deliveries</h3>
        <table>
            <thead>
                <tr><th>Book</th><th>Address</th><th>Phone</th><th>Status</th><th>Requested</th></tr>
            </thead>
            <tbody>
                @forelse($deliveries as $delivery)
                    <tr>
                        <td>{{ $delivery->book->title }}</td>
                        <td>{{ $delivery->campus }}, {{ $delivery->building_block }}, {{ $delivery->room_number }}
                            <a href="https://www.openstreetmap.org/?mlat={{ $delivery->latitude }}&mlon={{ $delivery->longitude }}#map=17/{{ $delivery->latitude }}/{{ $delivery->longitude }}" target="_blank" rel="noopener">View location</a>
                        </td>
                        <td>{{ $delivery->phone_country_code }} {{ $delivery->phone }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($delivery->status)) }}</td>
                        <td>{{ $delivery->requested_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No deliveries requested.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>🔖 My Reservations</h3>
        @foreach($availabilityNotifications as $notification)
            <p role="status">{{ $notification->data['message'] ?? 'A reserved book is ready for processing.' }}</p>
        @endforeach
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Reserved on</th>
                    <th>Status</th>
                    <th>Availability</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reservations as $r)
                    <tr>
                        <td>
                            @if($r->book?->cover_image)
                                <img src="{{ route('books.cover', $r->book) }}" alt="" width="40" height="56" style="object-fit:cover; vertical-align:middle;">
                            @endif
                            {{ $r->book->title ?? 'Book no longer available' }}
                        </td>
                        <td>{{ $r->reserved_at }}</td>
                        <td>{{ ucfirst($r->status) }}@if($r->status === 'pending') ({{ ucfirst($r->review_status) }})@endif</td>
                        <td>
                            @if($r->copy && $r->copy->status === 'reserved')
                                Ready for processing
                            @elseif($r->book && $r->book->availableCopies() > 0)
                                Available
                            @else
                                Waiting for a copy
                            @endif
                        </td>
                        <td>
                            @if($r->status === 'pending')
                                <form method="POST" action="{{ route('reservations.cancel', $r) }}">
                                    @csrf
                                    <button type="submit">Cancel reservation</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <p>No reservations yet.</p>
                            <a class="empty-action" href="{{ route('catalogue') }}">Browse books to reserve</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>📚 My Loans and Borrowing History</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Barcode</th>
                    <th>Issue Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $l)
                    <tr>
                        <td>{{ $l->copy->book->title ?? 'N/A' }}</td>
                        <td>{{ $l->copy->barcode ?? '—' }}</td>
                        <td>{{ $l->issue_date->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $l->due_date }}</td>
                        <td>{{ $l->return_date?->format('Y-m-d H:i:s') ?? '—' }}</td>
                        <td>
                            {{ ucfirst($l->status) }}
                            @if($l->overdueDays() > 0)
                                (Overdue {{ $l->overdueDays() }} days)
                            @endif
                        </td>
                        <td>
                            @if($l->status === 'active')
                                @if($l->returnRequests->contains('status', 'pending'))
                                    Return pending
                                @else
                                    <a href="{{ route('books.show', $l->copy->book) }}">Open book</a>
                                    <form method="POST" action="{{ route('loans.return-requests.store', $l) }}">
                                        @csrf
                                        <button type="submit">Request Return</button>
                                    </form>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">No borrowing history yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>My Fines</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Recorded</th>
                </tr>
            </thead>
            <tbody>
                @forelse($fines as $fine)
                    <tr>
                        <td>{{ $fine->loan->copy->book->title ?? 'N/A' }}</td>
                        <td>ETB {{ number_format($fine->amount, 2) }}</td>
                        <td>{{ $fine->is_paid ? 'Paid' : 'Unpaid' }}</td>
                        <td>{{ $fine->created_at }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No fines have been recorded for your account.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>

</html>