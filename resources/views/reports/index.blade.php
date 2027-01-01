<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Library Reports</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #fff;
            --text-body: #333;
            --topbar: #1e4b8f;
        }

        [data-theme="dark"] {
            --bg-body: #121212;
            --bg-card: #1e1e2f;
            --text-body: #e0e0e0;
            --topbar: #0f3460;
        }

        body {
            background: var(--bg-body);
            color: var(--text-body);
            font-family: 'Segoe UI', sans-serif;
            padding: 24px;
            margin: 0;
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

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .card {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-left: 5px solid #1e4b8f;
        }

        .card h4 {
            margin: 0;
            color: #777;
            font-size: 13px;
            text-transform: uppercase;
        }

        .card p {
            margin: 8px 0 0;
            font-size: 26px;
            font-weight: 700;
            color: #1e4b8f;
        }

        @media print {
            body { padding: 0; background: #fff; color: #000; }
            .topbar, .report-export-controls, body > footer, button { display: none !important; }
            .grid { grid-template-columns: repeat(3, 1fr); gap: 8px; }
            .card { break-inside: avoid; border: 1px solid #bbb; box-shadow: none; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; }
        }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <div class="topbar">
        <strong>📊 Library Reports</strong>
        <div>
            <a href="{{ route('catalogue') }}">Home</a>
            <a href="{{ route('dashboard') }}">Dashboard</a>
            @include('partials.profile-link')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    <form class="report-export-controls" method="GET" action="{{ route('reports.index') }}" style="background:var(--bg-card); border-radius:8px; padding:16px; margin-bottom:18px;">
        <label>Loans from <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label>to <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        <button type="submit">Apply filters</button>
        <a href="{{ route('reports.index', array_merge($filters, ['export' => 'loans'])) }}">Export loans CSV (Excel-compatible)</a>
        <a href="{{ route('reports.index', array_merge($filters, ['export' => 'fines'])) }}">Export fines CSV (Excel-compatible)</a>
        <a href="{{ route('reports.index', array_merge($filters, ['export' => 'reservations'])) }}">Export reservations CSV (Excel-compatible)</a>
        <button type="button" class="report-print-button" onclick="window.print()">Print / Save as PDF</button>
    </form>

    <div class="grid">
        <div class="card">
            <h4>Total Titles</h4>
            <p>{{ $totalBooks }}</p>
        </div>
        <div class="card">
            <h4>Physical Copies</h4>
            <p>{{ $totalPhysicalCopies }}</p>
        </div>
        <div class="card">
            <h4>Available Copies</h4>
            <p style="color:#157347;">{{ $availableCopies }}</p>
        </div>
        <div class="card">
            <h4>On Loan</h4>
            <p style="color:#1d4ed8;">{{ $borrowedCopies }}</p>
        </div>
        <div class="card">
            <h4>Returned Loans</h4>
            <p>{{ $returnedLoans }}</p>
        </div>
        <div class="card">
            <h4>Overdue Loans</h4>
            <p style="color:#b91c1c;">{{ $overdueLoans }}</p>
        </div>
        <div class="card">
            <h4>Pending Reservations</h4>
            <p>{{ $pendingReservations }}</p>
        </div>
        <div class="card">
            <h4>Members</h4>
            <p>{{ $totalMembers }}</p>
        </div>
        <div class="card">
            <h4>Fines Collected</h4>
            <p>ETB {{ number_format($totalFinesCollected, 2) }}</p>
        </div>
        <div class="card">
            <h4>Fines Pending</h4>
            <p style="color:#d97706;">ETB {{ number_format($totalFinesPending, 2) }}</p>
        </div>
        <div class="card">
            <h4>eBook Views</h4>
            <p>{{ $digitalViews }}</p>
        </div>
        <div class="card">
            <h4>eBook Downloads</h4>
            <p>{{ $digitalDownloads }}</p>
        </div>
    </div>
    <div class="card" style="margin-top:18px;">
        <h3>Most Borrowed Books</h3>
        <table>
            <thead><tr><th>Book</th><th>Borrow count</th></tr></thead>
            <tbody>
                @forelse($topBooks as $book)
                    <tr><td>{{ $book->title }}</td><td>{{ $book->borrow_count }}</td></tr>
                @empty
                    <tr><td colspan="2">No loans match this period.</td></tr>
                @endforelse
            </tbody>
        </table>
        <h3>Monthly Borrowing</h3>
        <table>
            <thead><tr><th>Month</th><th>Loans</th></tr></thead>
            <tbody>
                @forelse($monthlyLoans as $month => $count)
                    <tr><td>{{ $month }}</td><td>{{ $count }}</td></tr>
                @empty
                    <tr><td colspan="2">No loans match this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card" style="margin-top:18px;">
        <h3>Fine Report</h3>
        <table>
            <thead><tr><th>Member</th><th>Book</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($fines as $fine)
                    <tr><td>{{ $fine->user->name }}</td><td>{{ $fine->loan->copy->book->title ?? 'N/A' }}</td><td>ETB {{ number_format($fine->amount, 2) }}</td><td>{{ $fine->is_paid ? 'Paid' : 'Unpaid' }}</td></tr>
                @empty
                    <tr><td colspan="4">No fines recorded for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card" style="margin-top:18px;">
        <h3>Librarian Activity</h3>
        <table>
            <thead><tr><th>Date</th><th>Librarian</th><th>Action</th><th>Record</th></tr></thead>
            <tbody>
                @forelse($librarianActivity as $activity)
                    <tr>
                        <td>{{ $activity->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $activity->actor?->name ?? 'Deleted account' }}</td>
                        <td>{{ $activity->action }}</td>
                        <td>{{ $activity->subject_type ?? '—' }}{{ $activity->subject_id ? ' #'.$activity->subject_id : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No librarian activity recorded for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>

</html>