(function ($) {
    'use strict';

    $(document).ready(function () {
        $(document).on('click', '.wpll-confirm-remove', function (e) {
            if (!confirm('Remove this user from Vegestic - Users Login Limit?')) {
                e.preventDefault();
                return false;
            }
        });

        $(document).on('click', '.wpll-confirm-logout', function (e) {
            if (!confirm('This will log out the user from all active devices. Continue?')) {
                e.preventDefault();
                return false;
            }
        });

        $(document).on('change', '.wpll-user-toggle', function () {
            var formId = $(this).attr('form');
            if (formId && document.getElementById(formId)) {
                document.getElementById(formId).submit();
            }
        });

        $('input, select, textarea').on('change', function () {
            $(this).closest('form').addClass('wpll-form-changed');
        });
    });

})(jQuery);
