<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\User;
use App\Modules\Identity\Actions\DisableUser;
use App\Modules\Identity\Actions\ProvisionUser;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Enums\SupportTeamCode;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * QA accounts for testing the office behind the login. Unlike
 * corporate:demo-accounts it may run in production, but it only ever creates
 * new qa.* accounts: an existing account is never updated, reset or given
 * roles, and no admin account is created. Temporary passwords go to a private
 * file, never to the terminal. --disable deactivates the QA accounts again.
 */
#[Signature('corporate:qa-accounts
    {--domain= : Email domain the QA mailboxes live on, e.g. example.co.id}
    {--secrets-file= : Private file the temporary passwords are written to (created with mode 600)}
    {--dry-run : Show what would happen without writing anything}
    {--disable : Deactivate the QA accounts instead of creating them}
    {--confirm-production : Required in production}')]
#[Description('Create (or deactivate) isolated QA accounts for employee, editor, HR staff and IT staff; never touches other accounts')]
class QaAccountsCommand extends Command
{
    public const EMAIL_PREFIX = 'qa.';

    public function handle(ProvisionUser $provision, DisableUser $disable): int
    {
        $domain = Str::lower(trim((string) $this->option('domain')));

        if (! preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $domain)) {
            $this->components->error('Pass --domain=<email domain> for the QA mailboxes.');

            return self::FAILURE;
        }

        if ($this->laravel->environment('production') && ! $this->option('confirm-production') && ! $this->option('dry-run')) {
            $this->components->error('This is production. Re-run with --confirm-production once the QA accounts are approved.');

            return self::FAILURE;
        }

        if (! $this->option('dry-run')) {
            $this->callSilently('db:seed', ['--class' => ReferenceSeeder::class, '--force' => true]);
        }

        $departments = Department::query()->pluck('id', 'slug')->all();

        foreach (['general', 'hr', 'it', 'engineering'] as $slug) {
            if (! isset($departments[$slug])) {
                $this->components->error("Department '{$slug}' is missing; run the reference seeder first.");

                return self::FAILURE;
            }
        }

        $accounts = self::accounts($domain, $departments);

        return $this->option('disable')
            ? $this->disable($disable, $accounts)
            : $this->create($provision, $accounts);
    }

    /**
     * @param  list<array<string, mixed>>  $accounts
     */
    private function create(ProvisionUser $provision, array $accounts): int
    {
        $secretsFile = (string) $this->option('secrets-file');

        if (! $this->option('dry-run') && ($secretsFile === '' || file_exists($secretsFile))) {
            $this->components->error('Pass --secrets-file=<new private file>; an existing file is never overwritten.');

            return self::FAILURE;
        }

        $rows = [];
        $secrets = [];

        foreach ($accounts as $account) {
            if (User::query()->where('email', $account['email'])->exists()) {
                $rows[] = [$account['email'], implode(', ', $account['roles']), 'exists, left unchanged'];

                continue;
            }

            if ($this->option('dry-run')) {
                $rows[] = [$account['email'], implode(', ', $account['roles']), 'would be created'];

                continue;
            }

            $password = Str::password(20, symbols: false);
            $provision->handle(null, $account + ['password' => $password]);
            $secrets[] = $account['email'].' '.$password;
            $rows[] = [$account['email'], implode(', ', $account['roles']), 'created'];
        }

        if ($secrets !== []) {
            $previous = umask(0077);
            file_put_contents($secretsFile, implode(PHP_EOL, $secrets).PHP_EOL.'(temporary; must be changed at first sign-in)'.PHP_EOL);
            umask($previous);
            chmod($secretsFile, 0600);
        }

        $this->table(['Email', 'Roles', 'Result'], $rows);

        if ($secrets !== []) {
            $this->components->info('Temporary passwords were written to the secrets file; they are not shown here.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<array<string, mixed>>  $accounts
     */
    private function disable(DisableUser $disable, array $accounts): int
    {
        $rows = [];

        foreach ($accounts as $account) {
            $user = User::query()->where('email', $account['email'])->first();

            if ($user === null || ! $user->is_active) {
                $rows[] = [$account['email'], $user === null ? 'not found' : 'already inactive'];

                continue;
            }

            if (! $this->option('dry-run')) {
                $disable->handle(null, $user);
            }

            $rows[] = [$account['email'], $this->option('dry-run') ? 'would be deactivated' : 'deactivated'];
        }

        $this->table(['Email', 'Result'], $rows);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, int>  $departments
     * @return list<array<string, mixed>>
     */
    public static function accounts(string $domain, array $departments): array
    {
        $base = ['preferred_locale' => 'id', 'support_teams' => [], 'editor_departments' => []];
        $email = fn (string $name) => self::EMAIL_PREFIX.$name.'@'.$domain;

        return [
            ['name' => 'QA Employee', 'email' => $email('employee'), 'department_id' => $departments['engineering'], 'roles' => [RoleCode::Employee->value]] + $base,
            ['name' => 'QA Editor', 'email' => $email('editor'), 'department_id' => $departments['general'], 'roles' => [RoleCode::Employee->value, RoleCode::Editor->value], 'editor_departments' => [$departments['general']]] + $base,
            ['name' => 'QA Staff HR', 'email' => $email('staff.hr'), 'department_id' => $departments['hr'], 'roles' => [RoleCode::Employee->value, RoleCode::Staff->value], 'support_teams' => [SupportTeamCode::Hr->value]] + $base,
            ['name' => 'QA Staff IT', 'email' => $email('staff.it'), 'department_id' => $departments['it'], 'roles' => [RoleCode::Employee->value, RoleCode::Staff->value], 'support_teams' => [SupportTeamCode::It->value]] + $base,
        ];
    }
}
