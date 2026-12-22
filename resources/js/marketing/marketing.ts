/**
 * The one script the marketing pages load.
 *
 * Blade only, no Inertia: each module below finds its own hook in the markup
 * and does nothing when that hook is absent, so a page pays for what it uses.
 *
 * The hero shader is most of the weight and only the landing page has a hero,
 * so it is fetched when its hook is on the page. If that fails, the hero keeps
 * the CSS gradient it was rendered with.
 */
import './live-tail';
import './copy';
import './tool-form';

if (document.querySelector('[data-fold-gradient]')) {
    import('./hero-shader').catch(() => undefined);
}
