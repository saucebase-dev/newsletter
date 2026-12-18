import { registerGlobalComponent } from '@saucebase/vue/lib/globalComponents';
import NewsletterSignupSlot from './components/NewsletterSignupSlot.vue';

export function setup() {
    registerGlobalComponent('site::content.after', NewsletterSignupSlot);
}
