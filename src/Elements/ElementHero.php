<?php
namespace Antlion\ElementHero\Elements;

use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\ToggleCompositeField;
use TractorCow\Colorpicker\Forms\ColorField;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\LinkField\Form\MultiLinkField;
use SilverStripe\LinkField\Models\Link;

class ElementHero extends BaseElement
{
    private static array $db = [
        'Title'          => 'Varchar(255)',     // Headline
        'Content'        => 'HTMLText',
        'Theme'          => 'Enum("light,dark","dark")',
        'OverlayOpacity' => 'Int',
        'Height'         => 'Enum("auto,short,medium,tall,full","tall")',
        'VerticalAlign'  => 'Enum("top,middle,bottom","middle")',
        'HorizontalAlign'=> 'Enum("left,center,right","left")',
        'Padding'             => 'Enum("none,20px,40px,60px","none")',
        'BackgroundColor'     => 'Varchar(20)',
        'BackgroundAttachment'=> "Enum('scroll,fixed,local','scroll')",
        'OverlayColor'        => 'Varchar(20)',
        'LinkWholeHero'       => 'Boolean',
    ];

    private static array $has_one = [
        'BackgroundImage' => Image::class,
    ];

    private static array $has_many = [
        'Links' => Link::class . '.Owner',
    ];

    private static array $defaults = [
        'VerticalAlign'   => 'middle',
        'HorizontalAlign' => 'left',
        'Padding'         => '20px',
        'Theme'           => 'dark',
        'Height'          => 'tall',
    ];

    private static array $owns = [
        'BackgroundImage',
        'Links',
    ];

    private static string $icon       = 'font-icon-block-banner';
    private static string $table_name = 'ElementHero';

    public function getType(): string
    {
        return 'Hero';
    }

    public function inlineEditable(): bool
    {
        return false;
    }

    public function getCMSFields(): FieldList
    {
        $fields = parent::getCMSFields();

        $fields->removeByName([
            'Theme',
            'Height',
            'VerticalAlign',
            'HorizontalAlign',
            'Padding',
            'OverlayOpacity',
            'Links',
            'BackgroundImage',
            'BackgroundColor',
            'BackgroundAttachment',
            'OverlayColor',
            'LinkWholeHero',
        ]);

        $fields->addFieldsToTab('Root.Main', [
            TextField::create('Title', 'Headline'),
            HTMLEditorField::create('Content', 'Hero Content'),

            ToggleCompositeField::create('LayoutSettings', 'Layout', [
                DropdownField::create('Height', 'Height', [
                    'auto'   => 'Auto',
                    'short'  => 'Short',
                    'medium' => 'Medium',
                    'tall'   => 'Tall',
                    'full'   => 'Full viewport',
                ]),
                DropdownField::create('HorizontalAlign', 'Horizontal alignment', [
                    'left'   => 'Left',
                    'center' => 'Center',
                    'right'  => 'Right',
                ]),
                DropdownField::create('VerticalAlign', 'Vertical alignment', [
                    'top'    => 'Top',
                    'middle' => 'Middle',
                    'bottom' => 'Bottom',
                ]),
                DropdownField::create('Padding', 'Content padding', [
                    'none' => 'None',
                    '20px' => 'Small (20px)',
                    '40px' => 'Medium (40px)',
                    '60px' => 'Large (60px)',
                ]),
            ])->setStartClosed(true),

            ToggleCompositeField::create('BackgroundSettings', 'Background', [
                UploadField::create('BackgroundImage', 'Background image')
                    ->setFolderName('uploads/elements/hero-slides')
                    ->setAllowedFileCategories('image/supported'),
                ColorField::create('BackgroundColor', 'Background color'),
                DropdownField::create('BackgroundAttachment', 'Background attachment', [
                    'scroll' => 'Scroll (default)',
                    'fixed'  => 'Fixed (parallax)',
                    'local'  => 'Local',
                ]),
            ])->setStartClosed(true),

            ToggleCompositeField::create('OverlayThemeSettings', 'Overlay & Theme', [
                DropdownField::create('Theme', 'Text theme', [
                    'light' => 'Light (dark text)',
                    'dark'  => 'Dark (white text)',
                ])->setDescription('Sets the default text color for content over the background'),
                ColorField::create('OverlayColor', 'Overlay color'),
                NumericField::create('OverlayOpacity', 'Overlay opacity (0–100)')
                    ->setDescription('0 = none, 100 = fully opaque. Requires Overlay color to be set for a custom color.'),
            ])->setStartClosed(true),

            MultiLinkField::create('Links', 'Button Links'),
            CheckboxField::create('LinkWholeHero', 'Make the whole hero a link')
                ->setDescription($this->linkWholeHeroDescription()),
        ]);

        return $fields;
    }

    private function linkWholeHeroDescription(): string
    {
        $count = $this->isInDB() ? $this->Links()->count() : 0;
        $base = 'Uses the button link: clicking anywhere on the hero follows it, and the background image zooms on hover.';

        if ($count === 1) {
            return $base;
        }

        return $base . ' Only works with exactly one button link'
            . ($count > 1 ? " (this hero has $count), so it is off until the others are removed." : ': add one, then save.');
    }

    /** The whole-hero option applies only with exactly one link. */
    public function IsWholeLink(): bool
    {
        return (bool) $this->LinkWholeHero && $this->Links()->count() === 1;
    }

    /**
     * When the whole hero is a link, the background image moves to its own
     * layer so it can zoom on hover. Not with a fixed (parallax) background,
     * which a transformed layer would break.
     */
    public function HasZoomLayer(): bool
    {
        return $this->IsWholeLink()
            && $this->BackgroundImageID
            && $this->BackgroundImage()->exists()
            && $this->BackgroundAttachment !== 'fixed';
    }

    public function ZoomLayerStyle(): string
    {
        return "background-image: url('" . $this->BackgroundImage()->URL . "');";
    }

    // 0–100 int -> 0–1 float string
    public function OverlayOpacityCss(): string
    {
        $pct = max(0, min(100, (int) $this->OverlayOpacity));
        return (string) round($pct / 100, 2);
    }

    public function HasOverlay(): bool
    {
        return (int) $this->OverlayOpacity > 0;
    }

    // Inline style string for the outer hero wrapper
    public function HeroStyle(): string
    {
        $parts = [];

        if ($this->BackgroundImageID && $this->BackgroundImage()->exists() && !$this->HasZoomLayer()) {
            $parts[] = "background-image: url('" . $this->BackgroundImage()->URL . "')";
        }

        if ($rgb = $this->BackgroundRGBA()) {
            $parts[] = 'background-color: ' . $rgb;
        }

        if ($this->BackgroundAttachment && $this->BackgroundAttachment !== 'scroll') {
            $parts[] = 'background-attachment: ' . $this->BackgroundAttachment;
        }

        return $parts ? implode('; ', $parts) . ';' : '';
    }

    // Inline style string for the overlay div
    public function OverlayStyle(): string
    {
        if ($rgba = $this->OverlayRGBA()) {
            // rgba already carries the alpha, so reset opacity to 1
            return 'background-color: ' . $rgba . '; opacity: 1;';
        }
        // No color set — use opacity only; CSS var provides the theme default color
        return '--hero-overlay: ' . $this->OverlayOpacityCss() . ';';
    }

    public function BackgroundRGBA(): ?string
    {
        $hex = (string) $this->BackgroundColor;
        if (!$hex) {
            return null;
        }

        $rgb = $this->hexToRgb($hex);
        return $rgb ? sprintf('rgb(%d,%d,%d)', $rgb[0], $rgb[1], $rgb[2]) : null;
    }

    public function OverlayRGBA(): ?string
    {
        $hex = (string) $this->OverlayColor;
        $opacity = (float) $this->OverlayOpacityCss();

        if (!$hex || $opacity <= 0) {
            return null;
        }

        $rgb = $this->hexToRgb($hex);
        return $rgb ? sprintf('rgba(%d,%d,%d,%.2f)', $rgb[0], $rgb[1], $rgb[2], $opacity) : null;
    }

    private function hexToRgb(string $hex): ?array
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3) {
            $hex = "{$hex[0]}{$hex[0]}{$hex[1]}{$hex[1]}{$hex[2]}{$hex[2]}";
        }

        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return null;
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    public function HorizontalAlignClass(): string
    {
        return match ($this->HorizontalAlign) {
            'center' => 'align-center text-center',
            'right'  => 'align-right text-right',
            'left'   => 'align-left text-left',
            default  => '',
        };
    }

    public function VerticalAlignClass(): string
    {
        return match ($this->VerticalAlign) {
            'top'    => 'align-self-top',
            'middle' => 'align-self-middle',
            'bottom' => 'align-self-bottom',
            default  => '',
        };
    }

    public function PaddingClass(): string
    {
        return match ($this->Padding) {
            'none' => '',
            '20px' => 'p-20',
            '40px' => 'p-40',
            '60px' => 'p-60',
            default => 'p-20',
        };
    }

    /**
     * Cache key for the front-end render: this element's own fields are all
     * covered by LastEdited, but Links is a separate has_many relation that
     * doesn't touch this row when a link is added, removed, or edited.
     */
    public function getCacheKey(): string
    {
        $links = $this->Links();

        return md5(implode('|', [
            $this->ID,
            $this->LastEdited,
            $links->count(),
            implode('-', $links->column('ID')),
            $links->max('LastEdited'),
        ]));
    }
}
