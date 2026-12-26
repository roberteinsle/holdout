<?php

namespace App\Http\Controllers\Auth;

use App\Actions\SendMagicLink;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Models\User;
use App\Rules\PlainName;
use App\Support\Locales;
use App\Support\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Creates a household and its owner. By default only the very first person can
 * register and everyone else joins by invitation; with open registration
 * (HOLDOUT_OPEN_REGISTRATION) anyone can create their own household.
 */
class RegisterController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! Registration::isOpen()) {
            return redirect()->route('login');
        }

        return view('auth.register', ['first' => ! Registration::isOpenToEveryone()]);
    }

    public function store(Request $request, SendMagicLink $sendMagicLink): RedirectResponse
    {
        $data = $request->validate([
            'household' => ['required', 'string', 'max:100', new PlainName],
            'name' => ['required', 'string', 'max:100', new PlainName],
            'email' => ['required', 'string', 'email', 'max:255'],
            'adults' => ['required', 'integer', 'min:1', 'max:30'],
            'children' => ['required', 'integer', 'min:0', 'max:30'],
        ]);

        // People never see this field; only bots fill it in. Same answer as for everyone else.
        if ($request->filled('website')) {
            return redirect()->route('login.sent');
        }

        $user = Cache::lock('holdout:register', 10)->block(5, function () use ($data, $request) {
            return DB::transaction(function () use ($data, $request) {
                if (! Registration::isOpen()) {
                    return null;
                }

                // Already registered: just send a sign-in link. The page shows the same answer,
                // so the form does not reveal who has an account.
                $existing = User::query()->where('email', mb_strtolower(trim($data['email'])))->first();

                if ($existing !== null) {
                    return $existing;
                }

                $household = Household::query()->create(['name' => $data['household']]);
                $household->setMemberCount(MemberType::Adult, (int) $data['adults']);
                $household->setMemberCount(MemberType::Child, (int) $data['children']);

                $user = new User([
                    'name' => $data['name'],
                    'email' => mb_strtolower(trim($data['email'])),
                    'locale' => Locales::fromBrowser($request),
                ]);
                $user->household()->associate($household);
                $user->role = Role::Owner;
                $user->save();

                return $user;
            });
        });

        if ($user === null) {
            return redirect()->route('login');
        }

        $sendMagicLink->forUser($user);

        return redirect()->route('login.sent');
    }
}
