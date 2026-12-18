<?php

namespace Modules\Newsletter\Support;

use App\Models\User;
use Illuminate\Support\Str;

class SubscriberName
{
    /**
     * [first, last] of the registered account with this address, or [] when
     * there is none. The form asks for no name: a typed one would reach a
     * stranger's inbox in the confirmation email.
     *
     * @return array{0?: string, 1?: string}
     */
    public static function for(string $email): array
    {
        $name = User::where('email', $email)->value('name');

        if (blank($name)) {
            return [];
        }

        $name = trim($name);

        return [Str::before($name, ' '), Str::contains($name, ' ') ? Str::after($name, ' ') : ''];
    }
}
