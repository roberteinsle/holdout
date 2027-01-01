# Sign-in and security

Holdout has no passwords. People sign in with one of three methods:

| Method | When to use |
|---|---|
| **Passkey** | Everyday sign-in with fingerprint, face or device PIN. Recommended. |
| **Email link** | First sign-in, new device, or when no passkey is available |
| **Authenticator app** | Backup when neither a passkey nor email works |

Every user manages their methods on their **Profile** page (menu at the top right → **Profile**), below name and language.

## Email link

1. Enter your email address on the sign-in page and choose **Email me a sign-in link**.
2. Open the link from the email and tap **Sign in now**.

- A link is valid for 15 minutes and works exactly once.
- The answer is the same whether or not an account exists for the address, so the form cannot be used to find out who has an account.
- At most 5 requests per minute per address and per IP address, 15 per hour and 30 per day per address, and 50 per day per IP address.
- A sign-in link or passkey never creates an account: they only work for accounts that already exist.
- Links in emails always start with `APP_URL`.
- Opening the link only shows a button; the sign-in happens when you tap it. Email security scanners that open links automatically therefore cannot use it up.

After the first sign-in, Holdout suggests setting up a passkey.

## Passkeys

On the **Profile** page, enter a name for the device (for example "My phone") and choose **Add passkey**. The browser or password manager then stores the passkey.

To sign in, choose **Sign in with passkey** on the sign-in page. Browsers that support it also offer saved passkeys directly in the email field.

Passkeys are bound to the domain in `APP_URL`. If the domain changes, existing passkeys stop working and have to be added again.

## Authenticator app

A backup for when you cannot use a passkey and email does not arrive. It works with any TOTP app, for example Aegis, 2FAS, Google Authenticator or a password manager.

### Set up

1. On the **Profile** page, choose **Set up authenticator app**.
2. Scan the QR code with the app, or type in the key shown below it.
3. Enter the 6-digit code the app shows and choose **Confirm**.
4. Holdout shows 8 **recovery codes**. Print them or write them down and put them in your emergency folder. They are shown only once.

### Sign in

On the sign-in page, choose **Sign in with authenticator app** and enter your email address and the current 6-digit code, or one of your recovery codes.

- Each code works only once; an already used code is rejected.
- Each recovery code works once. **New recovery codes** replaces all old ones.
- Recovery codes use only unambiguous characters (no 0/O or 1/I/L).
- At most 5 attempts per minute, 20 per hour and 50 per day per address.
- A wrong code, an unknown address and an account without an authenticator app all get the same error message.
- The secret is stored encrypted with `APP_KEY`.

## Changing sign-in methods

Adding or removing a passkey, setting up or removing the authenticator app and creating new recovery codes require a recent sign-in (within the last 3 hours). A sign-in with a passkey, an email link or the authenticator app counts.

If the last sign-in is older:

- Users with a passkey are asked to confirm with it; the action then continues automatically.
- Users without a passkey are asked to sign out and sign in again with an email link.

## Your data

On the **Profile** page, **Download data** saves everything Holdout stores about you and your household as a JSON file: your account, the people, the supply, the history and the equipment. Photos are not included. Open invitations are included only for owners.

## Delete your account or household

At the bottom of the **Profile** page. Both need a recent sign-in, take effect right away and cannot be undone.

- **Delete my account** removes your account, passkeys, authenticator-app setup and sessions. The supply stays with the household; your entries in the history stay without your name. The only owner of a household with other people first makes someone else an owner on the [Family](Family.md) page.
- **Delete household** (owners only) removes the supply, the history, photos, invitations and the accounts of everyone in the household. Type the household's name to confirm. If you are the only person, this is also how you delete your account.

The offline copy on the device you use is cleared as well. On other devices, remove the app and its saved website data. Database backups still contain the data until they are overwritten.

## Automatic cleanup

Once a day, Holdout deletes expired sign-in links and invitations that expired more than 30 days ago, and photos that were uploaded in a form but never saved, after one day. Requests for an invitation go after 7 days if the email address was not confirmed, otherwise 30 days after they were declined or their invitation expired. On a [public installation](Installation.md#public-installation), it also deletes accounts whose email address was not confirmed within 7 days.
