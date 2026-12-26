

import Alpine from 'alpinejs';
import { initializeCart } from './cart-interactions';
import { initializeChat } from './chat';

window.Alpine = Alpine;

Alpine.start();
initializeCart();
initializeChat();
