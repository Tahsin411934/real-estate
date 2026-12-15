# Real estate deployment

Push main to Tahsin411934/real-estate to run tests, build production assets and deploy to EC2.
GitHub Actions requires repository secrets EC2_HOST, EC2_USERNAME and EC2_SSH_KEY.
deploy/known_hosts pins the previously trusted public SSH host keys. Never commit the PEM key.

The application uses PHP 8.5 and MySQL on the current server. Frontend assets use Node 22 in CI.
Nginx serves http://56.10.84.112:8081 from /var/www/real-estate/current/public.
Allow inbound TCP 8081 in the EC2 security group.

Server layout:

- releases/ contains versioned application code and dependencies.
- current points to the active release.
- shared/.env contains production configuration and is never uploaded by CI.
- shared/storage/ retains images, logs, sessions and compiled views.
- shared/backups/ contains private SQL snapshots created before migrations.
- incoming/ temporarily receives the release archive.

The initial database and uploaded files were copied from the local application.
Future deployments never copy the local database. They run the application's migrations.
The initial admin is superadmin@gmail.com; the password is supplied separately.
Do not run db:seed automatically in production.

Deployment takes a database snapshot, uses maintenance mode while migrating, caches configuration,
switches the release symlink and checks both /up and the homepage. A failure after switching
restores the previous code when available. Database migrations are not automatically undone.
Keep migrations backward compatible and review backups before manually restoring any data.

Old releases and backups are retained. Monitor disk space and remove obsolete copies deliberately.
Use a domain with HTTPS when replacing the temporary HTTP IP address.
