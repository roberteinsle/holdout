<?php

namespace App\Http\Controllers;

use App\Actions\SendMagicLink;
use App\Enums\RequestStatus;
use App\Mail\InvitationRequestedMail;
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

/** Visitors of a public installation ask for an invitation; the admin answers in the admin area. */
class InvitationRequestController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! Registration::takesRequests()) {
            return redirect()->route('login');
        }

        return view('invitation-requests.create', ['operator' => Operator::get('name')]);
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

        $new = Cache::lock('holdout:invitation-request', 10)->block(5, function () use ($data, $request): bool {
            $earlier = InvitationRequest::query()->where('email', $data['email'])->first();

            // Waiting, invited or declined: asking again changes nothing. After an expired invitation it starts over.
            if ($earlier !== null && $earlier->status() !== RequestStatus::Expired) {
                return false;
            }

            $earlier?->delete();
            InvitationRequest::query()->create([...$data, 'locale' => Locales::fromBrowser($request)]);

            return true;
        });

        if ($new) {
            $this->tellAdmins("{$data['first_name']} {$data['last_name']}");
        }

        return $answer;
    }

    public function sent(): View
    {
        return view('invitation-requests.sent');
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
