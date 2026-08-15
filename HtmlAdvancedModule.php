<?php

/**
 * HtmlAdvancedModule.
 */

declare(strict_types=1);

namespace HtmlBlockAdvanced;

use Fisharebest\Webtrees\Module\HtmlBlockModule;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Module\ModuleCustomTrait;
use Fisharebest\Webtrees\Module\ModuleGlobalInterface;
use Fisharebest\Webtrees\Module\ModuleGlobalTrait;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\FlashMessages;
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\HtmlService;
use Fisharebest\Webtrees\Statistics;
use Fisharebest\Webtrees\Tree;
use Fisharebest\Webtrees\Validator;
use Psr\Http\Message\ServerRequestInterface;
use Fisharebest\Webtrees\View;
use Illuminate\Support\Str;
use Liquid\Liquid;
use Liquid\Template;

use function explode;
use function array_slice;
use function fclose;
use function filesize;
use function fopen;
use function htmlspecialchars_decode;
use function hash;
use function is_file;
use function in_array;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function preg_replace_callback;
use function rawurldecode;
use function str_replace;
use function strtr;
use function strip_tags;
use function strlen;
use function time;
use function trim;
use function usort;

class HtmlAdvancedModule extends HtmlBlockModule implements ModuleCustomInterface, ModuleGlobalInterface
{
    private const MAX_LIQUID_TEMPLATE_BYTES = 65536;
    private const MAX_LIQUID_RENDERED_BYTES = 262144;
    private const MAX_LIQUID_RENDER_TICKS = 1000;
    private const MAX_LIQUID_COLLECTION_CANDIDATES = 500;
    private const MAX_LIQUID_COLLECTION_ITEMS = 50;

   
    use ModuleCustomTrait;
    use ModuleGlobalTrait;

    public const CUSTOM_MODULE           = 'webtrees-HTML-block-advanced';
    public const CUSTOM_GITHUB_USER      = 'photon-flip';
    public const CUSTOM_WEBSITE          = 'https://github.com/' . self::CUSTOM_GITHUB_USER . '/' . self::CUSTOM_MODULE . '/';
           
    private HtmlService $html_service;

    /**
     * HtmlBlockModule bootstrap.
     *
     * @param HtmlService $html_service
     */
    
   public function __construct(HtmlService $html_service)
    {        
      parent::__construct($html_service);  
      $this->html_service = $html_service;
    }     
    
    public function resourcesFolder(): string
    {
        return __DIR__ .  DIRECTORY_SEPARATOR .  'resources' .  DIRECTORY_SEPARATOR;
        
    }
    
    /**
     * Bootstrap.  This function is called on *enabled* modules.
     * It is a good place to register routes and views.
     * Note that it is only called on genealogy pages - not on admin pages.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->registerViews();
    }

    private function registerViews(): void
    {
        View::registerNamespace($this->name(), $this->resourcesFolder() . 'views/');       
    }
    
    /**
     * Raw content, to be added at the end of the <head> element.
     * Typically, this will be <link> and <meta> elements.
     *
     * @return string
     */
    public function headContent(): string
    {
        return '<link rel="stylesheet" href="' . e($this->assetUrl('css/advanced.css')) . '">';       
        
    }
     
    /**
     * How should this module be identified in the control panel, etc.?
     *
     * @return string
     */
    public function title(): string
    {
        /* I18N: Name of a module */
        return I18N::translate('HTML Advanced');
    }

    /**
     * A sentence describing what this module does.
     *
     * @return string
     */
    public function description(): string
    {        
        return I18N::translate('An advanced HTML Block');
        
    }
   
    /**
     * The person or organisation who created this module.
     *
     * @return string
     */
    public function customModuleAuthorName(): string
    {
        return 'MurrayJ';
    }
    
   /**
     * Where to get support for this module.  Perhaps a github respository?
     *
     * @return string
     */
    public function customModuleSupportUrl(): string
    {
        return self::CUSTOM_WEBSITE;
    }
    
    /**
     * Should this block load asynchronously using AJAX?
     *
     * Simple blocks are faster in-line, more complex ones can be loaded later.
     *
     * @return bool
     */
    public function loadAjax(): bool
    {
        return false;
    }   

    /**
     * Can this block be shown on the user’s home page?
     *
     * @return bool
     */
    public function isUserBlock(): bool
    {
        return true;
    }

    /**
     * Can this block be shown on the tree’s home page?
     *
     * @return bool
     */
    public function isTreeBlock(): bool
    {
        return true;
    }
    
    public function customModuleVersion(): string
    {
        return '2.2.6.0';
    }
       
    /**
     * Update the configuration for a block.
     *
     * @param ServerRequestInterface $request
     * @param int                    $block_id
     *
     * @return void
     */
    public function saveBlockConfiguration(ServerRequestInterface $request, int $block_id): void
    {
        $title          = Validator::parsedBody($request)->string('title');
        $html           = Validator::parsedBody($request)->string('html');
        $use_liquid     = Validator::parsedBody($request)->boolean('use_liquid');
        $show_timestamp = Validator::parsedBody($request)->boolean('show_timestamp');
        $languages      = Validator::parsedBody($request)->array('languages');         

        if ($use_liquid) {
            $html = $this->sanitizeLiquidTemplate($html);
            $html = $this->normalizeLiquidSyntaxWhitespace($html);
        } else {
            $html = $this->html_service->sanitize($html);
        }
        $liquid_error = $use_liquid ? $this->liquidTemplateError($html) : null;
        if ($liquid_error !== null) {
            FlashMessages::addMessage(
                I18N::translate('Liquid is enabled for this block, but the template cannot be rendered: %s', $liquid_error),
                'danger'
            );
        }
        
        $this->setBlockSetting($block_id, 'title', $title);
        $this->setBlockSetting($block_id, 'html', $html);
        $this->setBlockSetting($block_id, 'use_liquid', (string) $use_liquid);
        $this->setBlockSetting($block_id, 'show_timestamp', (string) $show_timestamp);
        $this->setBlockSetting($block_id, 'timestamp', (string) time());
        $this->setBlockSetting($block_id, 'languages', implode(',', $languages));            
    }
    
    
    public function editBlockConfiguration(Tree $tree, int $block_id): string
    {
        $this->registerViews();
        $title          = $this->getBlockSetting($block_id, 'title');
        $html           = $this->getBlockSetting($block_id, 'html');
        $use_liquid     = $this->getBlockSetting($block_id, 'use_liquid', '0');
        $show_timestamp = $this->getBlockSetting($block_id, 'show_timestamp', '0');
        $languages      = explode(',', $this->getBlockSetting($block_id, 'languages'));  
                
        $images = [
            'crowd' => $this->assetUrl('images/line-crowd.jpg'),
            'man'   => $this->assetUrl('images/man-profile-blue-line.svg'),
            'tree'  => $this->assetUrl('images/tree.svg'),
            'woman' => $this->assetUrl('images/woman-profile-blue-line.svg'),
        ];
        $templates = [
            $html => I18N::translate('Choose a Template from the dropdown - Warning! Overwrites custom content.'),
            view($this->name() . '::html/compact-sampler', ['images' => $images, 'tree' => $tree]) => I18N::translate('Compact Sampler'),
            view($this->name() . '::html/compact-vanilla', ['tree' => $tree]) => I18N::translate('Compact Vanilla'),
            view($this->name() . '::html/tcgr-introduction') => I18N::translate('Family history introduction (Liquid example)'),
            view($this->name() . '::html/living-people') => I18N::translate('Living people with birth dates (Liquid example)'),
        ];

        return view($this->name() . '::html/config', [
            'html'           => $html,
            'editor_script_url' => $this->assetUrl('js/editor-adapter.js'),
            'languages'      => $languages,
            'liquid_template_error' => $use_liquid === '1' ? $this->liquidTemplateError($html) : null,
            'show_timestamp' => $show_timestamp,
            'templates'      => $templates,
            'title'          => $title,              
            'use_liquid'     => $use_liquid,
        ]);
    }

    /**
     * Render Liquid first, then leave the established webtrees #...# expansion intact.
     *
     * @param array<string,string> $config
     */
    public function getBlock(Tree $tree, int $block_id, string $context, array $config = []): string
    {
        $statistics = Registry::container()->get(Statistics::class);

        $title          = $this->getBlockSetting($block_id, 'title');
        $content        = $this->getBlockSetting($block_id, 'html');
        $show_timestamp = $this->getBlockSetting($block_id, 'show_timestamp');
        $languages      = $this->getBlockSetting($block_id, 'languages');

        if ($languages && !in_array(I18N::languageTag(), explode(',', $languages), true)) {
            return '';
        }

        $use_liquid = $this->getBlockSetting($block_id, 'use_liquid', '0') === '1';
        // A template selected while a rich-text editor is active can lose its
        // form flag. Valid Liquid syntax is unambiguous, so still render it.
        $use_liquid = $use_liquid || (
            preg_match('/(?:\{\{-?.*?-?\}\}|{%\-?.*?\-?%})/s', $content) === 1
            && $this->liquidTemplateError($content) === null
        );

        if ($use_liquid) {
            $content = $this->renderLiquidTemplate($content, $statistics, $tree);
        }

        $title   = $statistics->embedTags($title);
        $content = $statistics->embedTags($content);

        $block_timestamp = (int) $this->getBlockSetting($block_id, 'timestamp', (string) time());

        if ($show_timestamp === '1') {
            $content .= '<br>' . view('components/datetime', ['timestamp' => Registry::timestampFactory()->make($block_timestamp)]);
        }

        if ($context !== self::CONTEXT_EMBED) {
            return view('modules/block-template', [
                'block'      => Str::kebab($this->name()),
                'id'         => $block_id,
                'config_url' => $this->configUrl($tree, $context, $block_id),
                'title'      => e(strip_tags($title)),
                'content'    => $content,
            ]);
        }

        return $content;
    }

    private function renderLiquidTemplate(string $template_source, Statistics $statistics, Tree $tree): string
    {
        $template_source = $this->normalizeLiquidSyntaxWhitespace($template_source);
        if ($this->liquidTemplateError($template_source) !== null) {
            return '';
        }

        $previous_escape_setting = Liquid::get('ESCAPE_BY_DEFAULT');
        $ticks = 0;

        try {
            Liquid::set('ESCAPE_BY_DEFAULT', true);
            $template = new Template();
            $template->setTickFunction(static function () use (&$ticks): void {
                $ticks++;
                if ($ticks > self::MAX_LIQUID_RENDER_TICKS) {
                    throw new \RuntimeException('Liquid render limit reached.');
                }
            });
            $template->parse($template_source);
            $families_total = $this->numericStatistic($statistics->totalFamilies());
            $families_without_children = $this->numericStatistic($statistics->noChildrenFamilies());
            $rendered = $template->render([
                'wt' => [
                    'language'         => I18N::languageTag(),
                    'total_individuals' => $statistics->totalIndividuals(),
                    'total_families'   => $statistics->totalFamilies(),
                    'average_children' => $statistics->averageChildren(),
                    'families'         => [
                        'total'             => $families_total,
                        'with_children'     => $families_total - $families_without_children,
                    ],
                    'sources'          => [
                        'total' => $this->numericStatistic($statistics->totalSources()),
                    ],
                    'living_people' => $this->livingPeople($tree),
                ],
            ]);

            return strlen($rendered) <= self::MAX_LIQUID_RENDERED_BYTES ? $rendered : '';
        } catch (\Throwable) {
            return '';
        } finally {
            Liquid::set('ESCAPE_BY_DEFAULT', $previous_escape_setting);
        }
    }

    private function liquidTemplateError(string $template_source): ?string
    {
        $template_source = $this->normalizeLiquidSyntaxWhitespace($template_source);
        if (strlen($template_source) > self::MAX_LIQUID_TEMPLATE_BYTES) {
            return I18N::translate('The Liquid template is too large.');
        }

        if (preg_match('/{{-?.*?\|.*?-?}}/s', $template_source) === 1) {
            return I18N::translate('Liquid filters are not available yet.');
        }

        preg_match_all('/{{-?\s*(.*?)\s*-?}}/s', $template_source, $variables);
        foreach ($variables[1] as $variable) {
            if (!in_array(trim($variable), ['wt.language', 'wt.total_individuals', 'wt.total_families', 'wt.average_children', 'wt.families.total', 'wt.families.with_children', 'wt.families.average_children', 'wt.sources.total', 'person.name', 'person.birth_date', 'person.url'], true)) {
                return I18N::translate('This Liquid value is not available.');
            }
        }

        preg_match_all('/{%[-\s]*([A-Za-z_][A-Za-z_0-9]*)(.*?)%}/s', $template_source, $tags, PREG_SET_ORDER);
        foreach ($tags as $tag) {
            $name = $tag[1];
            // Users frequently paste Liquid from rich-text editors. Normalize
            // non-breaking and other Unicode whitespace before syntax checking.
            $arguments = preg_replace('/\s+/u', ' ', trim($tag[2])) ?? trim($tag[2]);

            if (in_array($name, ['else', 'endif', 'endunless', 'endfor'], true) && $arguments === '') {
                continue;
            }

            if ($name === 'for' && $arguments === 'person in wt.living_people') {
                continue;
            }

            if (in_array($name, ['if', 'elsif', 'unless'], true)
                && preg_match('/^wt\\.(language|total_individuals|total_families|average_children|families\\.(total|with_children|average_children)|sources\\.total)(?:\\s*(==|!=|>=|<=|>|<)\\s*(?:["\'][^"\']{0,128}["\']|[0-9]+(?:\\.[0-9]+)?))?$/u', $arguments) === 1) {
                continue;
            }

            return I18N::translate('The Liquid tag “%s” is not available.', $name);
        }

        return null;
    }

    private function normalizeLiquidSyntaxWhitespace(string $template_source): string
    {
        // Rich-text editors may encode {{ person.url }} inside an HTML
        // attribute as %7B%7B%20person.url%20%7D%7D. Decode only complete
        // Liquid output expressions, never arbitrary URL values.
        $template_source = preg_replace_callback(
            '/%7B%7B(?:%[0-9A-F]{2}|[^%])*?%7D%7D/i',
            static fn (array $match): string => rawurldecode($match[0]),
            $template_source
        ) ?? $template_source;

        return preg_replace_callback(
            '/(\{\{-?.*?-?\}\}|\{%\-?.*?\-?%\})/s',
            static function (array $match): string {
                // HtmlService correctly encodes comparison operators such as
                // ">". Decode only the Liquid expression before it is parsed.
                $expression = htmlspecialchars_decode($match[0], ENT_QUOTES | ENT_HTML5);

                return preg_replace('/\s+/u', ' ', $expression) ?? $expression;
            },
            $template_source
        ) ?? $template_source;
    }

    /**
     * Preserve Liquid delimiters while the surrounding HTML is XSS-sanitized.
     */
    private function sanitizeLiquidTemplate(string $template_source): string
    {
        $replacements = [];
        $counter = 0;
        $prefix = 'HTMLADVANCEDLIQUID' . hash('sha256', $template_source) . 'TOKEN';
        $protected_source = preg_replace_callback(
            '/(<(?:tbody|thead|tfoot)\b[^>]*>)(.*?)(<\/(?:tbody|thead|tfoot)>)/is',
            static function (array $section) use (&$replacements, &$counter, $prefix): string {
                $content = preg_replace_callback(
                    '/{%\-?.*?\-?%}/s',
                    static function (array $match) use (&$replacements, &$counter, $prefix): string {
                        $id = $prefix . $counter++;
                        $marker = '<tr id="' . $id . '"><td></td></tr>';
                        $replacements[$marker] = $match[0];

                        return $marker;
                    },
                    $section[2]
                ) ?? $section[2];

                return $section[1] . $content . $section[3];
            },
            $template_source
        ) ?? $template_source;

        return strtr($this->html_service->sanitize($protected_source), $replacements);
    }

    private function numericStatistic(string $value): int
    {
        return (int) (preg_replace('/[^0-9]/', '', $value) ?? '0');
    }

    /**
     * Expose only a bounded, privacy-filtered list of scalar display values.
     *
     * @return array<int,array{name:string,birth_date:string,url:string}>
     */
    private function livingPeople(Tree $tree): array
    {
        $people = [];
        $rows = DB::table('individuals')
            ->where('i_file', '=', $tree->id())
            ->select(['i_id', 'i_gedcom'])
            ->orderBy('i_id')
            ->limit(self::MAX_LIQUID_COLLECTION_CANDIDATES)
            ->get();

        foreach ($rows as $row) {
            $individual = Registry::individualFactory()->make($row->i_id, $tree, $row->i_gedcom);
            if (!$individual instanceof Individual || !$individual->canShow() || !$individual->canShowName() || $individual->isDead()) {
                continue;
            }

            $birth_date = $individual->getAllBirthDates()[0] ?? null;
            if ($birth_date === null || !$birth_date->isOK()) {
                continue;
            }

            $people[] = [
                // Liquid escapes output by default. Supply plain display text,
                // not webtrees' HTML fragments for names and date links.
                'name'       => strip_tags($individual->fullName()),
                'birth_date' => strip_tags($birth_date->display($tree)),
                'url'        => $individual->url(),
            ];
        }

        usort($people, static fn (array $first, array $second): int => $first['birth_date'] <=> $second['birth_date']);

        return array_slice($people, 0, self::MAX_LIQUID_COLLECTION_ITEMS);
    }
    
    
    public function bodyContent(): string
    {
        $bodyContent = '<script src="' . $this->assetUrl('js/script.js') .'"></script>';
        return $bodyContent;
    }
 
    /** @return array<string,string> */
    public function customTranslations(string $language): array
    {
        $baseLanguage = explode('-', $language)[0];
        $languageFiles = array_unique([$language, str_replace('-', '_', $language), $baseLanguage]);

        foreach ($languageFiles as $languageFile) {
            foreach (['.mo', '.po'] as $extension) {
                $file = $this->resourcesFolder() . 'lang/' . $languageFile . $extension;
                $minimumSize = $extension === '.mo' ? 28 : 8;
                if (!is_file($file) || filesize($file) < $minimumSize) {
                    continue;
                }

                try {
                    if (class_exists(\Fisharebest\Webtrees\I18N\Translation::class)) {
                        $stream = fopen($file, 'rb');
                        if ($stream === false) {
                            continue;
                        }

                        try {
                            $translation = $extension === '.mo'
                                ? \Fisharebest\Webtrees\I18N\Translation::fromMoStream($stream)
                                : \Fisharebest\Webtrees\I18N\Translation::fromPoStream($stream);

                            return $translation->toArray();
                        } finally {
                            fclose($stream);
                        }
                    }

                    if (class_exists(\Fisharebest\Localization\Translation::class)) {
                        return (new \Fisharebest\Localization\Translation($file))->asArray();
                    }
                } catch (\Throwable) {
                    // Ignore a malformed optional catalog and use the next available language file.
                }
            }
        }

        return [];
    }
}
