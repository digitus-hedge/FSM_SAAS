@php
    $tone = ['pending' => 'mu', 'quoted' => 'blu', 'approved' => 'blu', 'assigned' => 'blu', 'in_progress' => 'amb', 'pending_review' => 'amb', 'awaiting_invoice' => 'amb', 'completed' => 'ok', 'cancelled' => 'mu',
             'sent' => 'amb', 'accepted' => 'ok', 'rejected' => 'mu', 'paid' => 'ok', 'overdue' => 'cor', 'partially_paid' => 'amb', 'void' => 'mu', 'active' => 'ok', 'expiring_soon' => 'amb'][$key] ?? 'mu';
@endphp
<span class="pill t-{{ $tone }}">{{ $label }}</span>
