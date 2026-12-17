(function (global) {
    "use strict";

    const number = value => Number(value) || 0;
    const roundValue = (value, digits = 6) => {
        const scale = 10 ** digits;
        const numericValue = number(value);
        const scaled = Math.abs(numericValue) * scale;
        return Math.sign(numericValue) * Math.round(scaled + scaled * Number.EPSILON) / scale;
    };
    const token = value => String(value || "").trim().toUpperCase();
    const roundOrderTotal = (total, rule) => {
        const raw = roundValue(total, 6);
        switch (token(rule)) {
            case "UP": return Math.ceil(raw);
            case "DOWN": return Math.floor(raw);
            case "NEAREST": return roundValue(raw, 0);
            default: return roundValue(total, 2);
        }
    };

    const invoiceTotalAfterDiscount = (master, discount, settings) => {
        const savedTotal = number(master.GRAND_TOTAL);
        const savedDiscount = number(master.CASH_DISC_AMOUNT);
        if (roundValue(savedDiscount, 2) === roundValue(discount, 2)) {
            return savedTotal;
        }
        const taxable = number(master.TAXABLE_VALUE);
        const nextDiscount = master.TAXABLE_VALUE == null ? discount : Math.min(discount, Math.max(0, taxable + savedDiscount));
        // The stored totals include existing charges and discounts, and ROUND_OFF is raw minus rounded.
        const taxFactor = token(settings.CASH_DISCOUNT_CALCULATION_MODE) === "BEFORE_TAX" && taxable > 0
            ? 1 + number(master.TAX_AMOUNT) / taxable
            : 1;
        const raw = savedTotal + number(master.ROUND_OFF) + (savedDiscount - nextDiscount) * taxFactor;
        return roundOrderTotal(Math.max(0, raw), settings.ROUND_OFF_RULE);
    };

    const isExclusive = (setting, productTaxMode) => token(setting) === "EXCLUSIVE"
        || (token(setting) === "PRODUCT" && ["E", "EXCLUSIVE"].includes(token(productTaxMode)));

    const rates = item => {
        let tax = Math.max(0, roundValue(item.TAX_PERCENTAGE));
        const gst = Math.max(0, roundValue(item.GST_PERCENTAGE));
        const vatRate = item.VAT_PERCENTAGE != null && item.VAT_PERCENTAGE !== "" ? item.VAT_PERCENTAGE : item.VAT_TAX_PERCENTAGE;
        const vat = Math.max(0, roundValue(vatRate));
        const cess = Math.max(0, roundValue(item.CESS_PERCENTAGE));
        // Item master forms also store the GST or VAT rate in TAX_PERCENTAGE.
        if (tax === gst || tax === vat) {
            tax = 0;
        }
        return {tax, gst, vat, cess, total: roundValue(tax + gst + vat + cess)};
    };

    const exclusiveFromInclusive = (price, rate) => roundValue(Math.max(0, number(price)) / (1 + rate / 100));
    const prices = (priceIncl, priceExcl, rate, exclusive) => {
        let incl = Math.max(0, roundValue(priceIncl));
        let excl = Math.max(0, roundValue(priceExcl));
        if (exclusive) {
            if (!excl) {
                excl = exclusiveFromInclusive(incl, rate);
            }
            incl = roundValue(excl * (1 + rate / 100));
        } else {
            if (!incl) {
                incl = roundValue(excl * (1 + rate / 100));
            }
            excl = exclusiveFromInclusive(incl, rate);
        }
        return {incl, excl, price: exclusive ? excl : incl, exclusive};
    };

    const firstPositive = (...values) => values.map(number).find(value => value > 0) || 0;
    const productPrices = (product, setting) => {
        const exclusive = isExclusive(setting, product.TAX_CAL_TYPE);
        const rate = rates(product).total;
        const override = number(product.RMS_MENU_PRICE_OVERRIDE);
        const fixed = token(product.RMS_MENU_PRICE_MODE) === "FIXED" && override > 0;
        if (fixed) {
            return {...prices(exclusive ? 0 : override, exclusive ? override : 0, rate, exclusive), fixed};
        }
        let incl = firstPositive(product.PRICE_WITH_TAX_SU, product.PRICE_INCL_TAX);
        const excl = firstPositive(product.PRICE_WITHOUT_TAX_SU, product.PRICE_EXCL_TAX);
        if (!incl && !excl) {
            incl = firstPositive(product.PRICE, product.MRP_SU);
        }
        return {...prices(incl, excl, rate, exclusive), fixed};
    };

    const toMinutes = (value, fallback) => {
        const parts = String(value || "").split(":");
        return parts.length < 2 ? fallback : number(parts[0]) * 60 + number(parts[1]);
    };
    const findPriceRule = (rules, item, mode, now = new Date()) => {
        const current = now.getHours() * 60 + now.getMinutes();
        return rules.filter(rule => {
            const pricingId = number(rule.PRICING_ID);
            const itemId = number(rule.ITEM_ID);
            if (pricingId ? pricingId !== number(item.PRICING_ID) : (itemId && itemId !== number(item.ITEM_ID))) {
                return false;
            }
            const delivery = token(rule.DELIVERY_MODE || "ALL");
            const days = String(rule.DAYS_OF_WEEK ?? "0,1,2,3,4,5,6").split(",").map(day => day.trim()).filter(Boolean);
            if ((delivery !== "ALL" && delivery !== mode) || (days.length && !days.includes(String(now.getDay())))) {
                return false;
            }
            const start = toMinutes(rule.START_TIME, 0);
            const end = toMinutes(rule.END_TIME, 1439);
            return start <= end ? current >= start && current <= end : current >= start || current <= end;
        }).sort((a, b) => number(a.SORT_ORDER) - number(b.SORT_ORDER) || number(a.ID) - number(b.ID))[0];
    };

    const rulePrice = (regular, rule) => {
        const type = token(rule.DISCOUNT_TYPE || "PERCENTAGE");
        const value = Math.max(0, number(rule.DISCOUNT_VALUE));
        if (type === "FIXED_PRICE") {
            return roundValue(value);
        }
        const discount = type === "AMOUNT" ? value : regular * value / 100;
        return roundValue(Math.max(0, regular - discount));
    };

    const itemIsExclusive = (item, setting) => number(item.ID) > 0 && token(item.IS_INCLUSIVE_OF_TAX)
        ? token(item.IS_INCLUSIVE_OF_TAX) === "NO"
        : isExclusive(setting, item.TAX_CAL_TYPE);

    const applyLinePriceRule = (item, product, settings, rules, mode) => {
        if (number(item.ID) > 0) {
            return;
        }
        const setting = settings.TAX_CALCULATION_MODE;
        if (product) {
            const rate = rates(product);
            Object.assign(item, {
                TAX_CAL_TYPE: product.TAX_CAL_TYPE || "I",
                TAX_PERCENTAGE: rate.tax, GST_PERCENTAGE: rate.gst, VAT_TAX_PERCENTAGE: rate.vat, CESS_PERCENTAGE: rate.cess
            });
        }
        const exclusive = itemIsExclusive(item, setting);
        const rate = rates(item).total;
        const regular = product ? productPrices(product, setting)
            : prices(item.REGULAR_PRICE_INCL_TAX, item.REGULAR_PRICE_EXCL_TAX, rate, exclusive);
        const rule = !regular.fixed && number(settings.HAPPY_HOUR_AUTO_APPLY ?? 1) > 0
            ? findPriceRule(rules, item, mode) : null;
        const ruled = rule ? rulePrice(regular.price, rule) : 0;
        const base = rule ? prices(exclusive ? 0 : ruled, exclusive ? ruled : 0, rate, exclusive) : regular;
        Object.assign(item, {
            REGULAR_PRICE_INCL_TAX: regular.incl, REGULAR_PRICE_EXCL_TAX: regular.excl,
            BASE_PRICE: base.price, BASE_PRICE_INCL_TAX: base.incl, BASE_PRICE_EXCL_TAX: base.excl,
            RMS_PRICE_RULE_ID: rule ? number(rule.ID) : 0, RMS_PRICE_RULE_NAME: rule ? String(rule.RULE_NAME || "") : ""
        });
    };

    const amountFields = [
        "TAX_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "VAT_AMOUNT", "CESS_AMOUNT", "CESS_VALUE",
        "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE", "TOTAL_GST_AMOUNT",
        "TOTAL_VAT_AMOUNT", "TOTAL_CESS_AMOUNT", "TOTAL_TAX", "MRP_TOTAL", "BILLED_AMOUNT",
        "BILLED_AMOUNT_INCL_TAX", "BILLED_AMOUNT_EXCL_TAX", "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX", "ITEM_TOTAL_EXCL_TAX",
        "TOTAL_AMOUNT", "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "COST_TOTAL", "COST_TOTAL_INCL_TAX",
        "COST_TOTAL_EXCL_TAX", "PROFIT_AMOUNT"
    ];
    const savedLines = new WeakMap();
    const scaleSavedAmounts = (item, quantity) => {
        if (!savedLines.has(item)) {
            const qty = number(item.QNTY_BILLED) || number(item.QNTY);
            const amounts = Object.fromEntries(amountFields.filter(field => item[field] != null).map(field => [field, item[field]]));
            savedLines.set(item, {qty, amounts});
        }
        const saved = savedLines.get(item);
        if (saved.qty <= 0) {
            return;
        }
        const ratio = quantity / saved.qty;
        Object.keys(saved.amounts).forEach(field => {
            item[field] = roundValue(number(saved.amounts[field]) * ratio);
        });
    };

    const updateOrderLine = (item, qty, setting) => {
        const quantity = Math.max(0, roundValue(qty));
        if (number(item.ID) > 0) {
            scaleSavedAmounts(item, quantity);
            return;
        }
        const rate = rates(item);
        const exclusive = isExclusive(setting, item.TAX_CAL_TYPE);
        const unitPrices = prices(item.PRICE_INCL_TAX, item.PRICE_EXCL_TAX, rate.total, exclusive);
        let {incl} = unitPrices;
        const {excl} = unitPrices;
        const includedTax = Math.max(0, roundValue(incl - excl));
        const component = componentRate => roundValue(exclusive ? excl * componentRate / 100
            : (rate.total > 0 ? includedTax * (componentRate / rate.total) : 0));
        const tax = component(rate.tax);
        const gst = component(rate.gst);
        const vat = component(rate.vat);
        const cess = component(rate.cess);
        const unitTax = roundValue(tax + gst + vat + cess);
        if (exclusive) {
            incl = roundValue(excl + unitTax);
        }
        const price = exclusive ? excl : incl;
        const totalIncl = roundValue(quantity * incl);
        const totalExcl = roundValue(quantity * excl);
        const totalTax = roundValue(quantity * unitTax);
        const storedCostIncl = roundValue(item.COST_INCL_TAX ?? item.COST);
        const storedCostExcl = roundValue(item.COST_EXCL_TAX);
        const costPair = prices(storedCostIncl, storedCostExcl, rate.total, !storedCostIncl);
        const costIncl = storedCostIncl || costPair.incl;
        const costExcl = storedCostExcl || costPair.excl;

        Object.assign(item, {
            PRICE: price, PRICE_INCL_TAX: incl, PRICE_EXCL_TAX: excl, IS_INCLUSIVE_OF_TAX: exclusive ? "NO" : "YES",
            TAX_AMOUNT: tax, CGST_AMOUNT: roundValue(gst / 2), SGST_AMOUNT: roundValue(gst / 2), IGST_AMOUNT: gst,
            VAT_AMOUNT: vat, CESS_AMOUNT: cess, CESS_VALUE: cess,
            TOTAL_TAX_AMOUNT: totalTax, TOTAL_TAX: totalTax,
            TOTAL_CGST_VALUE: roundValue(quantity * (gst / 2)), TOTAL_SGST_VALUE: roundValue(quantity * (gst / 2)),
            TOTAL_IGST_VALUE: roundValue(quantity * gst), TOTAL_GST_AMOUNT: roundValue(quantity * gst),
            TOTAL_VAT_AMOUNT: roundValue(quantity * vat), TOTAL_CESS_AMOUNT: roundValue(quantity * cess),
            TREAD_DISC_PERCENTAGE: 0, TREAD_DISC_AMOUNT: 0, CASH_DISC_PERCENTAGE: 0, CASH_DISC_AMOUNT: 0,
            TOTAL_TREAD_DISC: 0, TOTAL_TREAD_DISC_INCL_TAX: 0, TOTAL_TREAD_DISC_EXCL_TAX: 0,
            TOTAL_CASH_DISC: 0, TOTAL_CASH_DISC_INCL_TAX: 0, TOTAL_CASH_DISC_EXCL_TAX: 0, TOTAL_DISC_AMOUNT: 0,
            TREAD_DISCOUNTED_PRICE: price, TREAD_DISCOUNTED_PRICE_INCL_TAX: incl, TREAD_DISCOUNTED_PRICE_EXCL_TAX: excl,
            DISCOUNTED_PRICE: price, DISC_PRICE_INCL_TAX: incl, DISC_PRICE_EXCL_TAX: excl,
            MRP_TOTAL: roundValue(quantity * number(item.MRP)),
            BILLED_AMOUNT: totalIncl, BILLED_AMOUNT_INCL_TAX: totalIncl, BILLED_AMOUNT_EXCL_TAX: totalExcl,
            ITEM_TOTAL: totalIncl, ITEM_TOTAL_INCL_TAX: totalIncl, ITEM_TOTAL_EXCL_TAX: totalExcl,
            TOTAL_AMOUNT: totalIncl, TOTAL_AMOUNT_INCL_TAX: totalIncl, TOTAL_AMOUNT_EXCL_TAX: totalExcl,
            COST_INCL_TAX: costIncl, COST_EXCL_TAX: costExcl,
            COST_TOTAL: roundValue(quantity * costIncl), COST_TOTAL_INCL_TAX: roundValue(quantity * costIncl),
            COST_TOTAL_EXCL_TAX: roundValue(quantity * costExcl), PROFIT_AMOUNT: roundValue(totalExcl - quantity * costExcl)
        });
    };

    global.RmsTax = {rates, isExclusive, itemIsExclusive, exclusiveFromInclusive, roundValue, roundOrderTotal, invoiceTotalAfterDiscount, productPrices, prices,
        findPriceRule, rulePrice, applyLinePriceRule, updateOrderLine};
})(globalThis);
