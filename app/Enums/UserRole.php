<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case SchoolAdmin = 'school_admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case Parent = 'parent';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::SchoolAdmin => 'School Admin',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
            self::Parent => 'Parent / Guardian',
        };
    }

    /**
     * Roles that can be assigned to members inside a school tenant.
     *
     * @return list<self>
     */
    public static function invitable(): array
    {
        return [
            self::SchoolAdmin,
            self::Teacher,
            self::Student,
            self::Parent,
        ];
    }

    /**
     * String values of roles assignable inside a school tenant.
     *
     * @return list<string>
     */
    public static function invitableValues(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::invitable(),
        );
    }
}
