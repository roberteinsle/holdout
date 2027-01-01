<?php

namespace App\Http\Controllers;

use App\Actions\SendMagicLink;
use App\Enums\RequestStatus;
use App\Mail\ConfirmInvitationRequestMail;
use App\Mail\InvitationRequestedMail;
use App\Mail\InvitationRequestReceivedMail;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Rules\PlainName;
use App\Support\Locales;
use App\Support\MailLink;
use App\Support\Operator;
use App\Support\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Visitors of a public installation ask for an invitation. They confirm their email address first; only then the
 * admin is told and answers in the admin area.
 */
class InvitationRequestController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! Registration::takesRequests()) {
            return redirect()->route('login');
        }

        return view('invitation-requests.create', ['operator' => $this->operator()]);
    }

    public function store(Request $request, SendMagicLink $sendMagicLink): RedirectResponse
    {
        if (! Registration::takesRequests()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100', new PlainName],
            'last_name' => ['required', 'string', 'max:100', new PlainName],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:1000'],
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));

        // The answer is always the same: it reveals neither accounts nor earlier requests.
        $answer = redirect()->route('invitation-request.sent');

        // People never see this field; only bots fill it in.
        if ($request->filled('website')) {
            return $answer;
        }

        $user = User::query()->where('email', $data['email'])->first();

        if ($user !== null) {
            $sendMagicLink->forUser($user);

            return $answer;
        }

        $unconfirmed = Cache::lock('holdout:invitation-request', 10)->block(5, function () use ($data, $request): ?InvitationRequest {
            $earlier = InvitationRequest::query()->where('email', $data['email'])->first();

            // Waiting, invited or declined: asking again changes nothing. Not confirmed yet (perhaps the email got
            // lost) or an expired invitation: it starts over.
            if ($earlier !== null && ! in_array($earlier->status(), [RequestStatus::Unconfirmed, RequestStatus::Expired], true)) {
                return null;
            }

            $earlier?->delete();

            return InvitationRequest::query()->create([...$data, 'locale' => Locales::fromBrowser($request)]);
        });

        if ($unconfirmed !== null) {
            Mail::to($unconfirmed->email)->queue(
                (new ConfirmInvitationRequestMail($unconfirmed->first_name, MailLink::to('invitation-request.confirm', $unconfirmed->askForConfirmation())))
                    ->locale($unconfirmed->locale)
            );
        }

        return $answer;
    }

    public function sent(): View
    {
        return view('invitation-requests.sent');
    }

    /** Opening the link only shows a button, so mail scanners that prefetch links confirm nothing. */
    public function confirm(string $token): View
    {
        return view('invitation-requests.confirm', ['token' => $token, 'request' => InvitationRequest::findUnconfirmed($token)]);
    }

    public function storeConfirmation(string $token): RedirectResponse
    {
        $request = InvitationRequest::findUnconfirmed($token);

        if ($request === null || ! $request->confirm()) {
            return redirect()->route('invitation-request.confirm', $token);
        }

        $this->tellAdmins($request->name());
        Mail::to($request->email)->queue(
            (new InvitationRequestReceivedMail($request->first_name, $this->operator()))->locale($request->locale)
        );

        return redirect()->route('invitation-request.confirmed');
    }

    public function confirmed(): View
    {
        return view('invitation-requests.confirmed', ['operator' => $this->operator()]);
    }

    private function operator(): string
    {
        return Operator::get('name') ?? (string) config('app.name');
    }

    private function tellAdmins(string $name): void
    {
        foreach (config('holdout.admin_emails') as $email) {
            Mail::to($email)->queue(
                (new InvitationRequestedMail($name, MailLink::to('filament.admin.resources.requests.index')))
                    ->locale(User::query()->where('email', $email)->value('locale') ?? Locales::FALLBACK)
            );
        }
    }
}
