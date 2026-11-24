/**
 * BookPress Storefront - Sort/filter auto-submit
 * Handles select auto-submit for catalog sort controls.
 */
(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var selects = document.querySelectorAll('select[data-bp-sort]');
        selects.forEach(function (sel) {
            sel.addEventListener('change', function () {
                if (sel.form) {
                    sel.form.submit();
                }
            });
        });
    });
})();