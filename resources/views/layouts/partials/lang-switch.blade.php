<span class="lang-switch">
  @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
    <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'active' : '' }}" hreflang="{{ $code }}">{{ strtoupper($code) }}</a>
  @endforeach
</span>
