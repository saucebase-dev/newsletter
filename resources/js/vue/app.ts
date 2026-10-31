import { registerGlobalComponent } from '@saucebase/vue/lib/globalComponents';
import NewsletterSignup from './components/NewsletterSignup.vue';

export function setup() {
    registerGlobalComponent('site::content.after', NewsletterSignup);
}
