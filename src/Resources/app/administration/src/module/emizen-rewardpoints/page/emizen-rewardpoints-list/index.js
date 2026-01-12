const { Component, Mixin } = Shopware;
import template from './emizen-rewardpoints-list.html.twig';

const Criteria = Shopware.Data.Criteria;
const condition = new Criteria();

Component.register('emizen-rewardpoints-list', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('salutation'),
        Mixin.getByName('listing')
    ],

    data() {
        return {
            rewardpoints: null,
            customers:null,
            total: 0,
            isLoading: true,
            currentLanguageId: Shopware.Context.api.languageId,
            customerIds:[]
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle()
        };
    },

    created() {
        this.getCustomers();
        this.getList();
    },

    computed: {
        rewardPointsRepository() {
            return this.repositoryFactory.create('emize_customer_earn_rewards_points');
        },

        customerRepository() {
            return this.repositoryFactory.create('customer');
        },
       
        columns() {
            return [
                {
                    property: 'rewardRules',
                    dataIndex: 'rewardRules',
                    label: this.$tc('emizen-rewardpoints.list.table.rewardRules'),
                    primary: true,
                    sortable: false
                },
                {
                    property: 'name',
                    dataIndex: 'name',
                    label: this.$tc('emizen-rewardpoints.list.table.customerName'),
                    routerLink: 'sw.customer.detail',
                    primary: true,
                    sortable: false
                },
                // {
                //     property: 'sales_channel.name',
                //     dataIndex: 'sales_channel.name',
                //     label: this.$tc('emizen-rewardpoints.list.table.salesChannel'),
                //     primary: true,
                //     sortable: false
                // },
                {
                    property: 'points',
                    dataIndex: 'points',
                    label: this.$tc('emizen-rewardpoints.list.table.points'),
                    sortable: false
                },
                {
                    property: 'comment',
                    dataIndex: 'comment',
                    label: this.$tc('emizen-rewardpoints.list.table.comment'),
                    sortable: false
                },
                {
                    property: 'pointsLeft',
                    dataIndex: 'pointsLeft',
                    label: this.$tc('emizen-rewardpoints.list.table.pointsLeft'),
                    primary: true,
                    sortable: false
                },
                {
                    property: 'isApprove',
                    dataIndex: 'isApprove',
                    label: this.$tc('emizen-rewardpoints.list.table.isApprove'),
                    sortable: false
                },
                {
                    property: 'createdAt',
                    dataIndex: 'createdAt',
                    label: this.$tc('emizen-rewardpoints.list.table.createdAt'),
                    primary: true,
                    sortable: false
                }
            ];
        }
    },

    methods: {
        changeLanguage(newLanguageId) {
            this.currentLanguageId = newLanguageId;
            this.getList();
        },

        getCustomers(){
            this.isLoading = true;
            const criteria = new Criteria();
            return this.customerRepository.search(criteria, Shopware.Context.api).then((results) => {
                this.customers = results;
                results.forEach((value, index) => {
                    this.customerIds.push(value.id)
                })
                
                this.isLoading = false;
            })
        },

        getList() {
            this.isLoading = true;

            const criteria = new Criteria();

            criteria.addSorting(
                Criteria.sort('emize_customer_earn_rewards_points.createdAt', 'DESC')
            );
            
            criteria.getAssociation('customer')
            .addSorting(Criteria.sort('customer.createdAt', 'ASC'));

            var pointsLeftObj = [];


            return this.rewardPointsRepository.search(criteria, Shopware.Context.api).then((result) => {
                this.total = result.total;
                this.rewardpoints = result;
                var pnt = 0;

                this.rewardpoints.reverse().forEach((value, index) => {
                    let pointVal = 0;
                    pnt = 0;
                    var custId = value.customerId;
                    if(value.isApprove == 1){
                        if(pointsLeftObj[custId] != null && (!isNaN(pointsLeftObj[custId]))){
                            pointVal = parseInt(pointsLeftObj[custId]);
                        }
                        
                        if(pointVal != null && (!isNaN(pointVal))){
                            pnt = parseInt(pointVal);
                        }
                        pnt += parseInt(value.points);

                        pointsLeftObj[custId] = pnt;
                        //pointsLeftObj.map(item => item[custId])
                        return value.pointsLeft = parseInt(pointsLeftObj[custId]);
                    }else{
                        value.pointsLeft = value.points;
                    }
                })
                this.rewardpoints.reverse();
                this.isLoading = false;
            })
        }
    }
});