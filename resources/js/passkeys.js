import { Passkeys } from '@laravel/passkeys';
import './passkey-components';

window.Passkeys = Passkeys;
window.dispatchEvent(new CustomEvent('passkeys:ready'));
