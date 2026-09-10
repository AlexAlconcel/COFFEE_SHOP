<?php
/**
 * Order status labels and badge CSS classes.
 * pending_payment = orange (awaiting payment)
 * pending = yellow (order received, awaiting processing)
 * processing = red (being prepared)
 * completed = green (delivered/done)
 * cancelled = muted red (cancelled)
 */
function order_status_badge_class($status) {
    switch (strtolower($status)) {
        case 'pending_payment':
            return 'status-badge status-pending-payment';
        case 'pending':
            return 'status-badge status-pending';
        case 'processing':
            return 'status-badge status-processing';
        case 'completed':
            return 'status-badge status-completed';
        case 'cancelled':
            return 'status-badge status-cancelled';
        default:
            return 'status-badge status-pending';
    }
}

function order_status_label($status) {
    if (strtolower($status) == 'pending_payment') {
        return 'Awaiting Payment';
    }
    return ucfirst(strtolower($status));
}
