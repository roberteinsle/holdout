<?php

namespace Tests\Feature;

use App\Mail\ConfirmInvitationRequestMail;
use App\Mail\InvitationMail;
use App\Mail\InvitationRequestedMail;
use App\Mail\InvitationRequestReceivedMail;
use App\Mail\MagicLinkMail;
use App\Mail\RegistrationInvitationMail;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Locales;
use App\Support\Palette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

/**
 * Emails look like the app: colours from the palette, no images, no leftovers of Laravel's theme.
 */
class MailDesignTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<Mailable> */
    private function mails(): array
    {
        $owner = User::factory()->owner()->create();
        $invitation = new Invitation(['email' => 'alex@example.com']);
        $invitation->setRelation('household', $owner->household)->setRelation('inviter', $owner);

        return [
            new MagicLinkMail($owner, 'https://holdout.test/login/link/token'),
            new InvitationMail($invitation, 'https://holdout.test/invitations/token'),
            new ConfirmInvitationRequestMail('Alex', 'https://holdout.test/invitation-request/confirm/token'),
            new InvitationRequestedMail('Alex Miller', 'https://holdout.test/verwaltung/requests'),
            new InvitationRequestReceivedMail('Alex', 'Example Operator'),
            new RegistrationInvitationMail('Alex', 'https://holdout.test/register/token'),
        ];
    }

    public function test_emails_use_only_colours_of_the_palette(): void
    {
        $palette = array_merge(['#FFFFFF', '#FFF'], ...array_map(array_values(...), array_values(Palette::filament())));

        foreach ($this->mails() as $mail) {
            $html = $mail->render();
            preg_match_all('/#[0-9a-f]{3,6}\b/i', $html, $colours);

            $this->assertSame([], array_values(array_diff(array_map(strtoupper(...), array_unique($colours[0])), $palette)));

            // The thank-you email has nothing to click.
            if (! $mail instanceof InvitationRequestReceivedMail) {
                $this->assertMatchesRegularExpression('/class="button button-primary"[^>]*background-color: '.Palette::filament()['primary'][600].'/i', $html);
            }
        }
    }

    public function test_emails_have_no_images_and_do_not_reserve_rights(): void
    {
        foreach (Locales::codes() as $locale) {
            foreach ($this->mails() as $mail) {
                $mail->locale($locale);

                $this->assertDoesNotMatchRegularExpression('/<img|url\(/i', $mail->render());
                $mail->assertDontSeeInHtml(__('All rights reserved.', locale: $locale));
                $mail->assertDontSeeInText(__('All rights reserved.', locale: $locale));
            }
        }
    }
}
