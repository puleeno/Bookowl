/**
 * BookPress Storefront JavaScript
 * Multi-tenant storefront interactivity
 */

(function() {
    'use strict';

    window.BookPress = window.BookPress || {
        init: function(config) {
            this.config = config || {};
            this.initTabs();
            this.initActions();
        },

        initTabs: function() {
            var tabs = document.querySelectorAll('[data-bp-tab]');
            tabs.forEach(function(tab) {
                tab.addEventListener('click', function(e) {
                    var tabName = tab.getAttribute('data-bp-tab');
                    window.BookPress.switchTab(tabName);
                });
            });
        },

        switchTab: function(tabName) {
            var pages = document.querySelectorAll('[data-bp-page]');
            pages.forEach(function(page) {
                page.style.display = 'none';
            });

            var target = document.querySelector('[data-bp-page="' + tabName + '"]');
            if (target) {
                target.style.display = 'block';
            }

            // Clean shape on a custom-domain host (/cart), prefixed on the
            // main host (/bookpress/{siteId}/cart) — mirrors StorefrontUrl.
            var prefixed = /^\/bookpress\/[^/]+(\/|$)/.test(window.location.pathname);
            var url = prefixed
                ? '/bookpress/' + (this.config.subsiteId || '') + '/' + tabName
                : '/' + tabName;
            history.pushState({}, '', url);
        },

        initActions: function() {
            var buyButtons = document.querySelectorAll('[data-bp-buy]');
            buyButtons.forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    var bookId = btn.getAttribute('data-bp-buy');
                    window.BookPress.handleBuy(bookId);
                });
            });
        },

        handleBuy: function(bookId) {
            console.log('Buy book:', bookId);
            if (this.config.onBuy) {
                this.config.onBuy(bookId);
            }
        },

        copyDomain: function(domain) {
            navigator.clipboard.writeText(domain);
            var btn = document.querySelector('[data-bp-copy-btn]');
            if (btn) {
                btn.textContent = '✓ Copied';
                setTimeout(function() {
                    btn.textContent = 'Copy';
                }, 2000);
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            if (window.bookPressConfig) {
                window.BookPress.init(window.bookPressConfig);
            }
        });
    } else {
        if (window.bookPressConfig) {
            window.BookPress.init(window.bookPressConfig);
        }
    }
})();
