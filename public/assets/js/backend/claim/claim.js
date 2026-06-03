define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            Table.api.init({
                extend: {
                    index_url: 'claim/claim/index',
                    add_url: Config.can_add ? 'claim/claim/add' : '',
                    table: 'claim',
                }
            });

            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                sortOrder: 'desc',
                columns: [
                    [
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'claim_sn', title: __('Claim_sn'), operate: 'LIKE'},
                        {field: 'order_sn', title: __('Order_sn'), operate: 'LIKE'},
                        {field: 'handler_names', title: __('Handler_names'), operate: false},
                        {field: 'remark', title: __('Remark'), operate: 'LIKE'},
                        {field: 'status', title: __('Status'), searchList: {
                            pending: __('Pending'),
                            following: __('Following'),
                            completed: __('Completed'),
                            closed: __('Closed')
                        }, formatter: Table.api.formatter.status},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'detail',
                                    text: __('Detail'),
                                    title: __('Detail'),
                                    classname: 'btn btn-xs btn-info btn-dialog',
                                    icon: 'fa fa-list',
                                    url: 'claim/claim/detail'
                                },
                                {
                                    name: 'handle',
                                    text: __('Handle'),
                                    title: __('Handle'),
                                    classname: 'btn btn-xs btn-success btn-dialog',
                                    icon: 'fa fa-wrench',
                                    url: 'claim/claim/handle',
                                    extend: 'data-area=\'["95%","95%"]\''
                                },
                                {
                                    name: 'remarks',
                                    text: __('Remarks'),
                                    title: __('Remarks'),
                                    classname: 'btn btn-xs btn-primary btn-dialog',
                                    icon: 'fa fa-commenting-o',
                                    url: 'claim/claim/remarks',
                                    extend: 'data-area=\'["700px","80%"]\''
                                },
                                {
                                    name: 'profit',
                                    text: __('Profit analysis'),
                                    title: __('Profit analysis'),
                                    classname: 'btn btn-xs btn-warning btn-dialog',
                                    icon: 'fa fa-line-chart',
                                    url: 'claim/claim/profit',
                                    extend: 'data-area=\'["900px","85%"]\''
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });
            Table.api.bindevent(table);
        },
        audit: function () {
            Table.api.init({
                extend: {
                    index_url: 'claim/claim/audit',
                    table: 'claim_task',
                }
            });
            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                sortOrder: 'desc',
                columns: [
                    [
                        {field: 'claim_sn', title: __('Claim_sn'), operate: 'LIKE'},
                        {field: 'order_sn', title: __('Order_sn'), operate: 'LIKE'},
                        {field: 'task_type_text', title: __('Task node'), operate: false},
                        {field: 'status_text', title: __('Task status'), operate: false},
                        {field: 'submit_admin_name', title: __('Submit admin'), operate: false},
                        {field: 'title', title: __('Summary'), operate: false},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'handle',
                                    text: __('Handle'),
                                    classname: 'btn btn-xs btn-success btn-dialog',
                                    icon: 'fa fa-wrench',
                                    url: function (row) {
                                        return 'claim/claim/handle/ids/' + row.claim_id;
                                    },
                                    extend: 'data-area=\'["95%","95%"]\''
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });
            Table.api.bindevent(table);
        },
        add: function () {
            Controller.api.bindevent();
            Controller.api.bindOrderLookup();
        },
        remarks: function () {
            Controller.api.bindRemarkForm();
        },
        profit: function () {
        },
        detail: function () {
            Controller.api.bindRemarkForm();
        },
        handle: function () {
            Controller.api.initSelectpicker($('.claim-task-form'));
            Controller.api.bindevent();
            Controller.api.bindTaskForms();
            Controller.api.bindAuditButtons();
        },
        bizapprove: function () { Controller.api.bindevent(); },
        bizreject: function () { Controller.api.bindevent(); },
        financeapprove: function () { Controller.api.bindevent(); },
        financereject: function () { Controller.api.bindevent(); },
        submittask: function () { Controller.api.bindevent(); },
        addremark: function () { Controller.api.bindevent(); },
        presubmitcheck: function () { Controller.api.bindevent(); },
        _empty: function () {
            Controller.api.bindevent();
        },
        api: {
            initSelectpicker: function ($scope) {
                $scope = $scope && $scope.length ? $scope : $(document);
                if (!$scope.find('.selectpicker').length) {
                    return;
                }
                require(['bootstrap-select', 'bootstrap-select-lang'], function () {
                    $.fn.selectpicker.Constructor.BootstrapVersion = '3';
                    $scope.find('.selectpicker').selectpicker();
                });
            },
            bindevent: function () {
                Form.api.bindevent($("form[role=form]").not('.claim-task-form'));
            },
            bindTaskForms: function () {
                $('.claim-task-form').each(function () {
                    var $form = $(this);
                    var taskType = $form.data('task-type');
                    var claimId = $form.data('claim-id');
                    var submitUrl = $form.attr('action') || window.location.href;

                    Controller.api.loadTerminateHint($form, claimId, taskType);

                    $form.on('click', '.btn-submit-task', function (e) {
                        e.preventDefault();

                        if (taskType === 'company_expense' && !$form.find('input[name="expense_type"]:checked').val()) {
                            Toastr.error(__('Please select expense type'));
                            return false;
                        }

                        var $btn = $(this);
                        if ($btn.hasClass('disabled')) {
                            return false;
                        }

                        var doSubmit = function (extra) {
                            var data = $form.serializeArray();
                            if (extra) {
                                $.each(extra, function (k, v) {
                                    data.push({name: k, value: v});
                                });
                            }
                            $btn.addClass('disabled');
                            Fast.api.ajax({
                                url: submitUrl,
                                data: $.param(data)
                            }, function () {
                                setTimeout(function () {
                                    window.location.reload();
                                }, 800);
                                return false;
                            }, function () {
                                $btn.removeClass('disabled');
                                return false;
                            });
                        };

                        Fast.api.ajax({
                            url: 'claim/claim/preSubmitCheck/ids/' + claimId,
                            data: {task_type: taskType}
                        }, function (ret) {
                            var data = ret.data || ret;
                            if (data.need_confirm_terminate) {
                                $form.find('.terminate-contract-group').show();
                                var selected = $form.find('[name="confirm_terminate_contract"]').val();
                                if (selected !== '') {
                                    doSubmit();
                                    return false;
                                }
                                Layer.confirm(__('Terminate contract confirm tip'), {
                                    btn: [__('Yes'), __('No'), __('Cancel')]
                                }, function () {
                                    doSubmit({confirm_terminate_contract: 1});
                                }, function () {
                                    doSubmit({confirm_terminate_contract: 0});
                                });
                                return false;
                            }
                            doSubmit();
                            return false;
                        }, function () {
                            $btn.removeClass('disabled');
                            return false;
                        });
                        return false;
                    });
                });
            },
            loadTerminateHint: function ($form, claimId, taskType) {
                Fast.api.ajax({
                    url: 'claim/claim/preSubmitCheck/ids/' + claimId,
                    data: {task_type: taskType}
                }, function (data) {
                    if (data.need_confirm_terminate) {
                        $form.find('.terminate-contract-group').show();
                    }
                    return false;
                });
            },
            bindRemarkForm: function () {
                var $form = $('#claim-remark-form');
                if (!$form.length) {
                    return;
                }
                Form.api.bindevent($form, function () {
                    setTimeout(function () {
                        window.location.reload();
                    }, 800);
                });
            },
            bindAuditButtons: function () {
                var postAudit = function (url, taskId, needRemark, title) {
                    var token = $('input[name="__token__"]').first().val() || '';
                    var submit = function (remark) {
                        if (needRemark && !$.trim(remark)) {
                            Toastr.error(__('Please enter reject reason'));
                            return;
                        }
                        Fast.api.ajax({
                            url: url,
                            data: {task_id: taskId, remark: remark || '', __token__: token}
                        }, function () {
                            setTimeout(function () {
                                window.location.reload();
                            }, 800);
                            return false;
                        });
                    };
                    if (needRemark) {
                        Layer.prompt({title: title, formType: 2}, function (value, index) {
                            Layer.close(index);
                            submit(value);
                        });
                    } else {
                        Layer.confirm(title, function (index) {
                            Layer.close(index);
                            submit('');
                        });
                    }
                };

                $(document).on('click', '.btn-biz-approve', function () {
                    postAudit('claim/claim/bizApprove', $(this).data('task-id'), false, __('Biz approve confirm'));
                });
                $(document).on('click', '.btn-biz-reject', function () {
                    postAudit('claim/claim/bizReject', $(this).data('task-id'), true, __('Please enter reject reason'));
                });
                $(document).on('click', '.btn-finance-approve', function () {
                    postAudit('claim/claim/financeApprove', $(this).data('task-id'), false, __('Finance approve confirm'));
                });
                $(document).on('click', '.btn-finance-reject', function () {
                    postAudit('claim/claim/financeReject', $(this).data('task-id'), true, __('Please enter reject reason'));
                });
            },
            bindOrderLookup: function () {
                var renderPreview = function (order) {
                    if (!order) {
                        $('#order-preview').hide();
                        return;
                    }
                    var html = '';
                    html += '<p><strong>' + __('Order_sn') + '：</strong>' + (order.order_sn || '-') + '</p>';
                    html += '<p><strong>' + __('Status') + '：</strong>' + (order.status_text || '-') + '</p>';
                    html += '<p><strong>' + __('Owner_name') + '：</strong>' + (order.owner_name || '-') + ' / ' + (order.phone || '-') + '</p>';
                    html += '<p><strong>' + __('Plate_no') + '：</strong>' + (order.plate_no || '-') + '</p>';
                    html += '<p><strong>' + __('Product_name') + '：</strong>' + (order.product_name || '-') + '</p>';
                    html += '<p><strong>' + __('Amount') + '：</strong>¥' + parseFloat(order.amount || 0).toFixed(2) + '</p>';
                    html += '<p class="text-muted">' + __('Same order can create multiple after-sales claims') + '（' + (order.claim_count || 0) + '）</p>';
                    $('#order-preview-body').html(html);
                    $('#order-preview').show();
                };

                $('#btn-lookup-order').on('click', function () {
                    var orderSn = $.trim($('#c-order_sn').val());
                    if (!orderSn) {
                        Toastr.error(__('Please enter presale order sn'));
                        return;
                    }
                    Fast.api.ajax({
                        url: 'claim/claim/orderInfo',
                        data: {order_sn: orderSn}
                    }, function (data) {
                        renderPreview(data.order || null);
                        return false;
                    });
                });
            }
        }
    };
    return Controller;
});
