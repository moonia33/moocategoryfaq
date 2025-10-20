<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class Moocategoryfaq extends Module
{
    public function __construct()
    {
        $this->name = 'moocategoryfaq';
        $this->tab = 'seo';
        $this->version = '1.0.0';
        $this->author = 'moonia';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Category FAQ JSON-LD');
        $this->description = $this->l('Generates FAQPage JSON-LD for category pages from Additional Description.');
        $this->ps_versions_compliancy = ['min' => '1.7.8.0', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHeader')
            && Configuration::updateValue('MOCF_ENABLE', 1)
            && Configuration::updateValue('MOCF_CACHE_VER', 1);
    }

    public function uninstall()
    {
        Configuration::deleteByName('MOCF_ENABLE');
        Configuration::deleteByName('MOCF_CACHE_VER');
        return parent::uninstall();
    }

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitMocf')) {
            $enable = (int) Tools::getValue('MOCF_ENABLE', 1);
            Configuration::updateValue('MOCF_ENABLE', $enable ? 1 : 0);
            $ver = (int) (Configuration::get('MOCF_CACHE_VER') ?: 1);
            Configuration::updateValue('MOCF_CACHE_VER', $ver + 1);
            $output .= $this->displayConfirmation($this->l('Settings updated'));
        } elseif (Tools::isSubmit('submitMocfClearCache')) {
            $ver = (int) (Configuration::get('MOCF_CACHE_VER') ?: 1);
            Configuration::updateValue('MOCF_CACHE_VER', $ver + 1);
            $output .= $this->displayConfirmation($this->l('Module cache cleared'));
        }

        $fields_form = [
            'form' => [
                'legend' => ['title' => $this->l('Settings'), 'icon' => 'icon-cogs'],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable FAQ JSON-LD'),
                        'name' => 'MOCF_ENABLE',
                        'values' => [
                            ['id' => 'mocf_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'mocf_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                        'desc' => $this->l('Generate FAQPage JSON-LD on category pages from Additional Description.'),
                    ],
                ],
                'submit' => ['title' => $this->l('Save')],
                'buttons' => [
                    ['type' => 'submit', 'title' => $this->l('Clear module cache'), 'icon' => 'process-icon-eraser', 'name' => 'submitMocfClearCache'],
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this;
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitMocf';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ?? 0;
        $helper->fields_value['MOCF_ENABLE'] = (int) Configuration::get('MOCF_ENABLE');

        return $output . $helper->generateForm([$fields_form]);
    }

    public function hookDisplayHeader($params)
    {
        try {
            if (!Configuration::get('MOCF_ENABLE')) {
                return '';
            }
            // Only on category pages
            $isCategoryPage = false;
            if (class_exists('CategoryControllerCore')) {
                $isCategoryPage = ($this->context->controller instanceof CategoryControllerCore);
            }
            if (!$isCategoryPage) {
                $ctrl = Tools::getValue('controller');
                if (!$ctrl || strtolower((string)$ctrl) !== 'category') {
                    return '';
                }
            }

            $idCategory = (int) Tools::getValue('id_category');
            if ($idCategory <= 0) {
                return '';
            }
            $langId = (int) $this->context->language->id;
            $shopId = (int) $this->context->shop->id;

            $ver = (int) (Configuration::get('MOCF_CACHE_VER') ?: 1);
            $cacheKey = sprintf('mocf_v%d_cat_%d_lang%d_shop%d', $ver, $idCategory, $langId, $shopId);

            $json = $this->getFromCache($cacheKey, function () use ($idCategory, $langId, $shopId) {
                $category = new Category($idCategory, $langId, $shopId);
                if (!Validate::isLoadedObject($category)) {
                    return '';
                }
                $html = (string) ($category->additional_description ?? '');
                if ('' === trim(strip_tags($html))) {
                    return '';
                }
                $json = $this->buildFaqJsonLdFromHtml($html);
                return $json ?: '';
            }, 600); // 10 min

            if ($json) {
                // Output in head
                return '<script type="application/ld+json">' . $json . '</script>';
            }
            return '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function buildFaqJsonLdFromHtml($html)
    {
        if (!is_string($html) || $html === '') {
            return null;
        }
        $content = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>';
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML($content, LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED);
        libxml_clear_errors();
        if (!$loaded) {
            return null;
        }
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*[self::h2 or self::h3 or self::h4 or contains(concat(" ", normalize-space(@class), " "), " faq-q ")]');
        if (!$nodes || $nodes->length === 0) {
            return null;
        }
        $faqs = [];
        foreach ($nodes as $h) {
            $q = trim($h->textContent ?? '');
            if ($q === '') { continue; }
            $answerParts = [];
            for ($el = $h->nextSibling; $el !== null; $el = $el->nextSibling) {
                if ($el instanceof DOMElement) {
                    $tag = strtolower($el->tagName);
                    if (in_array($tag, ['h2','h3','h4'], true)) { break; }
                    if (in_array($tag, ['p','ul','ol','div','pre','blockquote','table'], true)) {
                        $text = trim($el->textContent ?? '');
                        if ($text !== '') { $answerParts[] = $text; }
                    }
                }
            }
            $a = trim(implode("\n", $answerParts));
            if ($a !== '') {
                $faqs[] = [
                    '@type' => 'Question',
                    'name' => $q,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $a,
                    ],
                ];
            }
        }
        if (empty($faqs)) { return null; }
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs,
        ];
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function getFromCache($key, callable $compute, $ttl = 600)
    {
        $cache = null;
        try {
            if ($this->context->controller && method_exists($this->context->controller, 'getContainer')) {
                $cache = $this->context->controller->getContainer()->get('cache.app');
            }
        } catch (\Throwable $e) { $cache = null; }

        if ($cache && method_exists($cache, 'get')) {
            try { return $cache->get($key, function () use ($compute) { return $compute(); }); } catch (\Throwable $e) {}
        }
        if ($cache && method_exists($cache, 'getItem') && method_exists($cache, 'save')) {
            try {
                $item = $cache->getItem($key);
                if ($item->isHit()) return $item->get();
                $value = $compute();
                $item->set($value);
                if (method_exists($item, 'expiresAfter')) { $item->expiresAfter($ttl); }
                $cache->save($item);
                return $value;
            } catch (\Throwable $e) {}
        }
        return $compute();
    }
}
