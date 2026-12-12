# TeamBoard

TeamBoard is a database-backed internal company portal for employee information, announcements, shared documents, events, and practical staff workflows. It is built with Laravel's standard MVC architecture and server-rendered Blade pages.

## Technology

- PHP 8.5 and Laravel 13
- SQLite and Eloquent ORM
- Blade templates
- Bootstrap 5, Vite, and small custom CSS/JavaScript

## Local installation

1. Install PHP 8.5 with the SQLite extension, Composer, and Node.js.
2. From the project directory, install dependencies:

   ```powershell
   composer install
   npm install
   ```

3. Create a local environment file and application key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Set private development-only credentials in `.env` before seeding. Both passwords must be at least 12 characters:

   ```dotenv
   TEAMBOARD_ADMIN_EMAIL=admin@teamboard.test
   TEAMBOARD_ADMIN_PASSWORD=choose-a-private-admin-password
   TEAMBOARD_DEMO_PASSWORD=choose-a-private-demo-password
   ```

   Do not commit `.env` or use these demo accounts in a production environment.

5. Create or update the SQLite schema and seed the administrator and local demo organisation:

   ```powershell
   php artisan migrate --seed
   ```

   Laravel uses `database/database.sqlite` by default. If it does not exist in a fresh checkout, create an empty file there before migrating.

6. Build frontend assets and start the local server:

   ```powershell
   npm run build
   php artisan serve
   ```

7. Open `http://127.0.0.1:8000/login`.

The administrator seeder creates the configured account if it does not exist and does not reset an existing password. In `local` and `testing`, the database seeder also creates fictional organisation data and five additional System Administrator accounts. New administrator accounts use `TEAMBOARD_ADMIN_PASSWORD`; existing passwords are never reset, and a conflicting non-administrator account stops the seeder with an error. It requires `TEAMBOARD_DEMO_PASSWORD`, is repeatable, and is blocked outside those environments.

To re-run only the development organisation seeder:

```powershell
php artisan db:seed --class=DemoOrganisationSeeder
```

### Development sign-in accounts

All seeded demo users share the password set in `TEAMBOARD_DEMO_PASSWORD`. The system administrator uses the email set in `TEAMBOARD_ADMIN_EMAIL` and the password set in `TEAMBOARD_ADMIN_PASSWORD`.

| Role | Demo account email |
| --- | --- |
| System Administrator | `admin@teamboard.test` (or `TEAMBOARD_ADMIN_EMAIL`), `vuyof.bless@teamboard.demo`, `cho.blaise@teamboard.demo`, `anye.wencelaus@teamboard.demo`, `chung.collins@teamboard.demo`, `ankain.lesly@teamboard.demo` |
| HR Manager | `priya.shah@teamboard.demo`, `elliot.chen@teamboard.demo` |
| Department Manager | `riley.hart@teamboard.demo`, `priya.shah@teamboard.demo`, `sofia.alvarez@teamboard.demo`, `malik.thompson@teamboard.demo`, `hana.okafor@teamboard.demo`, `noah.bennett@teamboard.demo`, `grace.liu@teamboard.demo` |
| Communications Editor | `amara.wells@teamboard.demo` |
| Document Manager | `jonas.fischer@teamboard.demo` |
| Employee | `avery.cole@teamboard.demo` |

The five additional System Administrator accounts use the password configured in `TEAMBOARD_ADMIN_PASSWORD` when they are first created. Priya Shah has both HR Manager and Department Manager roles. The fictional organisation contains seven departments, ten managers/specialists, thirty ordinary employee accounts, reporting relationships, and one inactive employee. Locally generated, non-photorealistic SVG avatars are stored on private storage for 30 active demo employees and all system administrators; seeded administrators have complete profile details, and existing uploaded profile photos are preserved. Seeded announcements, events, documents, notifications, acknowledgements, requests, checklists, polls, recognition, and activity records use fictional content.

## Roles and access

| Role | Main capabilities |
| --- | --- |
| System Administrator | Manage accounts and role assignments, all departments and company content, and system activity. |
| HR Manager | Manage employee records and departments, and create and oversee onboarding/offboarding checklists. |
| Department Manager | View and update team details and reporting lines in their own department. The Information Technology department manager can also manage the support queue. |
| Communications Editor | Create and manage announcements and events, publish polls, and review acknowledgement completion. |
| Document Manager | Upload, update, and archive shared documents and manage knowledge-centre content. Department document visibility is still enforced for regular browsing and downloads. |
| Employee | Browse permitted company information, RSVP to events, acknowledge notices, submit and follow support requests, complete assigned checklist tasks, vote in polls, and share recognition. |

Users can hold multiple roles. Permissions are enforced on the server through Laravel Gates and scoped queries, not just by hiding navigation links. Public registration is disabled.

## Application modules

- **Authentication and accounts:** login/logout, role-based access, active/inactive accounts, administrator-managed accounts, self-service profile details and private photo uploads, and password changes.
- **Employee directory:** search, department/job-title filters, profile pages, contact links, profile photographs or initials, pagination, and account deactivation.
- **Departments and organisation chart:** department details and members, department leadership, employee reporting relationships, and linked employee profiles.
- **Announcements:** drafts and published updates, categories, publication/expiry dates, pinned notices, search, acknowledgement requirements, completion progress, and notifications.
- **Documents and knowledge centre:** private file uploads, categories, department/company visibility, authenticated downloads, archiving, search, and knowledge-centre browsing.
- **Events and calendar:** event management, list/calendar browsing, details, and employee RSVPs.
- **Global search:** categorised search across employees, departments, announcements, documents, and events, respecting visibility permissions.
- **Notifications:** database-backed unread count and dropdown, notification history, mark-one/mark-all-as-read, and safe internal navigation.
- **Messages:** private direct conversations and named group chats, member-only message access, unread indicators, new-message notifications, and lightweight polling for updates.
- **Onboarding/offboarding:** HR-managed checklists, assigned tasks, due dates, and employee task completion.
- **Support requests:** employee-submitted tickets, categories, priorities, assignment, comments, resolution summaries, and status history.
- **Polls and recognition:** communications-managed polls with one vote per employee, and company- or department-visible appreciation posts.
- **Dashboard:** database-backed role-aware summaries, recent announcements/documents/events, employee highlights, support tasks, checklist progress, and acknowledgement status.
- **Activity log:** selected account, employee, department, announcement, event, document, support, onboarding, acknowledgement, and RSVP actions. Passwords and file contents are not logged.

## Application structure

- `app/Http/Controllers` — request handling for application modules
- `app/Models` — Eloquent models and relationships
- `app/Notifications` — database-backed internal notifications
- `app/Providers/AppServiceProvider.php` — application Gates and shared view data
- `app/Services` — shared activity recording
- `database/migrations` — additive schema changes
- `database/seeders` — administrator and fictional local demonstration data
- `resources/views` — Blade pages and shared layout
- `resources/css` and `resources/js` — Bootstrap styling and frontend entry point
- `routes/web.php` — application routes and authorization middleware

## Validation and tests

Run the automated feature and unit tests:

```powershell
php artisan test
```

Format PHP code and build the frontend bundle:

```powershell
vendor\bin\pint
npm run build
```

Inspect registered routes with `php artisan route:list`.

## Known limitations

- Password-reset emails and external email delivery are not configured. Employees can change their password after signing in; administrators set an initial password when creating an account.
- The application uses local SQLite and private local file storage by default. Production deployment should configure backups, HTTPS, private managed storage, and an operational mail provider.
- Events do not support recurring schedules, external calendar synchronization, or attendance check-in.
- Support requests are a lightweight internal workflow; there are no service-level timers or external help-desk integrations.
- Polls support one vote per user and simple results; survey branching and advanced analytics are not included.
- Notifications are in-app only. Email, push, and automatic scheduled reminders are not configured.
- Chat updates use authenticated polling rather than WebSockets. Messages cannot currently be edited or deleted, and group membership is fixed after a group is created.
- The activity log is intentionally concise and does not currently have retention or export controls.
