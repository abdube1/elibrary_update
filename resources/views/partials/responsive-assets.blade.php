<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="{{ asset('responsive.css') }}">
<link rel="stylesheet" href="{{ asset('theme.css') }}">
<script src="{{ asset('ui.js') }}" defer></script>
@if($pageBackgroundUrl ?? false)
	<style>
		body:not(.auth-page) {
			background-image: linear-gradient(rgb(244 246 249 / 78%), rgb(244 246 249 / 82%)), url("{{ $pageBackgroundUrl }}") !important;
			background-size: cover !important;
			background-position: center !important;
			background-attachment: fixed !important;
		}

		[data-theme="dark"] body:not(.auth-page) {
			background-image: linear-gradient(rgb(18 18 18 / 72%), rgb(18 18 18 / 78%)), url("{{ $pageBackgroundUrl }}") !important;
		}
	</style>
@endif
