/**
 * AppDialog - Custom alerts, confirms, and toasts (replaces native alert/confirm)
 */
(function (global) {
    'use strict';

    var overlay = null;
    var resolveFn = null;
    var isConfirm = false;

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function getIcon(type) {
        var icons = {
            info: 'fa-info-circle',
            success: 'fa-check-circle',
            warning: 'fa-exclamation-triangle',
            error: 'fa-times-circle',
            confirm: 'fa-question-circle'
        };
        return icons[type] || icons.info;
    }

    function getTitle(type) {
        var titles = {
            info: 'Notice',
            success: 'Success',
            warning: 'Warning',
            error: 'Error',
            confirm: 'Confirm'
        };
        return titles[type] || titles.info;
    }

    function ensureOverlay() {
        if (overlay) return overlay;

        overlay = document.createElement('div');
        overlay.className = 'app-dialog-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML =
            '<div class="app-dialog-box">' +
                '<div class="app-dialog-header"></div>' +
                '<div class="app-dialog-body"></div>' +
                '<div class="app-dialog-footer"></div>' +
            '</div>';

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay && !overlay.dataset.static) {
                closeDialog(false);
            }
        });

        document.body.appendChild(overlay);
        ensureToastContainer();
        return overlay;
    }

    function ensureToastContainer() {
        if (document.getElementById('app-toast-container')) return;
        var container = document.createElement('div');
        container.id = 'app-toast-container';
        container.className = 'app-toast-container';
        document.body.appendChild(container);
    }

    function closeDialog(result) {
        if (!overlay) return;
        overlay.classList.remove('is-visible');
        document.body.style.overflow = '';

        var fn = resolveFn;
        resolveFn = null;
        isConfirm = false;

        setTimeout(function () {
            if (fn) fn(result);
        }, 200);
    }

    function showDialog(options) {
        options = options || {};
        var type = options.type || 'info';
        var message = options.message || '';
        isConfirm = !!options.confirm;

        ensureOverlay();
        overlay.dataset.static = options.backdrop === 'static' ? '1' : '';

        var header = overlay.querySelector('.app-dialog-header');
        var body = overlay.querySelector('.app-dialog-body');
        var footer = overlay.querySelector('.app-dialog-footer');

        header.className = 'app-dialog-header ' + (isConfirm ? 'confirm' : type);
        header.innerHTML = '<i class="fa ' + getIcon(isConfirm ? 'confirm' : type) + '"></i> ' + escapeHtml(options.title || getTitle(isConfirm ? 'confirm' : type));

        body.innerHTML = '<p class="mb-0">' + escapeHtml(message) + '</p>';

        footer.innerHTML = '';

        if (isConfirm) {
            var cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'app-dialog-btn app-dialog-btn-secondary';
            cancelBtn.textContent = options.cancelText || 'Cancel';
            cancelBtn.addEventListener('click', function () { closeDialog(false); });

            var okBtn = document.createElement('button');
            okBtn.type = 'button';
            okBtn.className = 'app-dialog-btn app-dialog-btn-primary';
            okBtn.textContent = options.confirmText || 'OK';
            okBtn.addEventListener('click', function () { closeDialog(true); });

            footer.appendChild(cancelBtn);
            footer.appendChild(okBtn);
        } else {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'app-dialog-btn app-dialog-btn-primary';
            btn.textContent = options.okText || 'OK';
            btn.addEventListener('click', function () { closeDialog(true); });
            footer.appendChild(btn);
        }

        document.body.style.overflow = 'hidden';
        overlay.classList.add('is-visible');

        return new Promise(function (resolve) {
            resolveFn = resolve;
        });
    }

    var AppDialog = {
        alert: function (message, options) {
            options = options || {};
            options.message = message;
            options.type = options.type || 'info';
            options.confirm = false;

            return showDialog(options).then(function () {
                if (typeof options.onClose === 'function') {
                    options.onClose();
                }
            });
        },

        confirm: function (message, options) {
            options = options || {};
            options.message = message;
            options.confirm = true;
            options.backdrop = options.backdrop || 'static';

            return showDialog(options);
        },

        toast: function (message, type, duration, options) {
            options = options || {};
            if (typeof type === 'object') {
                options = type;
                type = 'info';
            }
            if (typeof duration === 'object') {
                options = duration;
                duration = undefined;
            }
            type = type || options.type || 'info';
            duration = duration !== undefined ? duration : (options.duration !== undefined ? options.duration : 4000);

            var container = null;
            if (options.anchor) {
                var anchorEl = document.querySelector(options.anchor);
                if (anchorEl) {
                    container = anchorEl.querySelector('.app-toast-container--anchored');
                    if (!container) {
                        container = document.createElement('div');
                        container.className = 'app-toast-container app-toast-container--anchored';
                        anchorEl.appendChild(container);
                    } else {
                        container.innerHTML = '';
                    }
                }
            }
            if (!container) {
                ensureToastContainer();
                container = document.getElementById('app-toast-container');
            }

            var toast = document.createElement('div');
            toast.className = 'app-toast ' + type + (options.anchor ? ' app-toast--anchored' : '');
            toast.innerHTML =
                '<i class="fa ' + getIcon(type) + ' app-toast-icon"></i>' +
                '<span class="app-toast-message">' + escapeHtml(message) + '</span>' +
                '<button type="button" class="app-toast-close" aria-label="Close">&times;</button>';

            var closeToast = function () {
                toast.classList.add('is-hiding');
                setTimeout(function () {
                    if (toast.parentNode) toast.parentNode.removeChild(toast);
                }, 300);
            };

            toast.querySelector('.app-toast-close').addEventListener('click', closeToast);
            container.appendChild(toast);

            if (duration > 0) {
                setTimeout(closeToast, duration);
            }
        },

        init: function () {
            document.addEventListener('click', function (e) {
                var el = e.target.closest('[data-confirm]');
                if (!el) return;

                e.preventDefault();
                e.stopPropagation();

                var message = el.getAttribute('data-confirm') || 'Are you sure?';
                var href = el.getAttribute('href');
                var form = el.closest('form');

                AppDialog.confirm(message, { backdrop: 'static' }).then(function (ok) {
                    if (!ok) return;
                    if (href && href !== '#') {
                        window.location.href = href;
                    } else if (form) {
                        form.submit();
                    } else if (el.dataset.submitForm) {
                        document.getElementById(el.dataset.submitForm).submit();
                    }
                });
            });

            var flash = document.getElementById('app-dialog-flash');
            if (flash && flash.dataset.message) {
                AppDialog.alert(flash.dataset.message, {
                    type: flash.dataset.type || 'info',
                    onClose: function () {
                        if (flash.dataset.redirect) {
                            window.location.href = flash.dataset.redirect;
                        }
                    }
                });
            }
        }
    };

    global.AppDialog = AppDialog;

    global.showAlert = function (msg, type, onClose) {
        return AppDialog.alert(msg, { type: type || 'info', onClose: onClose });
    };

    global.showConfirm = function (msg, onConfirm, onCancel) {
        return AppDialog.confirm(msg, { backdrop: 'static' }).then(function (ok) {
            if (ok && typeof onConfirm === 'function') onConfirm();
            if (!ok && typeof onCancel === 'function') onCancel();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', AppDialog.init);
    } else {
        AppDialog.init();
    }
})(window);
