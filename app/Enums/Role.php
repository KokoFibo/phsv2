<?php

namespace App\Enums;

enum Role: int
{
    case Inactive = 0;
    case Admin = 1;       // data entry
    case SuperAdmin = 2;  // master data, users, import
    case Developer = 3;

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Inactive => __('Inactive', [], $locale),
            self::Admin => __('Data entry', [], $locale),
            self::SuperAdmin => __('Administrator', [], $locale),
            self::Developer => __('Developer', [], $locale),
        };
    }

    /**
     * Roles this role may assign when creating/editing accounts.
     * Data entry cannot manage accounts; an Administrator can assign up to Administrator;
     * only a Developer can create (or edit) another Developer.
     *
     * @return list<self>
     */
    public function creatable(): array
    {
        if ($this->value < self::SuperAdmin->value) {
            return [];
        }

        return array_values(array_filter(self::cases(), fn (self $r) => $r->value <= $this->value));
    }

    /**
     * Hierarchy: Developer > Administrator > Data entry > Inactive.
     * A role may manage (edit, reset password, delete) accounts of its own level or below; only an
     * Administrator or higher manages accounts at all, and only a Developer touches a Developer.
     */
    public function canManage(self $target): bool
    {
        return $this->value >= self::SuperAdmin->value && $this->value >= $target->value;
    }

    /** @return list<array{value:int,label:string}> options available to $actor */
    public static function optionsFor(self $actor): array
    {
        return array_map(fn (self $r) => ['value' => $r->value, 'label' => $r->label()], $actor->creatable());
    }

    /** Map the alias used in route middleware (role:admin) to a minimum level. */
    public static function level(string $alias): int
    {
        return match ($alias) {
            'admin' => self::Admin->value,
            'super' => self::SuperAdmin->value,
            'developer' => self::Developer->value,
            default => (int) $alias,
        };
    }
}
