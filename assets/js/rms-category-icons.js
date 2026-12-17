(function (global) {
    "use strict";

    const icons = [
        "ti-apple", "ti-bottle", "ti-bread", "ti-burger", "ti-cake", "ti-coffee",
        "ti-cookie", "ti-egg", "ti-fish", "ti-glass", "ti-ice-cream-2",
        "ti-meat", "ti-mushroom", "ti-pepper", "ti-pizza", "ti-salad", "ti-soup"
    ];

    function forCategory(name) {
        const category = String(name == null ? "" : name).trim().toLowerCase();
        if (!category) {
            return "ti ti-category";
        }
        // Keep each category's icon consistent when the same catalog is rendered again.
        let hash = 0;
        for (let index = 0; index < category.length; index += 1) {
            hash = (Math.imul(hash, 31) + category.charCodeAt(index)) >>> 0;
        }
        return "ti " + icons[hash % icons.length];
    }

    global.RmsCategoryIcons = {forCategory};
})(window);
