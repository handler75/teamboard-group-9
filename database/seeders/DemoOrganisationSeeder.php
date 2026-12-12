<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AnnouncementAcknowledgement;
use App\Models\Department;
use App\Models\Document;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\OnboardingCase;
use App\Models\OnboardingTask;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\RecognitionPost;
use App\Models\Role;
use App\Models\SupportRequest;
use App\Models\SupportRequestComment;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use App\Notifications\InternalUpdate;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoOrganisationSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo organisation data can only be seeded in local or testing environments.');
        }

        $password = config('teamboard.demo.password');
        if (! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException('Set TEAMBOARD_DEMO_PASSWORD to at least 12 characters in a local environment before seeding demo accounts.');
        }

        $admin = User::query()->where('email', config('teamboard.admin.email'))->firstOrFail();
        $this->seedAdditionalAdministrators();
        $departments = $this->seedDepartments();
        $this->completeAdministratorProfiles($departments['Administration']);
        $managers = $this->seedManagers($departments, $password);
        $this->seedEmployees($departments, $managers, $password);
        $this->seedDemoAvatars();
        $employees = User::employees()->where('email', 'like', '%@teamboard.demo')->orderBy('id')->get();

        $announcements = $this->seedAnnouncements($admin);
        $events = $this->seedEvents($admin, $employees);
        $documents = $this->seedDocuments($admin, $departments);
        $this->seedOnboarding($admin, $employees);
        $this->seedSupportRequests($admin, $employees, $managers);
        $this->seedPolls($admin, $employees);
        $this->seedRecognition($employees);
        $this->seedAcknowledgements($announcements, $employees);
        $this->seedNotifications($announcements, $events, $documents, $employees);
        $this->seedActivity($admin, $departments, $announcements, $events, $documents, $employees);
    }

    private function seedAdditionalAdministrators(): void
    {
        $password = config('teamboard.admin.password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set TEAMBOARD_ADMIN_PASSWORD to at least 12 characters before seeding administrator accounts.');
        }

        $people = [
            ['Vuyof Bless', 'vuyof.bless@teamboard.demo'],
            ['Cho Blaise', 'cho.blaise@teamboard.demo'],
            ['Anye Wencelaus', 'anye.wencelaus@teamboard.demo'],
            ['Chung Collins', 'chung.collins@teamboard.demo'],
            ['Ankain Lesly', 'ankain.lesly@teamboard.demo'],
        ];

        foreach ($people as [$name, $email]) {
            $admin = User::query()->firstOrNew(['email' => $email]);
            $isNew = ! $admin->exists;

            if (! $isNew && ! $admin->isAdmin()) {
                throw new RuntimeException("The requested administrator email {$email} already belongs to a non-administrator account.");
            }

            $admin->fill([
                'name' => $name,
                'role' => User::ROLE_ADMIN,
            ]);

            if ($isNew) {
                $admin->password = $password;
            }

            $admin->save();
            $systemAdministratorRoleId = Role::query()->where('slug', 'system-administrator')->value('id');
            if ($systemAdministratorRoleId === null) {
                throw new RuntimeException('The system-administrator role is missing from the database.');
            }

            $admin->roles()->syncWithoutDetaching([$systemAdministratorRoleId]);

            if ($isNew) {
                $this->recordActivity('account.created', $admin, "Created demo administrator account for {$admin->name}.");
            }
        }
    }

    private function completeAdministratorProfiles(Department $administration): void
    {
        foreach ($this->administratorAccounts() as $administrator) {
            $updates = [];

            if (blank($administrator->department_id)) {
                $updates['department_id'] = $administration->id;
            }

            if (blank($administrator->job_title)) {
                $updates['job_title'] = 'System Administrator';
            }

            if (blank($administrator->phone)) {
                $updates['phone'] = '+1 555-'.str_pad((string) (2000 + $administrator->id), 4, '0', STR_PAD_LEFT);
            }

            if (blank($administrator->bio)) {
                $updates['bio'] = 'Responsible for maintaining the TeamBoard company intranet.';
            }

            if ($updates !== []) {
                $administrator->update($updates);
            }
        }
    }

    private function seedDemoAvatars(): void
    {
        $users = User::employees()
            ->where('email', 'like', '%@teamboard.demo')
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(30)
            ->get();
        $users = $users->concat($this->administratorAccounts())->unique('id')->values();

        foreach ($users as $user) {
            if (filled($user->photo_path)
                && ! str_starts_with($user->photo_path, 'demo/avatars/')
                && Storage::disk('private')->exists($user->photo_path)) {
                continue;
            }

            $path = "demo/avatars/{$user->id}.svg";
            if (! Storage::disk('private')->put($path, $this->demoAvatarSvg($user->id))) {
                throw new RuntimeException("Unable to save the demo avatar for user {$user->id}.");
            }

            $user->update(['photo_path' => $path]);
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function administratorAccounts(): Collection
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->orWhereHas('roles', fn ($query) => $query->where('slug', 'system-administrator'))
            ->get();
    }

    private function demoAvatarSvg(int $userId): string
    {
        $palettes = [
            ['#e7efff', '#9c654b', '#302c43', '#496fc2'],
            ['#e3f5ef', '#6f4939', '#241e24', '#338c78'],
            ['#fff0dd', '#c8875e', '#3d302a', '#b86d3f'],
            ['#eee9ff', '#80533f', '#292437', '#7160b2'],
            ['#e6f4f7', '#d39a72', '#654834', '#43889a'],
            ['#f8e8ed', '#9c674f', '#31252b', '#b65d78'],
            ['#eaf0e4', '#b87951', '#493327', '#718a57'],
            ['#ecebff', '#684936', '#201f34', '#5556a8'],
        ];
        [$background, $skin, $hair, $shirt] = $palettes[$userId % count($palettes)];

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">
              <rect width="240" height="240" rx="72" fill="{$background}"/>
              <circle cx="191" cy="48" r="31" fill="#ffffff" opacity=".38"/>
              <path d="M26 240c8-48 41-74 94-74s86 26 94 74" fill="{$shirt}"/>
              <path d="M93 151h54v36c-16 17-38 17-54 0z" fill="{$skin}"/>
              <ellipse cx="120" cy="105" rx="49" ry="59" fill="{$skin}"/>
              <path d="M70 105c-5-49 20-76 54-76 39 0 60 28 47 79-8-7-13-19-15-34-18 17-46 25-84 23z" fill="{$hair}"/>
              <path d="M91 111c5-4 11-4 16 0M133 111c5-4 11-4 16 0" fill="none" stroke="{$hair}" stroke-linecap="round" stroke-width="4"/>
              <circle cx="100" cy="122" r="3" fill="#2f2930"/>
              <circle cx="140" cy="122" r="3" fill="#2f2930"/>
              <path d="M108 143c8 7 16 7 24 0" fill="none" stroke="#8c4d4a" stroke-linecap="round" stroke-width="3"/>
            </svg>
            SVG;
    }

    /**
     * @return array<string, Department>
     */
    private function seedDepartments(): array
    {
        $descriptions = [
            'Administration' => 'Office coordination, governance, and company operations.',
            'Human Resources' => 'People support, hiring, employee development, and workplace policies.',
            'Information Technology' => 'Workplace technology, systems, and information security.',
            'Finance and Accounting' => 'Financial planning, accounting, and purchasing support.',
            'Operations' => 'Service delivery, facilities, and operational improvement.',
            'Communications' => 'Internal communications, brand, and company events.',
            'Customer Support' => 'Customer care, service quality, and support operations.',
        ];
        $departments = [];

        foreach ($descriptions as $name => $description) {
            $departments[$name] = Department::query()->updateOrCreate(['name' => $name], ['description' => $description]);
        }

        return $departments;
    }

    /**
     * @param  array<string, Department>  $departments
     * @return array<string, User>
     */
    private function seedManagers(array $departments, string $password): array
    {
        $managers = [];
        $people = [
            ['Riley Hart', 'Administration Manager', 'Administration', [User::ROLE_DEPARTMENT_MANAGER]],
            ['Priya Shah', 'Head of People and Culture', 'Human Resources', [User::ROLE_HR_MANAGER, User::ROLE_DEPARTMENT_MANAGER]],
            ['Sofia Alvarez', 'IT Service Manager', 'Information Technology', [User::ROLE_DEPARTMENT_MANAGER]],
            ['Malik Thompson', 'Finance Manager', 'Finance and Accounting', [User::ROLE_DEPARTMENT_MANAGER]],
            ['Hana Okafor', 'Operations Manager', 'Operations', [User::ROLE_DEPARTMENT_MANAGER]],
            ['Noah Bennett', 'Communications Manager', 'Communications', [User::ROLE_DEPARTMENT_MANAGER]],
            ['Grace Liu', 'Customer Support Manager', 'Customer Support', [User::ROLE_DEPARTMENT_MANAGER]],
            ['Elliot Chen', 'Senior HR Business Partner', 'Human Resources', [User::ROLE_HR_MANAGER]],
            ['Amara Wells', 'Internal Communications Editor', 'Communications', [User::ROLE_COMMUNICATIONS_EDITOR]],
            ['Jonas Fischer', 'Knowledge and Document Manager', 'Information Technology', [User::ROLE_DOCUMENT_MANAGER]],
        ];

        foreach ($people as [$name, $title, $departmentName, $roles]) {
            $manager = $this->saveDemoUser($name, $title, $departments[$departmentName], null, $roles, $password);

            if (in_array(User::ROLE_DEPARTMENT_MANAGER, $roles, true)) {
                $departments[$departmentName]->update(['head_user_id' => $manager->id]);
                $managers[$departmentName] = $manager;
            }
        }

        return $managers;
    }

    /**
     * @param  array<string, Department>  $departments
     * @param  array<string, User>  $managers
     */
    private function seedEmployees(array $departments, array $managers, string $password): void
    {
        $people = [
            ['Avery Cole', 'Office Coordinator', 'Administration'],
            ['Mina Patel', 'Executive Assistant', 'Administration'],
            ['Theo Brooks', 'Facilities Coordinator', 'Administration'],
            ['Camila Reyes', 'People Operations Specialist', 'Human Resources'],
            ['Owen Price', 'Talent Acquisition Partner', 'Human Resources'],
            ['Leila Haddad', 'Learning and Development Advisor', 'Human Resources'],
            ['Victor Ndlovu', 'Payroll Specialist', 'Human Resources'],
            ['Emery Scott', 'Systems Analyst', 'Information Technology'],
            ['Nadia Kim', 'Help Desk Technician', 'Information Technology'],
            ['Isaac Morgan', 'Network Administrator', 'Information Technology'],
            ['Zara Ibrahim', 'Cybersecurity Analyst', 'Information Technology'],
            ['Caleb Wright', 'Applications Support Analyst', 'Information Technology'],
            ['Tessa Nguyen', 'Finance Analyst', 'Finance and Accounting'],
            ['Luca Moretti', 'Accounts Payable Specialist', 'Finance and Accounting'],
            ['Rosa Delgado', 'Management Accountant', 'Finance and Accounting'],
            ['Ethan Clarke', 'Procurement Officer', 'Finance and Accounting'],
            ['Maya Singh', 'Operations Analyst', 'Operations'],
            ['Finn Wallace', 'Logistics Coordinator', 'Operations'],
            ['Aisha Bello', 'Quality Assurance Specialist', 'Operations'],
            ['Gabriel Costa', 'Service Delivery Coordinator', 'Operations'],
            ['Sienna Park', 'Internal Communications Specialist', 'Communications'],
            ['Darius King', 'Content Producer', 'Communications'],
            ['Elena Petrova', 'Events Coordinator', 'Communications'],
            ['Liam Osei', 'Customer Support Advisor', 'Customer Support'],
            ['Freya Jensen', 'Customer Support Advisor', 'Customer Support'],
            ['Mateo Silva', 'Customer Success Specialist', 'Customer Support'],
            ['Ivy Chen', 'Service Quality Analyst', 'Customer Support'],
            ['Amir Rahman', 'Customer Support Advisor', 'Customer Support'],
            ['Chloe Martin', 'Workplace Experience Associate', 'Administration'],
            ['Jules Laurent', 'Support Operations Coordinator', 'Customer Support'],
        ];

        foreach ($people as $index => [$name, $title, $departmentName]) {
            $isActive = $index !== array_key_last($people);
            $employee = $this->saveDemoUser(
                $name,
                $title,
                $departments[$departmentName],
                $managers[$departmentName],
                [User::ROLE_EMPLOYEE],
                $password,
                $isActive,
            );

            if (! $isActive) {
                $employee->update(['joined_at' => now()->subYears(2)->toDateString()]);
            }
        }
    }

    private function saveDemoUser(
        string $name,
        string $jobTitle,
        Department $department,
        ?User $manager,
        array $roles,
        string $password,
        bool $isActive = true,
    ): User {
        $email = $this->emailFor($name);
        $user = User::query()->firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;
        $user->fill([
            'name' => $name,
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $department->id,
            'reports_to_id' => $manager?->id,
            'job_title' => $jobTitle,
            'phone' => '+1 555-'.str_pad((string) (1000 + crc32($email) % 8999), 4, '0', STR_PAD_LEFT),
            'bio' => 'A valued member of the '.$department->name.' team.',
            'is_active' => $isActive,
            'joined_at' => now()->subDays(100 + (crc32($email) % 900))->toDateString(),
        ]);

        if ($isNew) {
            $user->password = $password;
        }

        $user->save();
        $user->syncRoleSlugs(array_values(array_unique([...$roles, User::ROLE_EMPLOYEE])));

        if ($isNew) {
            $this->recordActivity('account.created', $user, "Created demo account for {$user->name}.");
        }

        return $user;
    }

    /**
     * @return array<string, Announcement>
     */
    private function seedAnnouncements(User $admin): array
    {
        $records = [
            ['Welcome to the new TeamBoard knowledge centre', 'The knowledge centre brings together current policies, procedures, and practical guides. Check the document date before following a procedure.', 'General', 'published', 1, true, false, false],
            ['Planned systems maintenance this Friday', 'The technology team will perform scheduled maintenance after 18:00. Save your work before the maintenance window; essential support remains available.', 'Technology', 'published', 2, false, true, false],
            ['Updated leave request procedure', 'Discuss planned leave with your manager and allow time for team coverage. The current procedure is available in the knowledge centre.', 'People', 'published', 5, false, true, false],
            ['Customer support team learning session', 'The Customer Support team is hosting a short session on clear, empathetic written communication. Colleagues are welcome to register in Events.', 'People', 'published', 3, false, false, false],
            ['Draft: winter wellbeing programme', 'Working draft for the upcoming wellbeing programme. HR is confirming dates and available activities.', 'People', 'draft', 0, false, false, false],
            ['Archived: office access arrangements', 'This notice has expired. Use the current facilities guidance for access information.', 'General', 'published', 45, false, false, true],
        ];
        $announcements = [];

        foreach ($records as [$title, $content, $category, $status, $daysAgo, $pinned, $acknowledgement, $expired]) {
            $announcement = Announcement::query()->updateOrCreate(
                ['title' => $title],
                [
                    'author_id' => $admin->id,
                    'content' => $content,
                    'category' => $category,
                    'status' => $status,
                    'published_at' => $status === 'published' ? now()->subDays($daysAgo) : null,
                    'expires_at' => $expired ? now()->subDay() : null,
                    'is_pinned' => $pinned,
                    'requires_acknowledgement' => $acknowledgement,
                ],
            );
            $announcements[$title] = $announcement;
        }

        return $announcements;
    }

    /**
     * @param  Collection<int, User>  $employees
     * @return array<string, Event>
     */
    private function seedEvents(User $admin, $employees): array
    {
        $records = [
            ['All-hands company meeting', 'General', 4, 10, 'Main conference room'],
            ['IT security awareness workshop', 'Learning', 7, 14, 'Training room'],
            ['Operations planning huddle', 'People', 9, 9, 'Operations floor'],
            ['TeamBoard community lunch', 'Social', 12, 12, 'Riverside cafe'],
        ];
        $events = [];

        foreach ($records as [$title, $category, $days, $hour, $location]) {
            $startsAt = now()->addDays($days)->setTime($hour, 0);
            $event = Event::query()->updateOrCreate(
                ['title' => $title],
                [
                    'created_by_id' => $admin->id,
                    'description' => 'A chance to connect, share updates, and coordinate work across TeamBoard.',
                    'category' => $category,
                    'location' => $location,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->copy()->addHour(),
                ],
            );
            $events[$title] = $event;

            foreach ($employees->take(8) as $index => $employee) {
                $event->rsvps()->updateOrCreate(
                    ['user_id' => $employee->id],
                    [
                        'status' => $index % 3 === 0 ? EventRsvp::STATUS_NOT_ATTENDING : EventRsvp::STATUS_ATTENDING,
                        'responded_at' => now()->subHours($index + 1),
                    ],
                );
            }
        }

        return $events;
    }

    /**
     * @param  array<string, Department>  $departments
     * @return array<string, Document>
     */
    private function seedDocuments(User $admin, array $departments): array
    {
        $records = [
            ['TeamBoard employee handbook', 'Policy', null, "EMPLOYEE HANDBOOK\n\nThis fictional handbook explains how to find current company policies, who to contact for help, and where to review workplace guidance.\n", 'txt', 'text/plain', null],
            ['IT acceptable-use policy', 'Technology', 'Information Technology', "IT ACCEPTABLE-USE POLICY\n\nUse company systems for authorised work, protect account credentials, and report suspicious activity to the IT team.\n", 'txt', 'text/plain', null],
            ['Information security quick guide', 'Knowledge', null, "INFORMATION SECURITY QUICK GUIDE\n\nLock your screen when away, use approved storage, and report unexpected requests for credentials.\n", 'txt', 'text/plain', null],
            ['New employee onboarding checklist', 'Templates', 'Human Resources', "ONBOARDING CHECKLIST\n\n1. Confirm account access.\n2. Review workplace policies.\n3. Meet the team and manager.\n4. Agree on first-month priorities.\n", 'txt', 'text/plain', null],
            ['Annual leave procedure', 'Policy', null, "ANNUAL LEAVE PROCEDURE\n\nDiscuss planned leave with your manager, submit the request through the approved company process, and wait for confirmation.\n", 'txt', 'text/plain', null],
            ['Operations shift handover guide', 'Knowledge', 'Operations', "SHIFT HANDOVER GUIDE\n\nRecord open actions, immediate risks, owners, and next review time. Do not include passwords or sensitive personal data.\n", 'txt', 'text/plain', null],
            ['Sample policy document (PDF)', 'Policy', null, '', 'pdf', 'application/pdf', 'teamboard-sample-policy.pdf'],
            ['Sample welcome tone (audio)', 'General', null, '', 'wav', 'audio/wav', 'teamboard-sample-audio.wav'],
        ];
        $documents = [];

        foreach ($records as [$title, $category, $departmentName, $content, $extension, $mimeType, $fixture]) {
            $path = 'demo/'.str($title)->slug().'.'.$extension;
            if ($fixture !== null) {
                $content = file_get_contents(database_path('seeders/files/'.$fixture));
                if (! is_string($content)) {
                    throw new RuntimeException("Unable to read the demo document fixture {$fixture}.");
                }
            }

            if (! Storage::disk('private')->put($path, $content)) {
                throw new RuntimeException("Unable to store the demo document {$title}.");
            }

            $document = Document::query()->updateOrCreate(
                ['path' => $path],
                [
                    'uploaded_by_id' => $admin->id,
                    'title' => $title,
                    'description' => 'Fictional reference material for the TeamBoard development demonstration.',
                    'category' => $category,
                    'visibility' => $departmentName ? Document::VISIBILITY_DEPARTMENT : Document::VISIBILITY_COMPANY,
                    'original_name' => basename($path),
                    'extension' => $extension,
                    'mime_type' => $mimeType,
                    'size_bytes' => strlen($content),
                    'archived_at' => null,
                ],
            );

            if ($departmentName) {
                $document->departments()->sync([$departments[$departmentName]->id]);
            } else {
                $document->departments()->detach();
            }

            $documents[$title] = $document;
        }

        return $documents;
    }

    /**
     * @param  Collection<int, User>  $employees
     */
    private function seedOnboarding(User $admin, $employees): void
    {
        $employee = $employees->firstWhere('is_active', true);
        if (! $employee) {
            return;
        }

        $case = OnboardingCase::query()->firstOrCreate(
            ['employee_id' => $employee->id, 'type' => 'onboarding'],
            ['created_by_id' => $admin->id, 'status' => 'in_progress', 'due_date' => now()->addDays(14)->toDateString(), 'notes' => 'First-week setup and orientation.'],
        );

        foreach ([
            ['Confirm workstation and account access', $employee->id],
            ['Meet the department manager', $employee->reports_to_id],
            ['Review the employee handbook and security guide', $employee->id],
        ] as [$title, $assigneeId]) {
            $case->tasks()->firstOrCreate(
                ['title' => $title],
                ['assigned_to_id' => $assigneeId, 'status' => 'pending', 'due_date' => now()->addDays(7)->toDateString()],
            );
        }

        $inactiveEmployee = $employees->firstWhere('is_active', false);
        if ($inactiveEmployee) {
            OnboardingCase::query()->firstOrCreate(
                ['employee_id' => $inactiveEmployee->id, 'type' => 'offboarding'],
                ['created_by_id' => $admin->id, 'status' => 'completed', 'due_date' => now()->subDays(14)->toDateString(), 'notes' => 'Completed fictional offboarding checklist.'],
            );
        }
    }

    /**
     * @param  Collection<int, User>  $employees
     * @param  array<string, User>  $managers
     */
    private function seedSupportRequests(User $admin, $employees, array $managers): void
    {
        $requester = $employees->firstWhere('is_active', true);
        $supportManager = $managers['Information Technology'] ?? null;
        if (! $requester || ! $supportManager) {
            return;
        }

        $request = SupportRequest::query()->updateOrCreate(
            ['requester_id' => $requester->id, 'subject' => 'Second monitor not detected'],
            [
                'assigned_to_id' => $supportManager->id,
                'description' => 'The external monitor powers on but is not detected after the laptop resumes from sleep.',
                'category' => 'IT',
                'priority' => 'normal',
                'status' => 'in_progress',
                'resolution' => null,
            ],
        );
        $comment = 'Please confirm the dock cable is seated and restart the display connection.';
        if (! $request->comments()->where('body', $comment)->exists()) {
            SupportRequestComment::create(['support_request_id' => $request->id, 'author_id' => $supportManager->id, 'body' => $comment]);
        }

        $resolvedRequest = SupportRequest::query()->updateOrCreate(
            ['requester_id' => $requester->id, 'subject' => 'Access to the shared planning folder'],
            [
                'assigned_to_id' => $supportManager->id,
                'description' => 'Please grant access to the department planning folder.',
                'category' => 'IT',
                'priority' => 'low',
                'status' => 'resolved',
                'resolution' => 'Access was confirmed with the employee and the manager.',
            ],
        );
        $this->recordActivity('support_request.updated', $request, "Assigned support request {$request->subject}.", $admin);
        $this->recordActivity('support_request.updated', $resolvedRequest, "Resolved support request {$resolvedRequest->subject}.", $admin);
    }

    /**
     * @param  Collection<int, User>  $employees
     */
    private function seedPolls(User $admin, $employees): void
    {
        $poll = Poll::query()->firstOrCreate(
            ['title' => 'Which learning topic should we prioritise next quarter?'],
            [
                'created_by_id' => $admin->id,
                'description' => 'Help the People team plan practical learning sessions for the next quarter.',
                'is_published' => true,
                'is_anonymous' => true,
                'ends_at' => now()->addDays(20),
            ],
        );

        foreach (['Communication skills', 'Project planning'] as $position => $label) {
            $poll->options()->firstOrCreate(['label' => $label], ['position' => $position]);
        }

        $options = $poll->options()->orderBy('position')->get();
        foreach ($employees->take(5) as $index => $employee) {
            PollVote::query()->firstOrCreate(
                ['poll_id' => $poll->id, 'user_id' => $employee->id],
                ['poll_option_id' => $options[$index % $options->count()]->id],
            );
        }
    }

    /**
     * @param  Collection<int, User>  $employees
     */
    private function seedRecognition($employees): void
    {
        $author = $employees->firstWhere('is_active', true);
        $recipient = $employees->first(fn (User $employee): bool => $employee->is_active && $employee->id !== $author?->id);
        if (! $author || ! $recipient) {
            return;
        }

        RecognitionPost::query()->firstOrCreate(
            ['author_id' => $author->id, 'recipient_id' => $recipient->id, 'message' => 'Thank you for sharing your project notes and making the handover easy for everyone.'],
            ['visibility' => 'company', 'department_id' => null],
        );
    }

    /**
     * @param  array<string, Announcement>  $announcements
     * @param  Collection<int, User>  $employees
     */
    private function seedAcknowledgements(array $announcements, $employees): void
    {
        $announcement = $announcements['Updated leave request procedure'] ?? null;
        if (! $announcement) {
            return;
        }

        foreach ($employees->take(8) as $employee) {
            AnnouncementAcknowledgement::query()->firstOrCreate(
                ['announcement_id' => $announcement->id, 'user_id' => $employee->id],
                ['acknowledged_at' => now()->subDays(1)],
            );
        }
    }

    /**
     * @param  array<string, Announcement>  $announcements
     * @param  array<string, Event>  $events
     * @param  array<string, Document>  $documents
     * @param  Collection<int, User>  $employees
     */
    private function seedNotifications(array $announcements, array $events, array $documents, $employees): void
    {
        $employee = $employees->firstWhere('is_active', true);
        if (! $employee) {
            return;
        }

        $announcement = $announcements['Planned systems maintenance this Friday'] ?? null;
        if ($announcement && ! $employee->notifications()->where('data->announcement_id', $announcement->id)->exists()) {
            $employee->notify(new AnnouncementPublished($announcement));
        }

        $event = reset($events);
        $eventKey = 'event-reminder-'.$employee->id;
        if ($event && ! $employee->notifications()->where('data->demo_key', $eventKey)->exists()) {
            $employee->notify(new InternalUpdate(
                'Upcoming company event',
                $event->title.' is scheduled for '.$event->starts_at->format('d M, H:i').'.',
                route('events.show', $event, false),
                ['demo_key' => $eventKey, 'event_id' => $event->id],
            ));
        }

        $document = reset($documents);
        $documentKey = 'document-update-'.$employee->id;
        if ($document && ! $employee->notifications()->where('data->demo_key', $documentKey)->exists()) {
            $employee->notify(new InternalUpdate(
                'Knowledge centre updated',
                $document->title.' is available in shared resources.',
                route('documents.download', $document, false),
                ['demo_key' => $documentKey, 'document_id' => $document->id],
            ));
        }

        $task = OnboardingTask::query()->where('title', 'Confirm workstation and account access')->first();
        $taskAssignee = $task?->assignee;
        $taskKey = 'onboarding-task-'.$task?->id;
        if ($task && $taskAssignee && ! $taskAssignee->notifications()->where('data->demo_key', $taskKey)->exists()) {
            $taskAssignee->notify(new InternalUpdate(
                'Onboarding checklist assigned',
                'A new checklist task is ready: '.$task->title,
                route('onboarding.index', absolute: false),
                ['demo_key' => $taskKey, 'task_id' => $task->id],
            ));
        }

        $supportRequest = SupportRequest::query()->where('subject', 'Second monitor not detected')->first();
        $assignee = $supportRequest?->assignee;
        $supportKey = 'support-request-assigned-'.$supportRequest?->id;
        if ($supportRequest && $assignee && ! $assignee->notifications()->where('data->demo_key', $supportKey)->exists()) {
            $assignee->notify(new InternalUpdate(
                'Support request assigned',
                $supportRequest->subject,
                route('support-requests.show', $supportRequest, false),
                ['demo_key' => $supportKey, 'support_request_id' => $supportRequest->id],
            ));
        }

        $acknowledgementAnnouncement = $announcements['Updated leave request procedure'] ?? null;
        if ($acknowledgementAnnouncement) {
            foreach ($employees->take(8) as $recipient) {
                if ($recipient->announcementAcknowledgements()->where('announcement_id', $acknowledgementAnnouncement->id)->exists()) {
                    continue;
                }

                $acknowledgementKey = 'acknowledgement-reminder-'.$acknowledgementAnnouncement->id.'-'.$recipient->id;
                if (! $recipient->notifications()->where('data->demo_key', $acknowledgementKey)->exists()) {
                    $recipient->notify(new InternalUpdate(
                        'Acknowledgement required',
                        $acknowledgementAnnouncement->title,
                        route('announcements.show', $acknowledgementAnnouncement, false),
                        ['demo_key' => $acknowledgementKey, 'announcement_id' => $acknowledgementAnnouncement->id],
                    ));
                }
            }
        }
    }

    /**
     * @param  array<string, Department>  $departments
     * @param  array<string, Announcement>  $announcements
     * @param  array<string, Event>  $events
     * @param  array<string, Document>  $documents
     * @param  Collection<int, User>  $employees
     */
    private function seedActivity(User $admin, array $departments, array $announcements, array $events, array $documents, $employees): void
    {
        foreach ($departments as $department) {
            $this->recordActivity('department.updated', $department, "Updated department {$department->name}.", $admin);
        }

        foreach ($announcements as $announcement) {
            if ($announcement->status === 'published') {
                $this->recordActivity('announcement.published', $announcement, "Published announcement: {$announcement->title}.", $admin);
            }
        }

        foreach ($events as $event) {
            $this->recordActivity('event.created', $event, "Created event {$event->title}.", $admin);
        }

        foreach ($documents as $document) {
            $this->recordActivity('document.uploaded', $document, "Uploaded document: {$document->title}.", $admin);
        }

        foreach ($events as $event) {
            foreach ($event->rsvps()->limit(4)->get() as $rsvp) {
                $this->recordActivity('event.rsvp_updated', $rsvp, "{$rsvp->user->name} responded to {$event->title}.", $rsvp->user);
            }
        }

        $announcement = $announcements['Updated leave request procedure'] ?? null;
        if ($announcement) {
            foreach ($announcement->acknowledgements()->limit(4)->get() as $acknowledgement) {
                $this->recordActivity(
                    'announcement.acknowledged',
                    $announcement,
                    "{$acknowledgement->user->name} acknowledged: {$announcement->title}.",
                    $acknowledgement->user,
                );
            }
        }
    }

    private function recordActivity(string $action, Model $subject, string $description, ?User $actor = null): void
    {
        ActivityLog::query()->firstOrCreate(
            [
                'action' => $action,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'description' => $description,
            ],
            ['user_id' => $actor?->id],
        );
    }

    private function emailFor(string $name): string
    {
        return str($name)->ascii()->lower()->replace(' ', '.')->append('@teamboard.demo')->toString();
    }
}
