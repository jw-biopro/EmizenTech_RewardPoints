const { Module } = Shopware;
import './page/emizen-rewardpoints-list'; // Component registered for module which will used for showing data  

import enGB from './snippet/en-GB';
import deDE from './snippet/de-DE';


//Module Registration
Module.register('emizen-rewardpoints', {
    type: 'plugin',
    name: 'Rewardpoints',
    title: 'emizen-rewardpoints.general.mainMenuItemList',
    description: 'emizen-rewardpoints.general.descriptionTextModule',
    snippets: {
        'de-De': deDE,
        'en-GB': enGB
    },
    //These are admin routes to reach to particular page.
    routes: {
        'index': {
            component: 'emizen-rewardpoints-list',
            path: 'index',
        }
    },  
    //This will show menu in Customer Navigation  
    navigation: [{
        path: 'emizen.rewardpoints.index',
        label: 'emizen-rewardpoints.general.mainMenuItemList',
        parent: 'sw-customer',
    }],

    //This will show Your plugin in Settings Extension Plugin Settings

    // settingsItem: [{
    //     name: 'emizen-rewardpoints-list',
    //     label: 'emizen-rewardpoints.general.mainMenuItemList',
    //     to: 'emizen.rewardpoints.index',
    //     group: 'plugins',
    //     icon: 'default-award-trophy'
    // }]
});