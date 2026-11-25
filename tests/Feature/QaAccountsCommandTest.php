<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsCorporateData;
use Tests\TestCase;

class QaAccountsCommandTest extends TestCase
{
    use BuildsCorporateData;
    use RefreshDatabase;

    private string $secretsFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        $this->secretsFile = sys_get_temp_dir().'/corporate-qa-'.uniqid().'.txt';
    }

    protected function tearDown(): void
    {
        @unlink($this->secretsFile);
        parent::tearDown();
    }

    public function test_it_creates_four_qa_accounts_without_an_admin_and_keeps_passwords_off_the_terminal(): void
    {
        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--secrets-file' => $this->secretsFile])
            ->doesntExpectOutputToContain('password ')
            ->assertSuccessful();

        $qa = User::query()->where('email', 'like', 'qa.%')->with('roles')->get();
        $this->assertCount(4, $qa);
        $this->assertFalse($qa->contains(fn (User $user) => $user->roles->contains('code', RoleCode::Admin)));
        $this->assertTrue($qa->every(fn (User $user) => $user->must_change_password && $user->is_active));

        $lines = file($this->secretsFile, FILE_IGNORE_NEW_LINES);
        [$email, $password] = explode(' ', $lines[0]);
        $this->assertTrue(Hash::check($password, User::query()->where('email', $email)->value('password')));
        if (DIRECTORY_SEPARATOR === '/') {
            $this->assertSame('0600', substr(sprintf('%o', fileperms($this->secretsFile)), -4));
        }
    }

    public function test_existing_accounts_are_never_changed(): void
    {
        $admin = $this->admin();
        $existing = $this->makeUser(attributes: ['email' => 'qa.employee@example.test']);
        $adminHash = $admin->password;
        $existingHash = $existing->password;

        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--secrets-file' => $this->secretsFile])->assertSuccessful();

        $this->assertSame($adminHash, $admin->refresh()->password);
        $this->assertSame($existingHash, $existing->refresh()->password);
        $this->assertSame([RoleCode::Employee], $existing->roles()->pluck('code')->all());
        $this->assertStringNotContainsString('qa.employee@', (string) file_get_contents($this->secretsFile));
        $this->assertSame(4, User::query()->where('email', 'like', 'qa.%')->count());
    }

    public function test_it_never_overwrites_an_existing_secrets_file_and_a_dry_run_writes_nothing(): void
    {
        file_put_contents($this->secretsFile, 'keep');

        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--secrets-file' => $this->secretsFile])->assertFailed();
        $this->assertSame('keep', file_get_contents($this->secretsFile));

        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, User::query()->where('email', 'like', 'qa.%')->count());
    }

    public function test_production_needs_the_confirmation_flag_and_a_valid_domain(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--secrets-file' => $this->secretsFile])->assertFailed();
        $this->artisan('corporate:qa-accounts', ['--domain' => 'not a domain', '--confirm-production' => true, '--secrets-file' => $this->secretsFile])->assertFailed();
        $this->assertSame(0, User::query()->where('email', 'like', 'qa.%')->count());

        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--confirm-production' => true, '--secrets-file' => $this->secretsFile])->assertSuccessful();
        $this->assertSame(4, User::query()->where('email', 'like', 'qa.%')->count());
    }

    public function test_disable_deactivates_only_the_qa_accounts(): void
    {
        $other = $this->employee();
        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--secrets-file' => $this->secretsFile])->assertSuccessful();

        $this->artisan('corporate:qa-accounts', ['--domain' => 'example.test', '--disable' => true])->assertSuccessful();

        $this->assertSame(0, User::query()->where('email', 'like', 'qa.%')->where('is_active', true)->count());
        $this->assertTrue($other->refresh()->is_active);
    }
}
