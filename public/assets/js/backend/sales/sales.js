define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            Table.api.init({
                extend: {
                    index_url: 'sales/sales/index' + location.search,
                    add_url: 'sales/sales/add',
                    edit_url: 'sales/sales/edit',
                    del_url: 'sales/sales/del',
                    multi_url: 'sales/sales/multi',
                    table: 'sales',
                }
            });

            var table = $("#table");

            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'owner_name', title: __('Owner_name'), operate: false},
                        {field: 'owner_type', title: __('Owner_type'), visible: false, searchList: {platform: __('Platform'), franchisee: __('Franchisee')}},
                        {field: 'franchisee.name', title: __('Franchisee_id'), operate: 'LIKE', visible: false},
                        {field: 'username', title: __('Username'), operate: 'LIKE'},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'job_no', title: __('Job_no'), operate: 'LIKE'},
                        {field: 'commission_rate', title: __('Commission_rate'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return parseFloat(value || 0).toFixed(2) + '%';
                        }},
                        {field: 'channel_count', title: __('Channel_count'), operate: false, sortable: false, formatter: function (value, row) {
                            return '<a href="javascript:;" class="btn btn-xs btn-info btn-dialog btn-channels" data-id="' + row.id + '" data-name="' + row.name + '">' + (value || 0) + '</a>';
                        }, events: {
                            'click .btn-channels': function (e, value, row) {
                                Backend.api.open('sales/sales/channels/ids/' + row.id, __('Channel list') + ' - ' + row.name, {area: ['90%', '90%']});
                            }
                        }},
                        {field: 'order_count', title: __('Order_count'), operate: 'BETWEEN', sortable: true},
                        {field: 'sales_amount', title: __('Sales_amount'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'remain_commission', title: __('Remain_commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'total_commission', title: __('Total_commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'withdrawn_commission', title: __('Withdrawn_commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        // {field: 'status', title: __('Status'), formatter: Table.api.formatter.status, searchList: {normal: __('Normal'), hidden: __('Hidden')}},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true, visible: false},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'resetpwd',
                                    text: __('Reset password'),
                                    title: __('Reset password'),
                                    classname: 'btn btn-xs btn-warning btn-dialog',
                                    icon: 'fa fa-key',
                                    url: 'sales/sales/resetpwd'
                                },
                                {
                                    name: 'channels',
                                    text: __('Channel list'),
                                    title: __('Channel list'),
                                    classname: 'btn btn-xs btn-info btn-dialog',
                                    icon: 'fa fa-share-alt',
                                    url: 'sales/sales/channels',
                                    extend: 'data-area=\'["90%","90%"]\''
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
            Controller.api.toggleFranchisee();
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.bindevent();
        },
        resetpwd: function () {
            Controller.api.bindevent();
        },
        channels: function () {
            Table.api.init({
                extend: {
                    index_url: 'sales/channel/index?sales_id=' + Config.sales_id,
                    table: 'channel',
                }
            });
            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                search: false,
                commonSearch: false,
                columns: [
                    [
                        {field: 'id', title: __('Id')},
                        {field: 'username', title: __('Username')},
                        {field: 'name', title: __('Name')},
                        {field: 'job_no', title: __('Job_no')},
                        {field: 'address', title: __('Address')},
                        {field: 'commission_rate', title: __('Commission_rate'), formatter: function (value) {
                            return parseFloat(value || 0).toFixed(2) + '%';
                        }},
                        {field: 'status', title: __('Status'), formatter: Table.api.formatter.status, searchList: {normal: __('Normal'), hidden: __('Hidden')}},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime}
                    ]
                ]
            });
            Table.api.bindevent(table);
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            toggleFranchisee: function () {
                var toggle = function () {
                    var type = $("input[name='row[owner_type]']:checked").val();
                    if (type === 'franchisee') {
                        $("#franchisee-group").show();
                        $("#c-franchisee_id").attr("data-rule", "required");
                    } else {
                        $("#franchisee-group").hide();
                        $("#c-franchisee_id").removeAttr("data-rule");
                    }
                };
                toggle();
                $(document).on("change", "input[name='row[owner_type]']", toggle);
            }
        }
    };
    return Controller;
});
