# Go-Live Checklist (Hotel Reservation)

## Infrastructure
- Enable HTTPS (SSL certificate) before public launch.
- Use strong MySQL password and non-root DB user.
- Keep XAMPP and PHP updated with latest stable patches.

## Security
- Change default admin/staff passwords immediately.
- Keep `display_errors` off in production PHP config.
- Backup database daily and store backups off-server.

## Application
- Import latest `database.sql` before launch.
- Verify booking, cancellation, and admin approval workflows.
- Verify room image upload permissions on `uploads/rooms`.

## Monitoring
- Review `audit_logs` regularly for suspicious activity.
- Monitor login lockouts from `login_attempts`.
- Prepare incident response contacts and escalation steps.

## Business Readiness
- Publish privacy policy and terms of service pages.
- Prepare support email/phone details in the UI.
- Test on mobile and desktop browsers before launch day.

