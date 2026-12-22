<?php

declare(strict_types=1);

namespace Tests\Security\Database;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PostgreSQL superusers and roles with BYPASSRLS ignore Row-Level Security,
 * which SecureScope relies on for tenant isolation. The application must
 * therefore never connect with such a role.
 */
final class ApplicationRoleTest extends TestCase
{
    #[Test]
    public function the_application_role_cannot_bypass_row_level_security(): void
    {
        $role = DB::selectOne(
            'select rolsuper::int as is_superuser, rolbypassrls::int as bypasses_rls from pg_roles where rolname = current_user',
        );

        self::assertNotNull($role);
        self::assertSame(0, (int) $role->is_superuser, 'The application connects as a PostgreSQL superuser.');
        self::assertSame(0, (int) $role->bypasses_rls, 'The application role has BYPASSRLS.');
    }
}
