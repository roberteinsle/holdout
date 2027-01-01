# Administration

The admin area at `/verwaltung` is for the person who runs an installation for others ([public installation](Installation.md#public-installation)). It answers requests for an invitation and manages households and accounts. It does not show any household's supply, equipment, printout or history.

## Access

Set `HOLDOUT_ADMIN_EMAIL` to the email address of your account (several separated by commas) and deploy. The address must belong to an existing account that has been confirmed with a sign-in link. **Administration** then appears at the bottom of the navigation and in the user menu at the top right. In the admin area, **Back to the app** is directly below the overview.

Opening the area also needs a **passkey**, even when you are already signed in to the app. There is no second account: you use the app as a family member as usual, and only `/verwaltung` asks for your fingerprint, face or device PIN. After that it stays open for 3 hours in this browser. If you signed in with the passkey just before, it does not ask again. An email link or an authenticator code is not enough. Without a passkey you are sent to your profile to set one up.

Protect the mailbox of this address well: whoever can read your sign-in links can also add a passkey to your account.

This has nothing to do with the owner role: owners manage their own household only, and everyone else gets an error page at `/verwaltung`.

## Overview

- Number of households and accounts, how many are blocked and how many addresses are not confirmed yet.
- **Change registration** decides who can create a household. Existing households keep working and can still invite people, whatever you choose:

| Choice | Effect |
|---|---|
| **Open to everyone** | Anyone can create an account and a household. |
| **By invitation only** | The default. Visitors request an invitation, and you decide. |
| **Closed** | Nobody new can create a household. The landing page stays online and says that new accounts are paused. Invitations you have already sent stay valid. |

- If registration is shown as **Off**, `HOLDOUT_OPEN_REGISTRATION` is `false` or the operator's details are missing.

## Requests for an invitation

With **By invitation only**, the landing page and the sign-in page lead to a form at `/invitation-request`: first name, last name, email address, phone number (optional) and how the person knows you. The form uses the operator's name from the [Legal](#legal) page. Nobody gets an account by sending it.

1. The person gets an email and confirms their address with the link in it. Until then, you neither see the request nor hear about it. The link is valid for 7 days; then the request is deleted.
2. You get an email, and the person gets one, too: thanks, and the invitation follows as soon as you have approved it.
3. You send the invitation or decline.

Every address in `HOLDOUT_ADMIN_EMAIL` gets an email with the person's name and a link to **Requests**. Everything else is only shown in the admin area. The number in the navigation counts new requests.

| Action | Effect |
|---|---|
| **Send invitation** | The person gets a link by email, in the language they used. It is valid for 7 days and works once. With it they create their account and household. |
| **Resend** | Sends a new link for another 7 days. The old one stops working. |
| **Decline** | The person is not told. A link that was already sent stops working. Until the request is deleted, you can still change your mind. |
| **Delete** | Removes the request right away, after a confirmation. A link that was already sent stops working, and the same address can ask again immediately. An existing account stays. |

- A request disappears as soon as the account exists. Declined requests, and invitations nobody used, are deleted after 30 days.
- Asking again with the same address changes nothing while the first request is waiting for your answer, invited or declined. If the address is not confirmed yet, a new request replaces the first and sends a new link, so there is nothing to delete. Someone who already has an account gets a sign-in link instead. The page always gives the same answer.
- Requests are limited to 5 per minute and 10 per day per IP address, 5 per hour and 10 per day per email address and 30 per hour in total. A hidden form field catches simple bots.

## Legal

The **Legal** page fills the legal notice (`/legal-notice`), the terms of use (`/terms`) and the privacy policy (`/privacy`):

- **Operator:** name, postal address, email address and, optionally, a phone number.
- **Providers:** hosting and sending emails, with company name and address. The **Cloudflare** switch adds a paragraph to the privacy policy; use it when the domain runs through the Cloudflare proxy. The number of days for database backups must match your backup settings.
- **Landing page:** optionally, the address of a guide for setting up a server. The landing page then links it under **Host it yourself**.
- **Your own text** before and after the standard text of each page, in German and English, with simple formatting. HTML is not allowed. If only one language is filled in, everyone sees that one.

Changes are online as soon as you save. The form starts with the values from the environment (`HOLDOUT_OPERATOR_*` and so on). After the first save, only what is saved here counts and the variables have no effect any more.

The standard texts describe what the app does and cannot be edited here, so that they stay correct when the app changes. They are templates, not legal advice; the [Installation](Installation.md#public-installation) page lists what they promise.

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
