(function () {
    "use strict";
    /* declare global variables within the class */
    var uiVoucherTypesTable,
        uiVoucherTypesDatatable;

    /* private ajax function that will send request to backend */
    function _ajax(oParams, fnCallback, uiBtn) {
        if (platform.var_check(oParams)) {
            var oAjaxConfig = {
                "type": oParams.type,
                "data": oParams.data,
                "url": oParams.url,
                "token": platform.config('csrf.token'),
                "beforeSend": function () {
                    /* check if there is a button to add spinner */
                    if (platform.var_check(uiBtn)) {
                        platform.show_spinner(uiBtn, true);
                    }
                },
                "success": function (oData) {
                    console.log(oData);
                    if (typeof(fnCallback) == 'function') {
                        fnCallback(oData);
                    }
                },
                "complete": function () {
                    /* check if there is a button to remove spinner */
                    if (platform.var_check(uiBtn)) {
                        platform.show_spinner(uiBtn, false);
                    }
                }
            };

            return platform.CentralAjax.ajax(oAjaxConfig);
        }
    }

    /*
     * This js file will only contain voucher type events
     *
     * */
    CPlatform.prototype.voucher_type = {

        initialize: function () {
            /* assign a value to the global variable within this class */
            uiVoucherTypesTable = $('#voucher-types-table');
            uiVoucherTypesDatatable = null;

            uiVoucherTypesDatatable = platform.voucher_type.initialize_datatable();

            /* delete voucher type button ajax */
            $('body').on('click', '.delete-voucher-type-btn', function (e) {
                e.preventDefault();
                var self = $(this);
                /* open confirmation modal */
                swal({
                    title: "Are you sure?",
                    text: "Are you sure you want to delete this record?",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Yes, delete it!",
                    closeOnConfirm: false,
                    closeOnCancel: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: true
                }, function (isConfirm) {
                    /* if confirmed, send request ajax */
                    if (isConfirm) {
                        var oParams = {
                            'data': {'code': self.attr('data-voucher-type-code')},
                            'url': self.attr('data-voucher-type-route')
                        };
                        platform.delete.delete(oParams, function (oData) {
                            /* check return of ajax */
                            if (platform.var_check(oData)) {
                                /* check status if success */
                                if (oData.status > 0) {
                                    /* if status is true, render success messages */
                                    if (platform.var_check(oData.message)) {
                                        for (var x in oData.message) {
                                            var message = oData.message[x];
                                            swal({
                                                'title': "Deleted!",
                                                'text': message,
                                                'type': "success"
                                            }, function () {
                                                if (platform.var_check(uiVoucherTypesDatatable)) {
                                                    uiVoucherTypesDatatable.row(self.parents('tr:first')).remove();
                                                }

                                                uiVoucherTypesDatatable = platform.voucher_type.initialize_datatable();

                                                /* check if there are other voucher types to hide the table header and show the no voucher types found */
                                                if ($('tr[data-voucher-type-code]').length == 0) {
                                                    $('.voucher-type-empty').removeClass('johnCena');
                                                    $('.table-responsive').addClass('johnCena');
                                                }
                                            });
                                        }
                                    }
                                }
                                else {
                                    /* if status is false, render error messages */
                                    if (platform.var_check(oData.message)) {
                                        for (var x in oData.message) {
                                            var message = oData.message[x];
                                            swal({
                                                'title': "Error!",
                                                'text': message,
                                                'type': "error"
                                            }, function () {

                                            });
                                        }
                                    }
                                }
                            }
                        }, self);
                    }
                });
            });
        },

        initialize_datatable: function () {
            if (platform.var_check(uiVoucherTypesDatatable)) {
                uiVoucherTypesDatatable.destroy();
            }

            /* voucher types table initialize datatable */
            uiVoucherTypesDatatable = uiVoucherTypesTable.DataTable({
                "order": [[0, "asc"]],
                "paging": true,
                "pageLength": 10,
                "lengthMenu": [[10, 20, 30, -1], [10, 20, 30, 'All']],
                "ordering": true,
                "info": true,
                "searching": true,
                "aoColumnDefs": [{
                    'bSortable': false,
                    'aTargets': [6] // Making the last column (Last Rev Date) non-sortable
                }]
            });

            return uiVoucherTypesDatatable;
        },
    }

}());

/* run initialize function on load of window */
$(window).on('load', function () {
    platform.voucher_type.initialize();
}); 