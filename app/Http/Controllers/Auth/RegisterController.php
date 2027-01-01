<?php

namespace App\Http\Controllers\Auth;

use App\Actions\CreateHousehold;
use App\Actions\DiscardUnconfirmedAccount;
use App\Actions\SendMagicLink;
use App\Http\Controllers\Controller;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Rules\PlainName;
use App\Support\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Creates a household and its owner. By default only the very first person can
 * register and everyone else joins by invitation. On a public installation the
 * admin chooses: anyone, people with an invitation from the admin (showInvited,
 * storeInvited), or nobody new.
 */
class RegisterController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! Registration::isOpen()) {
            return redirect()->route('login');
        }

        return view('auth.register', ['first' => ! Registration::isOpenToEveryone(), 'invitation' => null]);
    }

    public function store(Request $request, SendMagicLink $sendMagicLink, CreateHousehold $createHousehold): RedirectResponse
    {
        $data = $request->validate([
            ...$this->householdRules(),
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // People never see this field; only bots fill it in. Same answer as for everyone else.
        if ($request->filled('website')) {
            return redirect()->route('login.sent');
        }

        $user = Cache::lock('holdout:register', 10)->block(5, function () use ($data, $createHousehold) {
            return DB::transaction(function () use ($data, $createHousehold) {
                if (! Registration::isOpen()) {
                    return null;
                }

                // Already registered: just send a sign-in link. The page shows the same answer,
                // so the form does not reveal who has an account.
                $existing = User::query()->where('email', mb_strtolower(trim($data['email'])))->first();

                if ($existing !== null) {
                    return $existing;
                }

                return $createHousehold($data, $data['email']);
            });
        });

        if ($user === null) {
            return redirect()->route('login');
        }

        $sendMagicLink->forUser($user);

        return redirect()->route('login.sent');
    }

    /** The link from the admin's invitation. */
    public function showInvited(string $token): View
    {
        $invitation = InvitationRequest::findValid($token);

        if ($invitation === null || $this->confirmedAccountExists($invitation)) {
            return view('invitation-requests.invalid', ['hasAccount' => $invitation !== null]);
        }

        return view('auth.register', ['first' => false, 'invitation' => $invitation, 'token' => $token]);
    }

    public function storeInvited(Request $request, CreateHousehold $createHousehold, DiscardUnconfirmedAccount $discardUnconfirmed, string $token): RedirectResponse
    {
        $data = $request->validate($this->householdRules());

        $user = DB::transaction(function () use ($token, $data, $createHousehold, $discardUnconfirmed) {
            $invitation = InvitationRequest::findValid($token);

            if ($invitation === null || $this->confirmedAccountExists($invitation)) {
                return null;
            }

            // Delete first: the link works exactly once, also when it is used twice at the same moment.
            if (InvitationRequest::query()->whereKey($invitation->id)->delete() === 0) {
                return null;
            }

            User::query()->where('email', $invitation->email)->get()->each($discardUnconfirmed);

            // The link arrived by mail, so the address is confirmed. It is never taken from the form.
            return $createHousehold($data, $invitation->email, confirmed: true);
        });

        if ($user === null) {
            return redirect()->route('register.invited', $token);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        // A fresh email-link sign-in counts as confirmation for adding passkeys.
        $request->session()->passwordConfirmed();

        return redirect()->route('filament.app.pages.profile', ['welcome' => 1]);
    }

    /** @return array<string, list<mixed>> */
    private function householdRules(): array
    {
        return [
            'household' => ['required', 'string', 'max:100', new PlainName],
            'name' => ['required', 'string', 'max:100', new PlainName],
            'adults' => ['required', 'integer', 'min:1', 'max:30'],
            'children' => ['required', 'integer', 'min:0', 'max:30'],
        ];
    }

    private function confirmedAccountExists(InvitationRequest $invitation): bool
    {
        return User::query()->where('email', $invitation->email)->whereNotNull('email_verified_at')->exists();
    }
}
