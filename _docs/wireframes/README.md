# RevitalLine Cart – handoff for Cursor

Source: price book RVTPS-2 (eff. 05/01/2026), "RevitalLiine Data Storefront.xlsx" in Drive > RevitalLine Products.

## Files
- wireframe/ – canvas.json, Main.dc.html (landing), ProductLine.dc.html, ProductLineXL.dc.html. Open the .dc.html files as layout/content reference (grid columns, groups, copy). They use a wireframe runtime, not production code.
- products.csv – one row per simple product. SKU = Eclipse part number. woo_category = category slug per line. Import with WooCommerce CSV importer (map sku, name, regular_price, category).

## Build notes
- Landing page: 2 line cards -> /product-category/revitalline and /revitalline-xl.
- Line pages: Barn2 Product Table, columns thumb / part / SKU / price / qty, grouped by part type (Covers, End caps, Corners, Filler sleeves, Accessories), sticky "Your order" box with Add all to cart.
- Covers are priced per foot in the book ($32.21 RL, $48.34 XL); products.csv holds the per-piece price (per-foot x length).
- Images: Drive folders "RVTL Images" and "RVTL XL Images" (PNG, some very large – resize/compress for web).

## Data issues to confirm with Mestek / Peabody
1. XL end plate uses the standard line part number 57061007000 and the brochure says no end plate for XL. Left out of the XL page; included for RevitalLine only.
2. Duplicate UPC 042541150769 on RevitalLine 2" RH end cap and 4" LH end cap.
3. "XL XL" typo in some XL descriptions.
4. XL image filenames likely mislabeled: "Inside Corner 135_57062025000" (probably 57062017000) and "LH End Cap 2_57062004001" (probably 57062015000).
5. Earlier wireframe SKUs (HD-derived) were replaced with price-book numbers.
6. Still open: how orders reach Eclipse, who owns the price list, payment handling (Peabody); shipping time/cost, FAQ answers, measuring guide PDF (Mestek).
