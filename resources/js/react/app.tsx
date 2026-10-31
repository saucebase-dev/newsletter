import { registerGlobalComponent } from '@saucebase/react/lib/globalComponents';
import { NewsletterSignup } from './components/NewsletterSignup';

export function setup() {
    registerGlobalComponent('site::content.after', NewsletterSignup);
}
