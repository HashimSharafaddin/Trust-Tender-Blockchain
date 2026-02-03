/**
 * Load Web3Service and expose it on window so it is available before app.js
 * and on pages that rely on it (e.g. evaluate-bid) even if the main bundle fails or loads late.
 */
import * as Web3Service from './Web3Service.js';
window.Web3Service = Web3Service;
