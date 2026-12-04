# Production HTTP 500: first five checks

1. **Logs:** correlate request ID and timestamp; inspect `tail -n 100 storage/logs/laravel.log` (or the configured log channel), `sudo tail -n 100 /var/log/nginx/error.log`, and `sudo journalctl -u php8.2-fpm -n 100 --no-pager` (adapt service name). Identify the actual exception before changing anything.
2. **Configuration:** verify `APP_ENV=production`, `APP_DEBUG=false`, existing `APP_KEY`, `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, credentials and required service configuration privately. Never regenerate an existing production APP_KEY casually; encrypted data may become unreadable.
3. **Caches/deployment:** inspect `php artisan about` privately and deployed release configuration. If stale cache is confirmed, use `php artisan config:clear` then `php artisan config:cache` as part of a controlled deployment. Check route cache and restart long-running workers as appropriate. Avoid blindly clearing shared production caches.
4. **Permissions:** inspect `ls -ld storage storage/logs bootstrap/cache` and `sudo -u www-data test -w storage/logs` (use actual worker account). Correct ownership/permissions using least privilege, never chmod 777.
5. **Dependencies/database:** run `php -v`, `php -m`, `composer check-platform-reqs`, `php artisan migrate:status`; compare CLI and PHP-FPM runtime versions and extensions. Verify connectivity and schema state. Apply reviewed migrations through deployment procedure with rollback/backups, not blindly.

Keep debug disabled, return generic unexpected-error responses, protect logs, redact passwords/tokens/personal data, and avoid sharing full stack traces or environment dumps. Verify with a smoke test and monitor error rate after the fix.
