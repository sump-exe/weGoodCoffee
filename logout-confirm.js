(function () {
    'use strict';

    var dialog = document.createElement('dialog');
    dialog.className = 'logout-confirm-dialog';
    dialog.setAttribute('aria-labelledby', 'logoutConfirmTitle');
    dialog.innerHTML = '<form method="dialog"><h2 id="logoutConfirmTitle">Log out?</h2><div class="logout-confirm-actions"><button class="logout-confirm-cancel" value="cancel">Cancel</button><button class="logout-confirm-okay" value="confirm">Okay</button></div></form>';
    document.body.append(dialog);

    var pendingForm = null;

    dialog.addEventListener('close', function () {
        var form = pendingForm;
        pendingForm = null;

        if (dialog.returnValue !== 'confirm' || !form) {
            return;
        }

        form.dataset.logoutConfirmed = 'true';
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });

    document.querySelectorAll('form[action$="logout.php"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.logoutConfirmed === 'true') {
                delete form.dataset.logoutConfirmed;
                return;
            }

            event.preventDefault();
            if (!dialog.open) {
                pendingForm = form;
                dialog.showModal();
            }
        });
    });
}());
