<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Deliveries | e-Library</title>
    <style>
        body { margin: 0; padding: 24px; background: #f4f6f9; color: #333; font-family: 'Segoe UI', sans-serif; }
        .topbar, .panel { padding: 18px; border-radius: 8px; background: #fff; margin-bottom: 18px; }
        .topbar { display: flex; justify-content: space-between; background: #1e4b8f; color: #fff; }
        .topbar a { color: #fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #1e4b8f; color: #fff; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        button { padding: 8px 12px; border: 0; border-radius: 5px; background: #1e4b8f; color: #fff; cursor: pointer; }
        @media (max-width: 720px) { .panel { overflow-x: auto; } table { min-width: 720px; } }
    </style>
    @include('partials.responsive-assets')
</head>
<body>
    <header class="topbar">
        <strong>My Assigned Deliveries</strong>
        <nav><a href="{{ route('dashboard') }}">Dashboard</a> @include('partials.profile-link')</nav>
    </header>
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if(session('error'))<p role="alert">{{ session('error') }}</p>@endif
    <main class="panel">
        <table>
            <thead><tr><th>Book</th><th>Student</th><th>Address</th><th>Phone</th><th>Location</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($deliveries as $delivery)
                    <tr>
                        <td>{{ $delivery->book->title }} ({{ $delivery->copy->barcode }})</td>
                        <td>{{ $delivery->user->name }} ({{ $delivery->user->member_id }})</td>
                        <td>{{ $delivery->campus }}, {{ $delivery->building_block }}, {{ $delivery->room_number }}
                            @if($delivery->directions)<br>{{ $delivery->directions }}@endif
                        </td>
                        <td>{{ $delivery->phone_country_code }} {{ $delivery->phone }}</td>
                        <td><a href="https://www.openstreetmap.org/?mlat={{ $delivery->latitude }}&mlon={{ $delivery->longitude }}#map=17/{{ $delivery->latitude }}/{{ $delivery->longitude }}" target="_blank" rel="noopener">Open map</a></td>
                        <td>{{ str_replace('_', ' ', ucfirst($delivery->status)) }}</td>
                        <td>
                            @if($delivery->status === 'approved')
                                <form method="POST" action="{{ route('delivery-person.deliveries.status', $delivery) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="on_the_way">
                                    <button type="submit">Mark on the way</button>
                                </form>
                            @elseif($delivery->status === 'on_the_way')
                                <form method="POST" action="{{ route('delivery-person.deliveries.status', $delivery) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="delivered">
                                    <button type="submit">Confirm delivered</button>
                                </form>
                            @else
                                Complete
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No deliveries assigned.</td></tr>
                @endforelse
            </tbody>
        </table>
    </main>
    @include('partials.footer')
</body>
</html>