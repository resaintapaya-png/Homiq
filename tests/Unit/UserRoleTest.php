<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_roles_have_plain_labels_and_homes(): void
    {
        $this->assertSame('Admin', UserRole::Admin->label());
        $this->assertSame('Staff', UserRole::Staff->label());
        $this->assertSame('Tenant', UserRole::Tenant->label());

        $this->assertSame('dashboard', UserRole::Admin->homeRoute());
        $this->assertSame('dashboard', UserRole::Staff->homeRoute());
        $this->assertSame('portal.home', UserRole::Tenant->homeRoute());
    }

    public function test_user_initials_and_first_name(): void
    {
        $user = new User(['name' => 'Andrea Mae Villanueva']);

        $this->assertSame('AV', $user->initials());
        $this->assertSame('Andrea', $user->firstName());
        $this->assertSame('M', (new User(['name' => 'Marivic']))->initials());
    }
}
