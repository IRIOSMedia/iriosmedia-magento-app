<?php
/**
 * Gives the Hyvä store view a home page of its own, like a real store has, instead of Hyvä's demo home page (its hero
 * and two product sliders, which come from the theme's layout and leave no room to place anything between them).
 * The page has a hero, the two home banner placements of IRIOS Media (home-main below the hero, home-secondary at the
 * end, each with its -mobile one), shortcuts to some collections and two product sliders. Safe to run again: a page
 * that exists already is left as it is, so changes made in the admin are kept.
 *
 * Run by bin/setup.sh inside the php container, from the Magento root:
 *   php create-hyva-home.php <store view code> <page identifier>
 *
 * bin/setup.sh then makes it the home page of the store view and turns off Hyvä's demo home page there.
 */
declare(strict_types=1);

use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\PageFactory;
use Magento\Framework\App\Area;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\State;
use Magento\Store\Model\StoreManagerInterface;

[$script, $code, $identifier] = $argv + [null, 'hyva', 'home-hyva'];
if (!preg_match('/^[a-z][a-z0-9_]{0,31}$/', (string) $code) || !preg_match('/^[a-z0-9-]+$/', (string) $identifier)) {
    fwrite(STDERR, "Usage: php create-hyva-home.php <store view code> <page identifier>\n");
    exit(1);
}

require getcwd() . '/app/bootstrap.php';
$objects = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$objects->get(State::class)->setAreaCode(Area::AREA_ADMINHTML);

$store = $objects->get(StoreManagerInterface::class)->getStore($code);
$page = $objects->get(PageFactory::class)->create();
$page->setStoreId((int) $store->getId())->load($identifier, 'identifier');
if ($page->getId()) {
    echo "Home page '$identifier' of the '$code' store view already exists: left as it is\n";
    exit(0);
}

// Inline styles: Hyvä builds its CSS from the theme's templates only, so Tailwind classes written in CMS content may
// not exist in it. "btn" and "btn-primary" are the theme's own button classes.
$tile = static fn(string $image, string $title, string $text, string $path): string => <<<HTML
    <a href="{{store direct_url="$path"}}" style="display:block;border-radius:.5rem;overflow:hidden;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.12);text-decoration:none;color:inherit;">
        <img src="{{media url="wysiwyg/home/$image"}}" alt="$title" loading="lazy" style="display:block;width:100%;aspect-ratio:4/3;object-fit:cover;">
        <span style="display:block;padding:1rem;">
            <strong style="display:block;font-size:1.125rem;">$title</strong>
            <span style="display:block;margin-top:.25rem;opacity:.75;">$text</span>
        </span>
    </a>
HTML;
$slider = static fn(string $name, string $title, string $filter): string =>
    '{{block class="Magento\Framework\View\Element\Template" template="Magento_Catalog::product/slider/product-slider.phtml"'
    . ' slider_name="' . $name . '" title="' . $title . '" ' . $filter . ' page_size="8"}}';
$banner = static fn(string $tag): string =>
    '{{widget type="Irios\Media\Block\Widget\Display" tag="' . $tag . '" page_type="HOMEPAGE"}}'
    . '{{widget type="Irios\Media\Block\Widget\Display" tag="' . $tag . '-mobile" page_type="HOMEPAGE"}}';

$tiles = implode("\n", [
    $tile('home-pants.jpg', 'Twice around, twice as nice', 'Find conscientious, comfy clothing in our eco-friendly collection', 'collections/eco-friendly.html'),
    $tile('home-t-shirts.png', 'Tees from $15', 'Light, breathable and ready for the gym', 'promotions/tees-all.html'),
    $tile('home-erin.jpg', 'Erin recommends', 'Our expert picks for your next workout', 'collections/erin-recommends.html'),
    $tile('home-performance.jpg', 'Performance fabrics', 'Wicking, cool and dry, whatever the training', 'collections/performance-fabrics.html'),
]);

$content = <<<HTML
<section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr));align-items:center;gap:2rem;margin:1.5rem 0 2rem;">
    <img src="{{media url="wysiwyg/home/home-main.jpg"}}" alt="New Hyvä Yoga Collection" style="display:block;width:100%;height:auto;border-radius:.75rem;">
    <div>
        <h1 style="margin:0;font-size:2.25rem;line-height:1.2;font-weight:700;">New Hyvä Yoga Collection</h1>
        <p style="margin:1rem 0 1.5rem;font-size:1.125rem;opacity:.8;">Get fit and look fab in new seasonal styles: soft, stretchy and made to move with you.</p>
        <a class="btn btn-primary" href="{{store direct_url="collections/yoga-new.html"}}">Shop new yoga</a>
    </div>
</section>
<div class="irios-home-main">{$banner('home-main')}</div>
<section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,14rem),1fr));gap:1.5rem;margin:2rem 0;">
$tiles
</section>
{$slider('home-bags', 'Bags for every day', 'category_ids="4"')}
{$slider('home-popular', 'Popular products', 'price_from="30" price_to="100" sort_attribute="price" sort_direction="DESC"')}
<div class="irios-home-secondary">{$banner('home-secondary')}</div>
HTML;

$page->setData([
    'identifier' => $identifier,
    'title' => 'Home Page',
    'page_layout' => '1column',
    'content_heading' => '',
    'content' => $content,
    'is_active' => 1,
    'store_id' => [(int) $store->getId()],
]);
$objects->get(PageRepositoryInterface::class)->save($page);
echo "Home page '$identifier' of the '$code' store view created\n";
