# Sale Entry Discount & Tax System Analysis
**Analyzed Files**: 
1. [`app/req/sale_save.php`](file:///d:/BharatERP%20Project/dulonERP/app/req/sale_save.php) (Backend API Controller & Persistence Engine)
2. [`app/views/main/sale/enter/sale_with_ewaybill.php`](file:///d:/BharatERP%20Project/dulonERP/app/views/main/sale/enter/sale_with_ewaybill.php) (Frontend UI & Real-Time Calculation Engine)

---

## 1. System Overview & Architecture

The discount and tax system in dulonERP follows a **two-tier, bi-directional, tax-aware calculation model**:

```
+-----------------------------------------------------------------------+
|                         BASE UNIT PRICE (MRP / Price)                 |
+-----------------------------------------------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  TIER 1: ITEM-LEVEL TRADE DISCOUNT (TREAD_DISC)                       |
|  - Entered per line item (% or Amount)                               |
|  - Directly reduces base price before tax computation                 |
|  - Formula: TreadPriceExcl = PriceExcl - TreadDiscAmount               |
+-----------------------------------------------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  TIER 2: VOUCHER-LEVEL CASH DISCOUNT (CASH_DISC)                      |
|  - Applied at Header level (% or Total Fixed Amount)                  |
|  - Proportionally allocated across trade-discounted base values       |
|  - Formula: DiscPriceExcl = TreadPriceExcl - CashDiscAmount           |
+-----------------------------------------------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  TAX COMPUTATION (GST / VAT / CESS)                                   |
|  - Combined Rate: TotalTaxRate = TaxPercentage + CessPercentage       |
|  - Base Tax Amount: TaxAmount = DiscPriceExcl * (TaxPercentage / 100) |
|  - Cess Amount: CessAmount = DiscPriceExcl * (CessPercentage / 100)   |
+-----------------------------------------------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  STATE-WISE TAX SPLITTING (Intra-State GST vs Inter-State IGST)       |
|  - Intra-State (Buyer == Seller): CGST = TaxAmount/2, SGST = TaxAmount/2|
|  - Inter-State (Buyer != Seller): IGST = TaxAmount, CGST=0, SGST=0    |
+-----------------------------------------------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  VOUCHER GRAND TOTAL & ROUND-OFF                                      |
|  - TotalAmount = TaxableValue + TaxAmount + TotalCessValue            |
|  - GrandTotal = round(TotalAmount + ExtraCharge - Adjustments - Disc) |
|  - RoundOff = GrandTotalRaw - GrandTotal                              |
+-----------------------------------------------------------------------+
```

---

## 2. Key Components & Discount Classification

### A. Tier 1: Item-Level Trade Discount (`TREAD_DISC`)
- **Location**: Defined on item offcanvas/modal (`#TREAD_DISC_PERCENTAGE`, `#TREAD_DISC_AMOUNT`) and persisted on each `T_INV_VOUCHER` item row.
- **Scope**: Specific to an individual line item.
- **Calculation Mode**:
  - **Percentage Mode**: `TREAD_DISC_AMOUNT = PriceExcl * (TREAD_DISC_PERCENTAGE / 100)`
  - **Amount Mode**: `TREAD_DISC_PERCENTAGE = (TREAD_DISC_AMOUNT / PriceExcl) * 100`
- **Tax Base Effect**: Trade discount directly reduces the taxable base of the item prior to tax computation.

### B. Tier 2: Voucher-Level Cash Discount (`CASH_DISC`)
- **Location**: Defined at the bottom summary section of the invoice form (`#CASH_DISC_PERCENTAGE`, `#CASH_DISC_AMOUNT`) and stored in `T_INV_VOUCHER_MASTER`.
- **Scope**: Applied to the entire invoice subtotal after trade discounts are deducted.
- **Backend Handlers**:
  1. **Percentage Mode (`update_discount_p`)**:
     - Applies `CASH_DISC_PERCENTAGE` uniformly across all active line items in `T_INV_VOUCHER`.
     - `cashDiscPerUnitExcl = (CASH_DISC_PERCENTAGE / 100) * treadPriceExcl`
  2. **Fixed Amount Mode (`update_discount_amount`)**:
     - Calculates total invoice trade-discounted taxable value: `totalBaseValue = ∑(treadPriceExcl * qty)`.
     - Proportionally allocates total cash discount to each item row based on its relative weight:
       $$\text{allocatedDiscTotalEx} = \left(\frac{\text{itemBaseTotal}}{\text{totalBaseValue}}\right) \times \text{CASH\_DISC\_AMOUNT}$$
     - Derives per-unit cash discount: `cashDiscPerUnitExcl = allocatedDiscTotalEx / qty`.

---

## 3. Mathematical & Tax Formulas

### 1. Combined Tax Rate Definition
$$\text{TotalTaxRate} = \text{TaxPercentage} + \text{CessPercentage}$$

### 2. Tax-Exclusive Mode (`inclusive = false`)
$$\text{PriceExcl} = \text{Price}$$
$$\text{PriceIncl} = \text{PriceExcl} \times \left(1 + \frac{\text{TotalTaxRate}}{100}\right)$$
$$\text{TreadDiscPerUnit} = \text{PriceExcl} \times \left(\frac{\text{TreadDiscPercentage}}{100}\right)$$
$$\text{TreadPriceExcl} = \text{PriceExcl} - \text{TreadDiscPerUnit}$$
$$\text{CashDiscPerUnit} = \text{TreadPriceExcl} \times \left(\frac{\text{CashDiscPercentage}}{100}\right)$$
$$\text{DiscPriceExcl} = \text{TreadPriceExcl} - \text{CashDiscPerUnit}$$
$$\text{TaxAmountPerUnit} = \text{DiscPriceExcl} \times \left(\frac{\text{TaxPercentage}}{100}\right)$$
$$\text{CessAmountPerUnit} = \text{DiscPriceExcl} \times \left(\frac{\text{CessPercentage}}{100}\right)$$
$$\text{DiscPriceIncl} = \text{DiscPriceExcl} + \text{TaxAmountPerUnit} + \text{CessAmountPerUnit}$$
$$\text{LineTotal} = \text{DiscPriceIncl} \times \text{Quantity}$$

### 3. Tax-Inclusive Mode (`inclusive = true`)
$$\text{PriceIncl} = \text{Price}$$
$$\text{PriceExcl} = \frac{\text{PriceIncl}}{1 + \left(\frac{\text{TotalTaxRate}}{100}\right)}$$
$$\text{TreadDiscPerUnitIncl} = \text{PriceIncl} \times \left(\frac{\text{TreadDiscPercentage}}{100}\right)$$
$$\text{TreadPriceIncl} = \text{PriceIncl} - \text{TreadDiscPerUnitIncl}$$
$$\text{TreadPriceExcl} = \frac{\text{TreadPriceIncl}}{1 + \left(\frac{\text{TotalTaxRate}}{100}\right)}$$
$$\text{TreadDiscPerUnitExcl} = \text{PriceExcl} - \text{TreadDiscPerUnitExcl}$$
$$\text{CashDiscPerUnit} = \text{TreadPriceExcl} \times \left(\frac{\text{CashDiscPercentage}}{100}\right)$$
$$\text{DiscPriceExcl} = \text{TreadPriceExcl} - \text{CashDiscPerUnit}$$
$$\text{TaxAmountPerUnit} = \text{DiscPriceExcl} \times \left(\frac{\text{TaxPercentage}}{100}\right)$$
$$\text{CessAmountPerUnit} = \text{DiscPriceExcl} \times \left(\frac{\text{CessPercentage}}{100}\right)$$
$$\text{DiscPriceIncl} = \text{DiscPriceExcl} + \text{TaxAmountPerUnit} + \text{CessAmountPerUnit}$$
$$\text{LineTotal} = \text{DiscPriceIncl} \times \text{Quantity}$$

---

## 4. State-Wise Tax Splitting Logic & Master Aggregation

### A. State Code Comparison (`summary_update_sale`)
Let $S_{\text{buyer}}$ be the buyer state code (`STATE_CODE` from `VIEW_LEDGER_LIST`) and $S_{\text{seller}}$ be the seller state code (`system_settings::STATE_CODE`).

$$\text{isInterState} = (len(S_{\text{buyer}}) == 2 \land len(S_{\text{seller}}) == 2 \land S_{\text{buyer}} \neq S_{\text{seller}})$$

### B. Master Tax Breakdown Rules
- **Inter-State ($\text{isInterState} = \text{true}$)**:
  - `TAX_NAME` = `"IGST"`
  - `TOTAL_IGST_VALUE` = `TAX_AMOUNT` (sum of line item `TOTAL_TAX_AMOUNT`)
  - `TOTAL_CGST_VALUE` = `0`
  - `TOTAL_SGST_VALUE` = `0`
- **Intra-State ($\text{isInterState} = \text{false}$)**:
  - `TAX_NAME` = `"GST"`
  - `TOTAL_IGST_VALUE` = `0`
  - `TOTAL_CGST_VALUE` = `round(TAX_AMOUNT / 2, 2)`
  - `TOTAL_SGST_VALUE` = `round(TAX_AMOUNT / 2, 2)`

### C. Master Summary Totals
$$\text{TOTAL\_AMOUNT} = \text{TAXABLE\_VALUE} + \text{TAX\_AMOUNT} + \text{TOTAL\_CESS\_VALUE}$$
$$\text{GrandTotalRaw} = \text{TOTAL\_AMOUNT} + \text{EXTRA\_CHARGE} - \text{ADJUSTMENT} - \text{COUPON\_DISCOUNT} - \text{DISCOUNT\_PLAN\_DISCOUNT}$$
$$\text{GRAND\_TOTAL} = \text{round}(\text{GrandTotalRaw})$$
$$\text{ROUND\_OFF} = \text{round}(\text{GrandTotalRaw} - \text{GRAND\_TOTAL}, 2)$$

---

## 5. Data Flow & Database Persistence Schema

### A. `T_INV_VOUCHER_MASTER` (Header Table)
| Column | Description |
| :--- | :--- |
| `CASH_DISC_PERCENTAGE` | Overall cash discount percentage applied to invoice |
| `CASH_DISC_AMOUNT` | Total cash discount amount in currency |
| `TOTAL_TREAD_DISC` | Sum of all trade discounts across items |
| `TOTAL_DISC_AMOUNT` | Sum of trade discounts + cash discounts |
| `TAXABLE_VALUE` | Net taxable base sum after all discounts (`∑ TOTAL_AMOUNT_EXCL_TAX`) |
| `TAX_AMOUNT` | GST Tax sum (`∑ TOTAL_TAX_AMOUNT`) |
| `TOTAL_CESS_VALUE` | Cess Tax sum (`∑ TOTAL_CESS_AMOUNT`) |
| `TOTAL_CGST_VALUE` | Central GST (Intra-State 50% split of `TAX_AMOUNT`) |
| `TOTAL_SGST_VALUE` | State GST (Intra-State 50% split of `TAX_AMOUNT`) |
| `TOTAL_IGST_VALUE` | Integrated GST (Inter-State 100% of `TAX_AMOUNT`) |
| `TOTAL_AMOUNT` | Invoice total before extra charges (`TAXABLE_VALUE + TAX_AMOUNT + TOTAL_CESS_VALUE`) |
| `GRAND_TOTAL` | Final rounded payable amount |
| `ROUND_OFF` | Round-off delta (`GrandTotalRaw - GRAND_TOTAL`) |

### B. `T_INV_VOUCHER` (Line Item Table)
| Column | Description |
| :--- | :--- |
| `TREAD_DISC_PERCENTAGE` | Trade discount percentage on item |
| `TREAD_DISC_AMOUNT` | Per-unit trade discount amount (Excl Tax) |
| `CASH_DISC_PERCENTAGE` | Cash discount percentage allocated to item |
| `CASH_DISC_AMOUNT` | Per-unit cash discount amount (Excl Tax) |
| `TREAD_DISCOUNTED_PRICE_EXCL_TAX` | Unit price after trade discount |
| `DISCOUNTED_PRICE` / `DISC_PRICE_EXCL_TAX` | Unit price after both trade and cash discounts |
| `TAX_AMOUNT` | Per-unit GST tax amount |
| `CESS_AMOUNT` | Per-unit Cess tax amount |
| `TOTAL_TAX_AMOUNT` | Line total GST tax (`TAX_AMOUNT * QNTY`) |
| `TOTAL_CESS_AMOUNT` | Line total Cess tax (`CESS_AMOUNT * QNTY`) |
| `TOTAL_TAX` | Total line tax (`TOTAL_TAX_AMOUNT + TOTAL_CESS_AMOUNT`) |
| `TOTAL_TREAD_DISC` | Total line trade discount (`TREAD_DISC_AMOUNT * QNTY`) |
| `TOTAL_CASH_DISC` | Total line cash discount (`CASH_DISC_AMOUNT * QNTY`) |
| `TOTAL_DISC_AMOUNT` | Total line discount (`TOTAL_TREAD_DISC + TOTAL_CASH_DISC`) |
| `TOTAL_AMOUNT` | Line total inclusive of tax after all discounts |

---

## 6. End-to-End Execution Sequence

1. **Item Entry**:
   - User searches and selects product in [`sale_with_ewaybill.php`](file:///d:/BharatERP%20Project/dulonERP/app/views/main/sale/enter/sale_with_ewaybill.php).
   - `Calclute()` computes `TREAD_DISC_AMOUNT`, `TREAD_DISCOUNTED_PRICE_EXCL_TAX`, combined GST+Cess rates, and initial line totals.
   - Item row is sent to `/api/sale_save/sale` or `/api/sale_save/sale_update`.

2. **Cash Discount Input**:
   - User types value into `#CASH_DISC_PERCENTAGE` or `#CASH_DISC_AMOUNT`.
   - Frontend dynamically updates the corresponding field.
   - On `Enter` keypress, an AJAX POST request is sent to `/api/sale_save/update_discount_p` or `/api/sale_save/update_discount_amount`.

3. **Backend Processing (`sale_save.php`)**:
   - `update_discount_p()` or `update_discount_amount()` loads all line items for `MASTER_ID`.
   - Recalculates `treadPriceExcl`, `cashDiscPerUnitExcl`, `discPriceExcl`, tax amounts (`TAX_AMOUNT`, `VAT_AMOUNT`, `CESS_AMOUNT`), line totals, and profit margins.
   - Updates each `T_INV_VOUCHER` row and the `T_INV_VOUCHER_MASTER` header row.
   - Invokes `summary_update_sale($id)` and `summary_ledgers_sales($id)` to refresh ledger entries and loyalty points (`sync_loyalty_on_final_sale`).

4. **UI Synchronization**:
   - Backend returns refreshed master object.
   - Frontend calls `set_master_data()`, `load_invoice_item_list()`, `populateInvoiceTable()`, and `updateTotals()`, updating all summary labels, taxable totals, tax values, state-wise tax breakdown, and grand total.

---

## 7. Integrations & Edge Cases Handled

- **Proportional Allocation**: When cash discount is set as a fixed total amount, high-value items receive proportionally larger discount allocations than low-value items.
- **Combined Tax-Inclusive Rates**: Correctly resolves inclusive prices when items have both GST (e.g. 28%) and Cess (e.g. 12%) by dividing by $1 + \frac{28+12}{100} = 1.40$.
- **State-Wise Auto Splitting**: Automatically resolves CGST/SGST vs IGST based on buyer and seller state codes without manual user intervention.
- **Loyalty Point Exclusion**: If `EXCLUDE_DISCOUNTED_BILLS = 1` in loyalty settings, invoices containing discounts are automatically flagged to prevent earning loyalty points.
- **Round-Off System**: `GrandTotal` is rounded to the nearest whole integer, and `ROUND_OFF` captures the fractional delta.
