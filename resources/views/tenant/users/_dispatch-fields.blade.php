<div id="dispatch-fields" style="margin-top:18px">
  <div style="font:600 12px var(--font-body);color:var(--ink);margin-bottom:4px">Dispatch (technicians and team leads)</div>
  <div style="font:500 12px var(--font-body);color:var(--muted);margin-bottom:10px">Used to suggest the right technician for a request. Leave the home base empty if you do not want distance counted from home.</div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
    <div class="xf">
      <label for="home_base_lat">Home base latitude</label>
      <input type="text" inputmode="decimal" id="home_base_lat" name="home_base_lat" class="xin {{ $errors->has('home_base_lat') ? 'bad' : '' }}"
             value="{{ old('home_base_lat', $user->home_base_lat ?? '') }}" placeholder="e.g. 25.2048">
      @error('home_base_lat')<small class="er">{{ $message }}</small>@enderror
    </div>
    <div class="xf">
      <label for="home_base_lng">Home base longitude</label>
      <input type="text" inputmode="decimal" id="home_base_lng" name="home_base_lng" class="xin {{ $errors->has('home_base_lng') ? 'bad' : '' }}"
             value="{{ old('home_base_lng', $user->home_base_lng ?? '') }}" placeholder="e.g. 55.2708">
      @error('home_base_lng')<small class="er">{{ $message }}</small>@enderror
    </div>
    <div class="xf">
      <label for="daily_capacity_minutes">Daily capacity (minutes)</label>
      <input type="number" min="60" max="1440" id="daily_capacity_minutes" name="daily_capacity_minutes" class="xin {{ $errors->has('daily_capacity_minutes') ? 'bad' : '' }}"
             value="{{ old('daily_capacity_minutes', $user->daily_capacity_minutes ?? 480) }}">
      @error('daily_capacity_minutes')<small class="er">{{ $message }}</small>@enderror
    </div>
  </div>
</div>