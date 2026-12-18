@extends('layouts.admin')
@section('title', 'Overdue reminders')

@section('content')
@include('layouts._page_ui')

@php
  $fields = [
    'overdue_first_after_days' => ['First reminder', 'Days after the due date (0 to 30).', 0, 30],
    'overdue_repeat_days'      => ['Then every', 'Days between reminders (1 to 30).', 1, 30],
    'overdue_max_reminders'    => ['At most', 'Reminders for each invoice (1 to 10).', 1, 10],
  ];
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Overdue reminders</h1>
    <div class="xsub">When clients are reminded about invoices that are past their due date.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="rs-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save changes</span>
    </button>
  </div>
</div>

@if (session('success'))<div class="xok">{{ session('success') }}</div>@endif

<section class="xc" style="padding:14px 16px">
  <form method="POST" action="{{ route('admin.reminder-settings.update') }}" id="rs-form" class="xsf">
    @csrf @method('PUT')

    <div class="xfr">
      <label for="rs-on">Send overdue reminders<small>Turn all overdue reminders on or off.</small></label>
      <label class="xtg">
        <input type="checkbox" id="rs-on" name="overdue_reminders_enabled" value="1" @checked(old('overdue_reminders_enabled', $setting->overdue_reminders_enabled))>
        <i></i>
      </label>
    </div>

    @foreach ($fields as $name => [$label, $help, $min, $max])
      <div class="xfr">
        <label for="{{ $name }}">{{ $label }}<small>{{ $help }}</small></label>
        <input id="{{ $name }}" class="xin" type="number" name="{{ $name }}" min="{{ $min }}" max="{{ $max }}" value="{{ old($name, $setting->$name) }}">
        @error($name)<div class="xerr">{{ $message }}</div>@enderror
      </div>
    @endforeach
  </form>
</section>

<p class="xnoteg">
  Reminders go to the client contacts the invoice was sent to, and to every active Finance user.
  Clients get WhatsApp when your WhatsApp is live and the contact has agreed to it, otherwise email. Finance gets email.
  A change applies from the next day's run, which happens at 09:00 in your company's time zone.
</p>
@endsection
