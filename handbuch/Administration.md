# Administration

The admin area at `/verwaltung` is for the person who runs an installation with [open registration](Installation.md#open-registration). It manages households and accounts. It does not show any household's supply, equipment, printout or history.

## Access

Set `HOLDOUT_ADMIN_EMAIL` to the email address of your account (several separated by commas) and deploy. The address must belong to an existing account that has been confirmed with a sign-in link. **Administration** then appears at the bottom of the navigation and in the user menu at the top right. In the admin area, **Back to the app** is directly below the overview.

Opening the area also needs a **passkey**, even when you are already signed in to the app. There is no second account: you use the app as a family member as usual, and only `/verwaltung` asks for your fingerprint, face or device PIN. After that it stays open for 3 hours in this browser. If you signed in with the passkey just before, it does not ask again. An email link or an authenticator code is not enough. Without a passkey you are sent to your profile to set one up.

Protect the mailbox of this address well: whoever can read your sign-in links can also add a passkey to your account.

This has nothing to do with the owner role: owners manage their own household only, and everyone else gets an error page at `/verwaltung`.

## Overview

- Number of households and accounts, how many are blocked and how many addresses are not confirmed yet.
- **Pause registration** stops new households right away. Existing households keep working and can still invite people. The landing page stays online and says that new accounts are paused. **Open registration** ends the pause.
- If registration is shown as **Off**, `HOLDOUT_OPEN_REGISTRATION` is `false` or the operator's details are missing.

## Legal

The **Legal** page fills the legal notice (`/legal-notice`), the terms of use (`/terms`) and the privacy policy (`/privacy`):

- **Operator:** name, postal address, email address and, optionally, a phone number.
- **Providers:** hosting and sending emails, with company name and address. The **Cloudflare** switch adds a paragraph to the privacy policy; use it when the domain runs through the Cloudflare proxy. The number of days for database backups must match your backup settings.
- **Your own text** before and after the standard text of each page, in German and English, with simple formatting. HTML is not allowed. If only one language is filled in, everyone sees that one.

Changes are online as soon as you save. The form starts with the values from the environment (`HOLDOUT_OPERATOR_*` and so on). After the first save, only what is saved here counts and the variables have no effect any more.

The standard texts describe what the app does and cannot be edited here, so that they stay correct when the app changes. They are templates, not legal advice; the [Installation](Installation.md#open-registration) page lists what they promise.

## Households and accounts

| Action | Effect |
|---|---|
| **Block** | The person, or everyone in the household, is signed out with their next click and cannot sign in. After a sign-in attempt they see that the account is blocked and your contact address. Nothing is deleted. |
| **Unblock** | They can sign in again. |
| **Delete account** | Deletes the account. If nobody else is in the household, the household goes with it. The only owner of a household with other people cannot be deleted. |
| **Delete household** | Deletes the household with its supply, photos and all accounts, after you type its name. |

Deleting needs a sign-in within the last 3 hours. You cannot block or delete your own account or household here; use your [Profile](Sign-in-and-security.md) page for that.

Blocking does not remove an offline copy that is already on someone's phone; it only contains their own supply.

Each action is written to the server log with ids, without names or addresses.
