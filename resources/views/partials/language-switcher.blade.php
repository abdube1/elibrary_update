<form method="POST" action="{{ route('language.update') }}" class="language-switcher">
    @csrf
    <select name="locale" aria-label="{{ __('Language') }}">
        <option value="en" @selected(app()->getLocale() === 'en')>English</option>
        <option value="am" @selected(app()->getLocale() === 'am')>አማርኛ</option>
        <option value="om" @selected(app()->getLocale() === 'om')>Afaan Oromoo</option>
    </select>
    <button type="submit">{{ __('Apply') }}</button>
</form>