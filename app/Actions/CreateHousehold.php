<?php

namespace App\Actions;

use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Household;
use App\Models\User;
use App\Support\Locales;

/** A new household with the person who registers as its owner. Callers check whether that is allowed. */
class CreateHousehold
{
    /** @param array{household: string, name: string, adults: int|string, children: int|string} $data validated */
    public function __invoke(array $data, string $email, bool $confirmed = false): User
    {
        $household = Household::query()->create(['name' => $data['household']]);
        $household->setMemberCount(MemberType::Adult, (int) $data['adults']);
        $household->setMemberCount(MemberType::Child, (int) $data['children']);

        $user = new User([
            'name' => $data['name'],
            'email' => mb_strtolower(trim($email)),
            'locale' => Locales::fromBrowser(request()),
        ]);
        $user->household()->associate($household);
        $user->role = Role::Owner;
        $user->email_verified_at = $confirmed ? now() : null;
        $user->save();

        return $user;
    }
}
