<?php

namespace Modules\Newsletter\Support;

use App\Models\User;
use Illuminate\Support\Str;

class SubscriberName
{
    /**
     * [first, last] for a subscriber, or [] when unknown. A registered account
     * is the authoritative name; what was typed into the form is the fallback.
     *
     * @return array{0?: string, 1?: string}
     */
    public static function for(string $email, ?string $typed = null): array
    {
        $name = User::where('email', $email)->value('name') ?? $typed;

        if (blank($name)) {
            return [];
        }

        $name = trim($name);

        return [Str::before($name, ' '), Str::contains($name, ' ') ? Str::after($name, ' ') : ''];
    }
}
