{{-- The issuer header, first page. Needs $i (name, legal_name, address lines, tax, email, phone, logo), $band, $modern. --}}
@if ($band) <div class="hdr-band"> @elseif ($modern) <div class="hdr-bar"> @else <div class="hdr-rule"> @endif
  <table class="hdr"><tr>
    <td>
      <div class="co">{{ $i['name'] }}</div>
      @if ($i['legal_name'])<div class="co-legal">{{ $i['legal_name'] }}</div>@endif
      @if ($i['address'])<div class="co-line">{{ implode(', ', $i['address']) }}</div>@endif
      @php $contactLine = array_filter([$i['tax'], $i['email'], $i['phone']]); @endphp
      @if ($contactLine)<div class="co-line">{{ implode('  ·  ', $contactLine) }}</div>@endif
    </td>
    @if ($i['logo'])
      <td class="logo logo-cell r"><img src="{{ $i['logo'] }}" alt=""></td>
    @endif
  </tr></table>
</div>

