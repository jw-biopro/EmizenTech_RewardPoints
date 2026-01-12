import template from './sw-customer-rewards-detail.html.twig';

const { Component, Data, Context } = Shopware;
const { Criteria } = Data;

Component.register('sw-customer-rewards-detail', {
    inject: ['repositoryFactory', 'acl'],
    template,

    data() {
        return {
            dataSource: [],
            page: 1,
            limit: 100,
            total: 0,
            isLoading: true,
            sortBy: 'createdAt',
            sortDirection: 'DESC',
        };
    },
    computed: {
        cardTitle() {
            return this.total ? this.$tc('sw-customer.detail.cardTitleRewards') : null;
        },

        rewardRepository() {
            return this.repositoryFactory.create('emize_customer_earn_rewards_points');
        },

        rewardCriteria() {
            const criteria = new Criteria(this.page, this.limit);
            criteria.setTerm(this.term);
            this.sortBy.split(',').forEach(sorting => {
                criteria.addSorting(Criteria.sort(sorting, this.sortDirection));
            });
            criteria.addFilter(
                Criteria.equals('customerId', this.$attrs.customer.id),
            );
            return criteria;
        },

        rewardColumns() {
            return [
                {
                    property: 'rewardRules',
                    dataIndex: 'rewardRules',
                    label: this.$tc('sw-customer.rewardList.labelrewardRules'),
                },
                {
                    property: 'points',
                    dataIndex: 'points',
                    label: this.$tc('sw-customer.rewardList.labelrewardPoints'),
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
                    label: this.$tc('sw-customer.rewardList.labelCreatedAt'),
                },
            ];
        },
    },
    created() {
        return this.createdComponent();
    },
    methods: {
        createdComponent() {
            this.getRewards();
        },
        getRewards() {
            this.isLoading = true;
            if (!this.$attrs.customer || !this.$attrs.customer.id) {
                return;
            }
            const context = { ...Shopware.Context.api, inheritance: true };
            this.rewardRepository.search(this.rewardCriteria,context).then((rewards) => {
                this.total = rewards.total;
                this.dataSource = rewards;
                if (this.total > 0 && this.dataSource.length <= 0) {
                    this.page = (this.page === 1) ? 1 : this.page - 1;
                    this.getRewards();
                }
                this.isLoading = false;
            });
        },
    }
});