import './scss/base.scss'

const PluginManager = window.PluginManager;

PluginManager.override('OffCanvasCart', () => import('./decorator/offcanvas-cart-decoration.plugin'), '[data-off-canvas-cart]');
