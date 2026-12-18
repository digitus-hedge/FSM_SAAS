{{-- Six code boxes that fill one hidden field "code" (public/js/auth.js). Paste a whole code into any box and every box fills. --}}
<div class="xcodes za-codes" data-au-code>
    @for ($i = 1; $i <= 6; $i++)
        <input type="text" data-au-digit inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" aria-label="Digit {{ $i }}" @if ($i === 1) autofocus @endif>
    @endfor
    <input type="hidden" name="code">
</div>
<noscript><div class="xf za-fl"><label for="code-plain">6-digit code</label><input class="xin" id="code-plain" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required></div></noscript>
