<?php

/*
 | Notification events (C1 foundation). In-app and email only for now.
 | Placeholders in title/body use {name} and are filled from the values passed to notify().
 | Push and WhatsApp come later.
 */
return [
    'events' => [
        'sr.contract_choice_needed' => [
            'title' => 'Choose a contract for {sr_number}',
            'body'  => '{client}, {site}. {count} contracts match. Choose the one that applies.',
            'email' => true,
        ],
        'contract.cap_reached' => [
            'title' => 'Contract {contract_number} has reached its call cap',
            'body'  => '{client}. {used} of {max} calls used. {sr_number} needs your decision.',
            'email' => true,
        ],
        // Contracts spec D12 / D19 (CNT-14): sent when a contract renews by itself, in-app only
        'contract.renewed' => [
            'title' => 'Contract {contract_number} was renewed',
            'body'  => '{client}. The new contract {new_number} runs from {start} to {end}.',
            'email' => false,
        ],
        'contract.expiring' => [
            'title' => 'Contract {contract_number} ends in {days} days',
            'body'  => '{client}. It ends on {date}. Renew it or let it end.',
            'email' => true,
        ],
        // LED-05 (Currency and payments spec, section 7): the Finance email for each overdue reminder.
        'invoice.overdue' => [
            'title' => 'Reminder {n} sent for invoice {invoice_number}',
            'body'  => '{client}. {balance} unpaid, {days} days overdue. Reminder {n} of {max} was sent to {recipients}.',
            'email' => true,
        ],
        'qr.scan_request' => [
            'title' => '{technician} raised {sr_number} from a QR scan',
            'body'  => 'Asset {asset_code}: {request_title}',
            'email' => true,
        ],
        // Asset-QR-Reporting spec, section 10: a client reported a problem from an asset's QR label.
        'qr.client_report' => [
            'title' => '{client} reported a problem on {asset_name}: {sr_number}',
            'body'  => '{site}. Reported from the asset\'s QR code. Waiting for approval.',
            'email' => true,
        ],
        // Forms-Approvals-Batch spec, section 7.
        'sr.auto_approved' => [
            'title' => '{sr_number} was approved automatically',
            'body'  => 'Approved automatically ({mode}). {client}.',
            'email' => false,
        ],
        'sr.approval_needed' => [
            'title' => '{sr_number} needs your approval',
            'body'  => '{client}. {waiting_for} must approve it.',
            'email' => true,
        ],
        'sr.approval_rejected' => [
            'title' => '{sr_number} was not approved',
            'body'  => 'Reason: {reason}',
            'email' => true,
        ],
        // Preventive-Maintenance spec, section 7.
        'pm.generated' => [
            'title' => 'Maintenance request {sr_number} was created',
            'body'  => '{what} at {site}. Due {date}. {note}',
            'email' => true,
        ],
        'pm.overdue' => [
            'title' => 'Maintenance request {sr_number} is overdue',
            'body'  => '{site}. It was due on {date} and is not done.',
            'email' => true,
        ],
        // Multi-Trade-Vendors-Depot spec, section 7.
        'master.child_completed' => [
            'title' => '{sr_number}: a trade is complete',
            'body'  => '{trade} is done on the multi-trade job {master_number}.',
            'email' => false,
        ],
        'master.ready_to_invoice' => [
            'title' => 'Request {sr_number} is complete. Create the invoice.',
            'body'  => 'Every trade is done.',
            'email' => true,
        ],
        'vendor.assigned' => [
            'title' => 'You have a new job {sr_number} at {site} on {date}',
            'body'  => 'Open the job in the app.',
            'email' => true,
        ],
        'depot.received' => [
            'title' => '{sr_number}: we received {asset} at the workshop',
            'body'  => 'The equipment is at the workshop.',
            'email' => true,
        ],
        'depot.ready_for_return' => [
            'title' => '{sr_number}: {asset} is ready to collect',
            'body'  => 'The work is done and the equipment can go back.',
            'email' => true,
        ],
        // Reports-Summaries-Preferences spec D9, D13. sr.assigned and sla.breached are the two events a user cannot turn off.
        'summary.daily' => [
            'title' => 'Your daily summary for {date}',
            'body'  => '{summary}',
            'email' => true,
        ],
        'sr.assigned' => [
            'title' => 'You were assigned {sr_number}',
            'body'  => '{site}. {when}',
            'email' => true,
            'button' => 'Open the job',
        ],
        // Blueprint 9.2, sent by email while WhatsApp is paused (Services/Notifications/EventMessages): the technician's side of these events.
        'sr.cancelled' => [
            'title' => '{sr_number} was cancelled',
            'body'  => '{site}. This job is cancelled. {reason}',
            'email' => true,
            'button' => 'Open the job',
        ],
        'sr.eta_changed' => [
            'title' => 'New time for {sr_number}',
            'body'  => '{site}. {when}',
            'email' => true,
            'button' => 'Open the job',
        ],
        'sr.reassigned' => [
            'title' => '{headline}',
            'body'  => '{site}. {detail}',
            'email' => true,
            'button' => 'Open the job',
        ],
        'sr.rework' => [
            'title' => '{sr_number} needs rework',
            'body'  => '{site}. QC sent it back. {reason}',
            'email' => true,
            'button' => 'Open the job',
        ],
        'field.geofence_override_decided' => [
            'title' => 'Your location override for {sr_number} was {decision}',
            'body'  => '{note}',
            'email' => true,
            'button' => 'Open the job',
        ],
        // Blueprint 9.2 (feedback.received): the Operations Manager, in-app; Urgent for 1 or 2 stars or a score of 0 to 6 (Services/Feedback/FeedbackLinks)
        'feedback.received' => [
            'title' => '{urgent}Feedback on {sr_number}: {stars} stars, score {score}',
            'body'  => '{client}. Open the request to read the comment.',
            'email' => false,
        ],
        // Blueprint 9.2 (impersonation.started): every Company Admin, in-app and by email, Urgent (Services/Platform/Impersonation)
        'impersonation.started' => [
            'title' => 'Urgent: Aiywah support signed in to your company',
            'body'  => '{who} started a support session as {as_user} for {minutes} minutes. Reason: {reason}',
            'email' => true,
        ],
        // Blueprint 9.2 and decision 42: the Company Admin, in-app and by email, once at 80 and once at 100 percent of a plan limit for each month
        // (Services/Usage/PlanLimitWarnings, called by usage:refresh)
        'plan.limit_warning' => [
            'title' => '{headline}',
            'body'  => '{used} of {limit} {unit} used in {period}. {advice}',
            'email' => true,
        ],
        // fired by `sla:check` (Services/Sla/SlaMonitor), once for each request and target
        'sla.warning' => [
            'title' => '{sr_number} used {percent}% of its {kind} time',
            'body'  => '{client}. The {kind} target is due {due}.',
            'email' => true,
        ],
        'sla.breached' => [
            'title' => '{sr_number} missed its SLA',
            'body'  => '{client}. The {kind} time was missed.',
            'email' => true,
        ],
        'batch.unsafe_asset' => [
            'title' => '{sr_number}: {count} asset(s) failed as unsafe',
            'body'  => 'The technician marked assets as failed (unsafe) in this batch.',
            'email' => true,
        ],
    ],
];
