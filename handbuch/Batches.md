# Batches

A **batch** records how much of a [product](Products.md) you have: a number of packages that share one best-before date. If you buy six packs of oats today and still have two older ones, that is two batches of the same product.

## Adding a batch

There are several ways. As long as there is no product yet, **Add batch** leads to the form for a new product, where the packages are entered on the same page.

- On the **Batches** page, choose **Add batch** and pick the product.
- On a product's page (tap it in the product list), choose **Add batch** in the **Batches** section.
- While creating a product, with **Put into stock right away** (see [Products](Products.md)).
- After [scanning](Scanning.md) a barcode.

| Field | Required | Description |
|---|---|---|
| Product | yes | One of your household's products (only on the Batches page) |
| Packages | yes | How many packages with the same best-before date, 1 to 10,000 |
| Best before | no | The date printed on the package. Leave it empty for things without a date, such as salt or sugar. Dates already in the past are allowed. |
| Location | no | Where the packages are kept, one of the household's [locations](Locations.md); **+** adds a new one |
| Note | no | Anything worth knowing, e.g. "on offer" (up to 150 characters) |

## Expiry status

Each batch gets a status from its best-before date and the household's ["eat soon" window](Household.md) (60 days unless you change it):

| Status | Meaning | Colour |
|---|---|---|
| Expired | the date has passed | red |
| Eat soon | the date is today or within the "eat soon" window | signal orange |
| Fresh | the date is further away | olive |
| No date | no best-before date recorded | grey |

The lists show the date with the status colour and an icon, and the status in words below it.

## The Batches page

- All batches of the household, **earliest best-before date first**; batches without a date come last. What you should eat next is at the top.
- On a phone, each row shows the product with the amount, location and note underneath (e.g. `4 × 500 g · Cellar shelf`), and the date on the right. Tap a row to edit the batch; delete it there. **Take out** [records packages leaving the supply](History.md).
- Search finds the product name, brand and barcode. The filters narrow the list to one status (for example **Eat soon** or **Expired**) one [location](Locations.md) or one product.

## On the product page

The **Batches** section below the product form lists the product's batches, with their location under the amount. Tap a row or the pencil to edit a batch in a dialog; **Take out** records packages leaving the supply, the bin deletes the batch (on a phone, tap the row to edit). Deleting a product also deletes its batches; the dialog says how many packages that affects.

The product list shows **In stock**: the number of packages over all batches of each product.

Every change to a batch's packages is recorded in the [history](History.md), with who made it. The [Household](Household.md#stock-against-target) page compares the stock with the targets; expired batches are not counted there.
