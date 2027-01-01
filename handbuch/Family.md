# Family

By default, one installation serves one household. On a [public installation](Installation.md#public-installation), many households share it; each one only ever sees its own data. Everyone in the household works on the same supply, each with their own account. Nobody has a password: people sign in with a passkey, an email link or an authenticator app (see [Sign-in and security](Sign-in-and-security.md)).

## Roles

| Role | Can |
|---|---|
| **Owner** (German: Admin) | Everything members can, plus invite people, resend or revoke invitations, and remove members |
| **Member** | Use the app and see who belongs to the household |

The person who creates the household becomes its owner. Owners cannot remove themselves on this page; they delete their account on the [Profile](Sign-in-and-security.md#delete-your-account-or-household) page. **Make owner** makes another person an owner, too, for example before you leave the household.

## Setting up the household

On a fresh installation, every page leads to **Set up your household**: enter a name for the household, your own name, your email address and how many adults and children live in the household (see [Household](Household.md)). You receive a sign-in link by email. Afterwards, registration is closed; everyone else joins by invitation.

On a public installation, the operator chooses who can create a household. **By invitation only:** the sign-in page offers **New here? Request an invitation**; see [Administration](Administration.md#requests-for-an-invitation). The link in the invitation opens the same form, with your name filled in and your email address fixed, and signs you in right away. You can then invite your own family as described below.

**Open to everyone:** the sign-in page offers **New here? Set up your household**. Every registration creates a separate household. An address that is already registered simply receives a sign-in link, so the form does not reveal who has an account. Above the button, the form links the terms of use and the privacy policy and states the minimum age of 16.

## Inviting someone

1. Open **Family** and choose **Invite**.
2. Enter the email address and, optionally, the name.
3. The person receives an email with a link that is valid for 7 days.
4. They open the link, confirm their name and choose **Accept invitation**. On an installation with [legal pages](Administration.md#legal), the page links the terms of use and the privacy policy and states the minimum age of 16. They are signed in right away and Holdout suggests setting up a passkey.

- Each invitation link works once.
- Inviting the same address again sends a new link and restarts the 7 days.
- An account belongs to one household. Someone who already has an account in another household is told so when they open the link, and needs an invitation to a different address, or deletes the other account first. The person who invites does not learn about other accounts.
- A household can send up to 20 invitations per day.
- Names of people and households cannot contain links or email addresses, because they appear in emails to others.

Owners see pending invitations under **Invitations**, with their expiry date, and can **Resend** or **Revoke** them there.

## Removing a member

Owners can remove a member on the **Family** page. The member's account, passkeys and authenticator-app setup are deleted; their entries in the history stay, without the name. The dialog says so before you confirm.

## Profile and language

Open the menu at the top right and choose **Profile** to change your name and the **language** of the app, and to manage how you sign in (passkeys, authenticator app; see [Sign-in and security](Sign-in-and-security.md)). Every person chooses their own language.

Available languages: English (the main language), Deutsch, Español, Português and Français. Until a person chooses one, the app uses the browser's language if it is one of these, otherwise English. The sign-in pages always follow the browser's language.
