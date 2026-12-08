<?php

namespace Tests\MySQL;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MySqlIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $driver = DB::connection()->getDriverName();
        $database = DB::connection()->getDatabaseName();

        if ($driver !== 'mysql' || $database !== 'ldr_travels_test') {
            $this->fail("Safety abort: expected mysql/ldr_travels_test, got {$driver}/{$database}");
        }
    }

    public function test_mysql_server_version_port_and_charset_are_verified(): void
    {
        $info = DB::selectOne('SELECT VERSION() AS mysql_version, DATABASE() AS current_database, @@port AS mysql_port, @@character_set_database AS database_charset, @@collation_database AS database_collation');

        $this->assertSame('ldr_travels_test', $info->current_database);
        $this->assertSame(3308, (int) $info->mysql_port);
        $this->assertSame('utf8mb4', $info->database_charset);
        $this->assertSame('utf8mb4_unicode_ci', $info->database_collation);
        $this->assertStringStartsWith('9.', $info->mysql_version);
    }

    public function test_crud_operations_on_mysql(): void
    {
        $this->seed(RoleSeeder::class);

        // CREATE
        $user = User::create([
            'name' => 'Temp MySQL User',
            'email' => 'temp.mysql.crud@example.test',
            'password' => Hash::make('TempPass123!'),
        ]);
        $user->assignRole('Booking Staff');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'temp.mysql.crud@example.test',
        ]);

        // READ
        $fetched = User::with('roles')->findOrFail($user->id);
        $this->assertSame('Temp MySQL User', $fetched->name);
        $this->assertTrue(Hash::check('TempPass123!', $fetched->password));
        $this->assertTrue($fetched->hasRole('Booking Staff'));

        // UPDATE
        $fetched->update(['name' => 'Updated MySQL User']);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated MySQL User',
        ]);

        // DELETE
        $fetched->syncRoles([]);
        $fetched->delete();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_unique_and_foreign_key_constraints_are_enforced_by_innodb(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::create([
            'name' => 'Constraint Test User',
            'email' => 'constraint.test@example.test',
            'password' => Hash::make('TempPass123!'),
        ]);

        // Unique constraint on users.email
        $uniqueViolated = false;
        try {
            User::create([
                'name' => 'Duplicate Email User',
                'email' => 'constraint.test@example.test',
                'password' => Hash::make('TempPass123!'),
            ]);
        } catch (QueryException) {
            $uniqueViolated = true;
        }
        $this->assertTrue($uniqueViolated, 'Expected MySQL unique constraint violation on users.email');

        // Foreign key constraint on model_has_roles.role_id
        $fkViolated = false;
        try {
            DB::table('model_has_roles')->insert([
                'role_id' => 999999,
                'model_type' => User::class,
                'model_id' => $user->id,
            ]);
        } catch (QueryException) {
            $fkViolated = true;
        }
        $this->assertTrue($fkViolated, 'Expected MySQL foreign key violation on model_has_roles.role_id');

        // ON DELETE CASCADE from roles -> model_has_roles
        $tempRole = Role::create(['name' => 'Temp Cascade Role', 'guard_name' => 'web']);
        $user->assignRole($tempRole);
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $tempRole->id,
            'model_id' => $user->id,
        ]);

        $tempRole->delete();
        $this->assertDatabaseMissing('model_has_roles', [
            'role_id' => $tempRole->id,
            'model_id' => $user->id,
        ]);
    }

    public function test_transaction_commit_and_rollback_on_mysql(): void
    {
        // Transaction commit
        DB::transaction(function () {
            User::create([
                'name' => 'Committed User',
                'email' => 'committed.tx@example.test',
                'password' => Hash::make('TempPass123!'),
            ]);
        });
        $this->assertDatabaseHas('users', ['email' => 'committed.tx@example.test']);

        // Transaction rollback on exception
        try {
            DB::transaction(function () {
                User::create([
                    'name' => 'Rolled Back User',
                    'email' => 'rolledback.tx@example.test',
                    'password' => Hash::make('TempPass123!'),
                ]);
                throw new RuntimeException('Simulated failure for rollback test');
            });
        } catch (RuntimeException) {
            // Expected
        }
        $this->assertDatabaseMissing('users', ['email' => 'rolledback.tx@example.test']);
    }

    public function test_json_column_and_timestamps_work_on_mysql(): void
    {
        $user = User::create([
            'name' => 'JSON Test User',
            'email' => 'json.test@example.test',
            'password' => Hash::make('TempPass123!'),
        ]);

        DB::table('passkeys')->insert([
            'user_id' => $user->id,
            'name' => 'Test Passkey',
            'credential_id' => 'cred-test-001',
            'credential' => json_encode(['id' => 'cred-test-001', 'alg' => -7]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('passkeys')->where('credential_id', 'cred-test-001')->first();
        $this->assertNotNull($row);
        $decoded = json_decode($row->credential, true);
        $this->assertSame(-7, $decoded['alg']);
        $this->assertNotNull($row->created_at);
    }
}
