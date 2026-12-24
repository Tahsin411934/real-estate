# Platform subscriptions

Only Main Super Admin can onboard projects, negotiate project-specific rates, record subscription payments, send due reminders, and reset Project Admin passwords.

- Location uses `projects.address`; Share Number uses the existing `total_land_shares` field. Existing fractional allocations retain their precision, and project edits cannot reduce shares below the allocated total.
- `free_demo_until` is inclusive in Asia/Dhaka. Subscription w.e.f. must be the next day. Paid plans begin monthly billing on that date. A free-only plan expires without automatic charges and requires an explicit paid-plan upgrade.
- Custom amounts are stored in subscription terms as integer paisa. The shared plan price and previous invoices never change. Changes to an active paid subscription take effect next cycle.
- Recording payment settles an individual monthly invoice, preserves its reference and actor, and removes it from outstanding totals. Unpaid paid subscriptions keep access unless manually suspended.
- Password reset hashes the new password, invalidates database sessions and reset tokens, rotates the remember token, and records an audit event without passwords.

## Due-payment SMS

Leave `SUBSCRIPTION_SMS_ENDPOINT`, `SUBSCRIPTION_SMS_TOKEN`, and `SUBSCRIPTION_SMS_SENDER` empty until a provider is chosen. No SMS is sent while these are missing.

The configured gateway or provider adapter must accept an HTTP POST with bearer authentication and JSON fields `recipient`, `sender`, and `message`. It must return a non-2xx status on rejection. A 2xx response is recorded as accepted by the gateway, not confirmed delivery. Requests are limited to one per project per minute; after a timeout, check gateway history before retrying. Never place provider credentials in source control.
