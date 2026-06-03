define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            Table.api.init({
                extend: {
                    index_url: 'product/product/index',
                    add_url: 'product/product/add',
                    edit_url: 'product/product/edit',
                    del_url: 'product/product/del',
                    multi_url: 'product/product/multi',
                    table: 'product',
                }
            });

            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'weigh',
                sortOrder: 'desc',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'thumb', title: __('Thumb'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'contract.name', title: __('Contract_name'), operate: 'LIKE'},
                        {field: 'service_fee', title: __('Service_fee'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'insurance_company.name', title: __('Insurance_company_name'), operate: 'LIKE'},
                        {field: 'status', title: __('Status'), formatter: Table.api.formatter.status, searchList: {normal: __('Normal'), hidden: __('Hidden')}, visible: false},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true, visible: false},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'commission',
                                    text: __('Commission settings'),
                                    title: __('Commission settings'),
                                    classname: 'btn btn-xs btn-success btn-dialog',
                                    icon: 'fa fa-percent',
                                    url: 'product/product/commission',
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
            Controller.api.bindevent();
            Controller.api.bindContractFee();
        },
        edit: function () {
            Controller.api.bindevent();
            Controller.api.bindContractFee();
        },
        commission: function () {
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            bindContractFee: function () {
                var fillFee = function () {
                    var fee = $("#c-contract_id option:selected").data('fee');
                    if (fee !== undefined && fee !== '') {
                        $("#c-service_fee").val(parseFloat(fee).toFixed(2));
                    }
                };
                $(document).on('change', '#c-contract_id', fillFee);
            }
        }
    };
    return Controller;
});
