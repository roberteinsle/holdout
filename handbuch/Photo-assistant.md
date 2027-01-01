# Fill in from photos

Take photos of a package instead of typing: an AI model reads what is printed on it and fills in the form. This is optional. Without it everything works as described under [Scanning](Scanning.md) and [Products](Products.md).

Holdout has no AI access of its own. Every person connects **their own account at [OpenRouter](https://openrouter.ai)**, a service that gives access to many AI models with one key, chooses a model and pays OpenRouter directly.

## Connecting your account

1. Create an account at openrouter.ai and add some credit.
2. Create a key there under **Keys**. Give it a small spending limit, so that a lost key cannot cost much.
3. In Holdout open **Profile → Fill in from photos → Connect account**, paste the key, choose a model and agree that your photos are sent to OpenRouter.

Holdout checks the key right away. Keys that manage an OpenRouter account are refused, because they can do far more than ask a model.

**Which model?** Small, inexpensive models are usually enough. The list has the models that read photos, answer in a fixed format and are offered without storing requests, the most popular first. The price next to each is an estimate for two photos; models that "think" before they answer can cost more.

The connection is personal: others in your household neither see nor use it. Each of them can connect their own account.

## Filling in a form

**Fill in from photos** is at the top of **Add product** and **Add batch**.

| Form | Photos | What is filled in |
|---|---|---|
| Add product | up to 3: the front first, then size and best-before date if they are printed elsewhere | name, brand, category, package size, best-before date, barcode |
| Add batch | the best-before date, close and sharp | best-before date |

- While the photos are read, the dialog says so; this can take a moment.
- Only **empty** fields are filled in. What you typed, or what the barcode lookup found, stays.
- The photo of the front becomes the product photo if there is none yet.
- If only month and year are printed, the last day of that month is used.
- Values that cannot be right are left out, for example a barcode with a wrong check digit or a date that does not exist.
- A message lists what was filled in and what was not readable. The number of packages is always yours to enter.
- Nothing is saved until you choose **Save**. **AI makes mistakes: compare everything with the package, above all the date.**

## What is sent

- Your photos, scaled down and without hidden data such as the place where they were taken, and the question what is printed on the package. Not your name, your email address or your supply.
- From the Holdout server to OpenRouter (USA), and from there to the provider of the chosen model. Holdout only allows providers that do not store requests and do not use them for training.
- Photograph only the package, not people or documents.

Holdout deletes the photos right after they were read (except the one kept as product photo), and abandoned ones with the daily [cleanup](Sign-in-and-security.md#automatic-cleanup).

## Changing or removing the key

**Profile → Fill in from photos → Change key or model.** The key is stored encrypted and never shown again; you only see its last four characters. **Remove key** deletes it from Holdout and withdraws your consent. To make the key itself invalid, delete it at openrouter.ai, too. Deleting your account deletes the key as well. The data export names the model but not the key.

## When it does not work

| Message | What helps |
|---|---|
| Your credit is used up, or the limit of your key is reached | Add credit at OpenRouter or raise the limit of the key |
| OpenRouter does not accept your key any more | Enter a new key |
| The chosen AI model cannot read these photos right now | Try again, or choose another model |
| Too many photos in a short time | Wait a minute; 6 readings per minute and 200 per day are possible |
