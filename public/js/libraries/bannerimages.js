(function () {
    "use strict";
    /* declare global variables within the class */
    var uiBannerImagesTable,
        uiCreateBannerImageForm,
        uiEditBannerImageForm,
        uiBannerImagesDatatable,
        uiInputBannerImage,
        uiRemoveImgBtn,
        uiInputFile,
        uiRemoveFileBtn,
        filler;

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

    /* private fileselect function that will check/validate files input */
    function _fileselect(element, numFiles, label, ext, filetype) {
        var input = $(element).parents('.input-group').find(':text'),
            log = numFiles > 1 ? numFiles + ' files selected' : label;
        var uiImgContainer = $(element).parents('.form-group:first').find('.img-responsive');
        var uiFileContainer = $(element).parents('.form-group:first').find('.file-anchor');

        if (element.val() == '') {
            uiImgContainer.attr('src', uiImgContainer.attr('alt'));
            uiImgContainer.parents('.zoom:first').attr('href', uiImgContainer.attr('alt'));
            uiFileContainer.attr('href', '');
            uiFileContainer.text('');
            element.closest('.form-group').find('.remove-image-btn').hide();
            element.closest('.form-group').find('.remove-file-btn').hide();
            _fileselect_error(element, input, 'File is required.');
        } else {
            if (platform.var_check(filetype) && filetype == 'file') {
                if (ext == 'jpeg' || ext == 'jpg' || ext == 'png') {
                    element.closest('.form-group').find('.help-block').remove();
                    element.closest('.form-group').removeClass('has-success has-error');
                    element.closest('.form-group').find('.remove-file-btn').show();
                    element.closest('.form-group').find('input.remove-file').val(0);

                    if (input.length) {
                        input.val(log);
                    } else {
                        if (log) {
                            console.log(log);
                        }
                    }
                } else {
                    uiFileContainer.attr('href', '');
                    uiFileContainer.text('');
                    element.closest('.form-group').find('.remove-image-btn').hide();
                    element.closest('.form-group').find('.remove-file-btn').hide();
                    _fileselect_error(element, input, 'The upload file must be a file of type: docx, doc, pdf.');
                }
            } else {
                if (ext == 'jpeg' || ext == 'jpg' || ext == 'png') {
                    element.closest('.form-group').find('.help-block').remove();
                    element.closest('.form-group').removeClass('has-success has-error');
                    element.closest('.form-group').find('.remove-image-btn').show();
                    element.closest('.form-group').find('input.remove-image').val(0);

                    if (input.length) {
                        input.val(log);
                        platform.readURL($(element).get(0).files[0], uiImgContainer, []);
                    } else {
                        if (log) {
                            console.log(log);
                        }
                    }
                }
                else {
                    uiImgContainer.attr('src', uiImgContainer.attr('alt'));
                    uiImgContainer.parents('.zoom:first').attr('href', uiImgContainer.attr('alt'));
                    element.closest('.form-group').find('.remove-image-btn').hide();
                    element.closest('.form-group').find('.remove-file-btn').hide();
                    _fileselect_error(element, input, 'The upload file must be a file of type: jpeg, jpg, png.');
                }
            }
        }

        element.closest('.form-group').find('.remove-image-btn').off('click').on('click', function () {
            uiImgContainer.attr('src', '');
            uiImgContainer.attr('alt', '');
            uiImgContainer.parents('.zoom:first').attr('href', uiImgContainer.attr('alt'));
            input.val('');
            element.val('');
            element.closest('.form-group').find('.remove-image-btn').hide();
            element.closest('.form-group').find('input.remove-image').val(1);
        });

        element.closest('.form-group').find('.remove-file-btn').off('click').on('click', function () {
            uiFileContainer.attr('href', '');
            uiFileContainer.text('');
            input.val('');
            element.val('');
            element.closest('.form-group').find('.remove-file-btn').hide();
            element.closest('.form-group').find('input.remove-file').val(1);
        });
    }

    /* private fileselect_error function that will append/display error messages of file input */
    function _fileselect_error(element, input, msg) {
        element.closest('.form-group').find('.help-block').remove();
        element.closest('.form-group').removeClass('has-success has-error').addClass('has-error');
        element.parents('.form-group > div').append('<span id="file-error" class="help-block animation-slideDown">' + msg + '</span>');
        element.val('');
        input.val('');
    }

    /*
     * This js file will only contain bannerimage events
     *
     * */
    CPlatform.prototype.bannerimage = {

        initialize: function () {
            /* assign a value to the global variable within this class */
            uiBannerImagesTable = $('#bannerimages-table');
            uiCreateBannerImageForm = $('#create-bannerimage');
            uiEditBannerImageForm = $('#edit-bannerimage');
            uiBannerImagesDatatable = null;
            uiInputBannerImage = $('input[name="banner_image"]');
            uiInputFile = $('input[name="file"]');
            uiRemoveImgBtn = $('.remove-image-btn');
            uiRemoveFileBtn = $('.remove-file-btn');

            uiBannerImagesDatatable = platform.bannerimage.initialize_datatable();

            /* create bannerimage validation */
            uiCreateBannerImageForm.find('[type="submit"]').on('click', function () {
                if (platform.var_check(CKEDITOR) && platform.var_check(CKEDITOR.instances)) {
                    for (var instance in CKEDITOR.instances) {
                        CKEDITOR.instances[instance].updateElement();
                    }
                }
            });
            uiCreateBannerImageForm.validate({
                errorClass: 'help-block animation-slideDown',
                errorElement: 'span',
                ignore: [':hidden:not([type="file"])'],
                errorPlacement: function (error, e) {
                    e.parents('.form-group > div').append(error);
                },
                highlight: function (e) {
                    $(e).closest('.form-group').removeClass('has-success has-error').addClass('has-error');
                    $(e).closest('.form-group').find('.help-block').remove();
                },
                success: function (e) {
                    e.closest('.form-group').removeClass('has-success has-error');
                    e.closest('.form-group').find('.help-block').remove();
                },
                submitHandler: function (form) {
                    platform.show_spinner($(form).find('[type="submit"]'), true);
                    form.submit();
                },
                rules: {
                    // 'name': {
                    //     required: true
                    // },
                    // 'slug': {
                    //     required: true
                    // },
                    // 'banner_image': {
                    //     required: true
                    // },
                    // 'file': {
                    //     required: true
                    // },
                    'content': {
                        required: true
                    }
                },
                messages: {
                    // 'name': {
                    //     required: 'Name is required.'
                    // },
                    // 'slug': {
                    //     required: 'Slug is required.'
                    // },
                    // 'banner_image': {
                    //     required: 'Image is required.'
                    // },
                    // 'file': {
                    //     required: 'File is required.'
                    // },
                    'content': {
                        required: 'Content is required.'
                    }
                }
            });

            /* edit bannerimage validation */
            uiEditBannerImageForm.find('[type="submit"]').on('click', function () {
                if (platform.var_check(CKEDITOR) && platform.var_check(CKEDITOR.instances)) {
                    for (var instance in CKEDITOR.instances) {
                        CKEDITOR.instances[instance].updateElement();
                    }
                }
            });
            uiEditBannerImageForm.validate({
                errorClass: 'help-block animation-slideDown',
                errorElement: 'span',
                ignore: [':hidden:not([type="file"])'],
                errorPlacement: function (error, e) {
                    e.parents('.form-group > div').append(error);
                },
                highlight: function (e) {
                    $(e).closest('.form-group').removeClass('has-success has-error').addClass('has-error');
                    $(e).closest('.form-group').find('.help-block').remove();
                },
                success: function (e) {
                    e.closest('.form-group').removeClass('has-success has-error');
                    e.closest('.form-group').find('.help-block').remove();
                },
                submitHandler: function (form) {
                    platform.show_spinner($(form).find('[type="submit"]'), true);
                    form.submit();
                },
                rules: {
                    // 'name': {
                    //     required: true
                    // },
                    // 'slug': {
                    //     required: true
                    // },
                    'banner_image': {
                        required: {
                            depends: function (element) {
                                return $(element).closest('.form-group').find('input.remove-image').val() == 1;
                            }
                        }
                    },
                    // 'file': {
                    //     required: {
                    //         depends: function (element) {
                    //             return $(element).closest('.form-group').find('input.remove-file').val() == 1;
                    //         }
                    //     }
                    // },
                    'content': {
                        required: true
                    }
                },
                messages: {
                    // 'name': {
                    //     required: 'Name is required.'
                    // },
                    // 'slug': {
                    //     required: 'Slug is required.'
                    // },
                    'banner_image': {
                        required: 'Image is required.'
                    },
                    // 'file': {
                    //     required: 'File is required.'
                    // },
                    'content': {
                        required: 'Content is required.'
                    }
                }
            });

            /* delete bannerimage button ajax */
            $('body').on('click', '.delete-bannerimage-btn', function (e) {
                e.preventDefault();
                var self = $(this);
                /* open confirmation modal */
                swal({
                    title: "Are you sure?",
                    text: "Are you sure you want to delete this record?",
                    type: "warning",
                    showCancelButton: true,
                    //confirmButtonColor: "#27ae60",
                    confirmButtonText: "Yes, delete it!",
                    closeOnConfirm: false,
                    closeOnCancel: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: true
                }, function (isConfirm) {
                    /* if confirmed, send request ajax */
                    if (isConfirm) {
                        var oParams = {
                            'data': {'id': self.attr('data-bannerimage-id')},
                            'url': self.attr('data-bannerimage-route')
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
                                                //'confirmButtonColor': "#DD6B55",
                                            }, function () {
                                                /* remove bannerimage container */
                                                // $('[data-bannerimage-id="' + oData.data.id + '"]').remove();
                                                if (platform.var_check(uiBannerImagesDatatable)) {
                                                    uiBannerImagesDatatable.row(self.parents('tr:first')).remove();
                                                }

                                                uiBannerImagesDatatable = platform.bannerimage.initialize_datatable();

                                                /* check if there are other bannerimages to hide the table header and show the no bannerimages found */
                                                if ($('tr[data-bannerimage-id]').length == 0) {
                                                    $('.bannerimage-empty').removeClass('johnCena');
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
                                                //'confirmButtonColor': "#DD6B55",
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

            /* input file event */
            uiInputBannerImage.on('change', function () {
                var input = $(this),
                    numFiles = input.get(0).files ? input.get(0).files.length : 1,
                    label = input.val().replace(/\\/g, '/').replace(/.*\//, ''),
                    sValue = $(this).val(),
                    ext = sValue.substring(sValue.lastIndexOf('.') + 1).toLowerCase();
                _fileselect($(this), numFiles, label, ext, 'image');
            });

            uiInputFile.on('change', function () {
                var input = $(this),
                    numFiles = input.get(0).files ? input.get(0).files.length : 1,
                    label = input.val().replace(/\\/g, '/').replace(/.*\//, ''),
                    sValue = $(this).val(),
                    ext = sValue.substring(sValue.lastIndexOf('.') + 1).toLowerCase();
                _fileselect($(this), numFiles, label, ext, 'file');
            });

            uiRemoveImgBtn.off('click').on('click', function () {
                var uiImgContainer = $(this).parents('.form-group:first').find('.img-responsive');
                var input = $(this).parents('.form-group:first').find('.input-group').find(':text');
                var element = $(this).parents('.form-group:first').find('input[type="file"]');
                uiImgContainer.attr('src', '');
                uiImgContainer.attr('alt', '');
                uiImgContainer.parents('.zoom:first').attr('href', uiImgContainer.attr('alt'));
                input.val('');
                element.val('');
                element.closest('.form-group').find('.remove-image-btn').hide();
                element.closest('.form-group').find('input.remove-image').val(1);
            });

            uiRemoveFileBtn.off('click').on('click', function () {
                var uiFileContainer = $(this).parents('.form-group:first').find('.file-anchor');
                var input = $(this).parents('.form-group:first').find('.input-group').find(':text');
                var element = $(this).parents('.form-group:first').find('input[type="file"]');
                uiFileContainer.attr('href', '');
                uiFileContainer.text('');
                input.val('');
                element.val('');
                element.closest('.form-group').find('.remove-file-btn').hide();
                element.closest('.form-group').find('input.remove-file').val(1);
            });

            // Initialize sortable
            if (uiBannerImagesTable.find('tbody.sortable').length) {
                uiBannerImagesTable.find('tbody.sortable').sortable({
                    handle: '.handle',
                    axis: 'y',
                    update: function (event, ui) {
                        var items = [];
                        $(this).find('tr').each(function() {
                            items.push($(this).data('bannerimage-id'));
                        });

                        // Send the new order to the server
                        $.ajax({
                            url: sAdminBaseURI + '/bannerimages/reorder',
                            type: 'POST',
                            data: {
                                _token: platform.config('csrf.token'),
                                items: items
                            },
                            success: function(response) {
                                if (response.status) {
                                    // Show success message using SweetAlert2
                                    Swal.fire({
                                        width: '478px',
                                        title: 'Success!',
                                        text: 'Order updated successfully',
                                        icon: 'success',
                                        confirmButtonText: 'OK',
                                        customClass: {
                                            confirmButton: 'swal-confirm' // Add your custom class here
                                        },
                                        didOpen: () => {
                                            document.querySelector('.swal2-html-container').style.fontSize = '16px'; // Change font size
                                        },
                                    });
                                } else {
                                    // Show error message using SweetAlert2
                                    Swal.fire({
                                        width: '478px',
                                        title: 'Error!',
                                        text: 'Failed to update order',
                                        icon: 'error',
                                        confirmButtonText: 'OK',
                                        customClass: {
                                            confirmButton: 'swal-confirm' // Add your custom class here
                                        },
                                        didOpen: () => {
                                            document.querySelector('.swal2-html-container').style.fontSize = '16px'; // Change font size
                                        },
                                    });
                                    // Revert the sort
                                    $(this).sortable('cancel');
                                }
                            }.bind(this),
                            error: function() {
                                // Show error message using SweetAlert2
                                Swal.fire({
                                    width: '478px',
                                    title: 'Error!',
                                    text: 'Failed to update order',
                                    icon: 'error',
                                    confirmButtonText: 'OK',
                                    customClass: {
                                        confirmButton: 'swal-confirm' // Add your custom class here
                                    },
                                    didOpen: () => {
                                        document.querySelector('.swal2-html-container').style.fontSize = '16px'; // Change font size
                                    },
                                });
                                // Revert the sort
                                $(this).sortable('cancel');
                            }.bind(this)
                        });
                    }
                });
            }

            // Disable the default DataTables ordering when using drag-drop
            if (platform.var_check(uiBannerImagesDatatable)) {
                uiBannerImagesDatatable.order([]);
            }
        },

        initialize_datatable: function () {
            if (platform.var_check(uiBannerImagesDatatable)) {
                uiBannerImagesDatatable.destroy();
            }

            /* bannerimages table initialize datatable */
            uiBannerImagesDatatable = uiBannerImagesTable.DataTable({
                "order": [[0, "asc"]],
                "paging": true,
                "pageLength": 10,
                "lengthMenu": [[10, 20, 30, -1], [10, 20, 30, 'All']],
                "ordering": true,
                "info": true,
                "searching": true,
                "aoColumnDefs": [{
                    'bSortable': false,
                    'aTargets': [5]
                }]
            });

            return uiBannerImagesDatatable;
        },
    }

}());

/* run initialize function on load of window */
$(window).on('load', function () {
    platform.bannerimage.initialize();
});