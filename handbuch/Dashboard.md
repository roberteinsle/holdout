# Dashboard

The **Dashboard** is the start page. It answers the everyday questions at a glance: how long does the supply last, what should be eaten soon, and what happened recently. Everything is laid out for a phone, one block below the other.

## Moving around on a phone

The bar at the bottom of the screen leads to the places used most: **Start page** (this dashboard), **Supply** (products and batches), **Scan** and **Shopping**. **More** opens the full menu. On wide screens the menu is always visible on the left instead.

## Quick actions

A new household without products sees **Your household is ready** here, with **Scan the first product** and **Enter it by hand**. After that there are two big buttons at the top:

- **Scan** opens the [barcode scanner](Scanning.md): a product in stock offers taking packages out or adding a batch, a known one without stock goes straight to adding a batch, an unknown one to adding the product.
- **Add batch** opens the form for a new [batch](Batches.md).

## Supply

The large number at the top says how many days the whole supply lasts for your household. Below it are the target (e.g. **of 10 days**), the status with icon and label, and which category **runs out first**. The supply lasts only as long as that category. Then follows one line per category with its status icon (enough, too little, missing), the share of the target covered and the days it lasts. **Details** opens the [Household](Household.md#stock-against-target) page with the amounts; while anything is missing, **Shopping list** opens the [shopping list](Shopping-list.md). Expired batches are not counted. As long as nothing is recorded, the block says so instead of marking every category as missing.

## Eat soon

The batches that have **expired** or expire within the household's ["eat soon" window](Household.md), earliest date first, with the date and the [status](Batches.md#expiry-status). Batches without a date never appear here.

- **Take out** [records packages leaving the supply](History.md) right there, e.g. when you cook with them.
- Tap a row to open the batch; **All batches** opens the full list.
- Five rows are shown at a time; the selector below shows more.

When nothing expires soon, the block says so.

## Recently

The last five entries of the [history](History.md): what was added, eaten, thrown away or corrected, by whom and when. **Full history** opens the History page.

## For developers

The blocks are Filament widgets registered in the `DashboardRegistry` (`app/Registries/`): the supply block by core, the others by the Inventory module. A new module adds its own block by registering a widget there; the order comes from each widget's `$sort`.
