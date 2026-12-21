# Course email schedule

The Laravel scheduler runs `courses:send-schedule-emails` every ten minutes. It uses India calendar dates and the current course dates and fee records. Each enrollment can receive each stage once.

- Longer courses below 50% paid receive an early reminder 22 days after the start, provided the midpoint has not arrived.
- Every course receives a midpoint update. Outstanding fees are included when applicable.
- Courses with a balance receive a final reminder seven days before the end.
- Dates and balances are recalculated on each run. Missing course dates or total fees cause the enrollment to be skipped. Completed and dropped courses are excluded.
- A unique database record prevents repeat sends. Failed or uncertain attempts are marked `review` for manual inspection. The scheduler allows one day of catch-up after a missed run.

## GoDaddy cPanel

From the Laravel project directory run `php artisan migrate --force` and `php artisan config:cache`. Confirm the Gmail API settings and `APP_URL` are configured for the live site.

In cPanel Cron Jobs, schedule the following command every minute, replacing the PHP and project paths with the ones for your hosting account.

```cron
* * * * * /usr/local/bin/php /home/ACCOUNT/path-to-laravel/artisan schedule:run >> /home/ACCOUNT/course-scheduler.log 2>&1
```

Use the same cron entry for the existing Laravel scheduler if one is already configured. Check `php artisan schedule:list` and `storage/logs/laravel.log` for configuration and delivery errors. The `course_email_deliveries` table records `sent`, `processing`, and `review` states. Review Gmail's Sent folder before manually retrying an uncertain attempt to avoid duplicate messages.
