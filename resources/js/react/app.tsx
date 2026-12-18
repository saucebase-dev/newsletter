import { registerGlobalComponent } from '@saucebase/react/lib/globalComponents';
import { NewsletterSignupSlot } from './components/NewsletterSignupSlot';

export function setup() {
    registerGlobalComponent('site::content.after', NewsletterSignupSlot);
}
