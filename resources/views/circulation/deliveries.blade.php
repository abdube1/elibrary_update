<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Deliveries | e-Library</title>
    <style>
        body { margin: 0; padding: 24px; background: #f4f6f9; color: #333; font-family: 'Segoe UI', sans-serif; }
        .topbar, .panel { padding: 18px; border-radius: 8px; background: #fff; margin-bottom: 18px; }
        .topbar { display: flex; justify-content: space-between; background: #1e4b8f; color: #fff; }
        .topbar a { color: #fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #1e4b8f; color: #fff; }
    </style>
    @include('partials.responsive-assets')
</head>
<body>
    <header class="topbar">
        <strong>My Book Deliveries</strong>
        <nav><a href="{{ route('catalogue') }}">Home</a> <a href="{{ route('my.loans') }}">My Loans</a></nav>
    </header>
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if(session('error'))<p role="alert">{{ session('error') }}</p>@endif
    <main class="panel">
        <table>
            <thead><tr><th>Book</th><th>Address</th><th>Phone</th><th>Status</th><th>Requested</th></tr></thead>
            <tbody>
                @forelse($deliveries as $delivery)
                    <tr>
                        <td>{{ $delivery->book->title }}</td>
                        <td>{{ $delivery->campus }}, {{ $delivery->building_block }}, {{ $delivery->room_number }}
                            <a href="https://www.openstreetmap.org/?mlat={{ $delivery->latitude }}&mlon={{ $delivery->longitude }}#map=17/{{ $delivery->latitude }}/{{ $delivery->longitude }}" target="_blank" rel="noopener">View location</a>
                            @if($delivery->directions)<br>{{ $delivery->directions }}@endif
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
    </main>
    @include('partials.footer')
</body>
</html>