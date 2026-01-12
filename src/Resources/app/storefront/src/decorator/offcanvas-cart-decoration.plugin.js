import OffCanvasCartPlugin from 'src/plugin/offcanvas-cart/offcanvas-cart.plugin';
import DomAccess from 'src/helper/dom-access.helper';
import Iterator from 'src/helper/iterator.helper';

export default class RewardsOffCanvasCartPlugin extends OffCanvasCartPlugin {
    _registerEvents() {
        super._registerEvents();

        const forms = DomAccess.querySelectorAll(document, '.js-offcanvas-cart-add-rewards', false) || [];
        Iterator.iterate(forms, (form) => {
            form.addEventListener('submit', this._onRewardsSubmit.bind(this));
        });
    }

    _onRewardsSubmit(event) {
        event.preventDefault();

        const form = event.currentTarget;

        // OffCanvasCartPlugin ersetzt danach den Offcanvas-Inhalt per AJAX
        // (Selector/Option kann je nach Version leicht abweichen – das Prinzip bleibt gleich)
        const selector = '.offcanvas-cart';

        this._fireRequest(form, selector);
    }
}
