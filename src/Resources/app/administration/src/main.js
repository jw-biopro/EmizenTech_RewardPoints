import './page/sw-customer-detail';
import './view/sw-customer-rewards-detail';
import './module/emizen-rewardpoints';

import './extension';

// Here you create your new route, refer to the mentioned guide for more information
Shopware.Module.register('sw-new-tab-rewards', {
    routeMiddleware(next, currentRoute) {
        if (currentRoute.name === 'sw.customer.detail') {
            currentRoute.children.push({
                name: 'sw.customer.rewards.detail',
                path: '/sw/customer/detail/:id/reward',
                component: 'sw-customer-rewards-detail',
                meta: {
                    parentPath: "sw.customer.index"
                },
            });
        }
        next(currentRoute);
    }
});