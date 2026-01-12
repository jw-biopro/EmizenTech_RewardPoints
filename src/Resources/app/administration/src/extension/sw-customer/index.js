const { Component, Data, Context } = Shopware;
const { Criteria } = Data;

Shopware.Component.override('sw-customer-detail', {
    inject: ['repositoryFactory'],

    computed: {
        bioprophylRewardRepository() {
            return this.repositoryFactory.create('bioprophyl_customer_reward');
        }
    },

    methods: {
        // sorgt dafür, dass deine 1:1 Association beim Laden dabei ist
        loadEntityData() {
            const criteria = new Criteria();
            criteria.addAssociation('bioprophylReward');

            // Original laden (mit association)
            return this.customerRepository
                .get(this.$route.params.id, Shopware.Context.api, criteria)
                .then((customer) => {
                    this.customer = customer;

                    // Falls noch kein Datensatz existiert, anlegen (damit v-model nicht auf null läuft)
                    if (!this.customer.extensions) {
                        this.$set(this.customer, 'extensions', {});
                    }

                    if (!this.customer.extensions.bioprophylReward) {
                        const reward = this.bioprophylRewardRepository.create(Shopware.Context.api);
                        reward.customerId = this.customer.id;
                        reward.rewardPoints = 0;

                        this.$set(this.customer.extensions, 'bioprophylReward', reward);
                    }

                    return customer;
                });
        },

        // Speichern: erst Customer (Core), dann deine Entity (Extension)
        onSave() {
            this.isLoading = true;

            return this.customerRepository.save(this.customer, Shopware.Context.api)
                .then(() => {
                    const reward = this.customer?.extensions?.bioprophylReward;
                    if (!reward) {
                        return Promise.resolve();
                    }

                    // wichtig: customerId muss gesetzt sein
                    reward.customerId = this.customer.id;

                    return this.bioprophylRewardRepository.save(reward, Shopware.Context.api);
                })
                .then(() => {
                    // best practice: nach save re-fetch, damit du konsistente Daten hast
                    return this.loadEntityData();
                })
                .finally(() => {
                    this.isLoading = false;
                });
        }
    }
});