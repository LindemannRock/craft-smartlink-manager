<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\fields;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\base\PreviewableFieldInterface;
use craft\elements\db\ElementQueryInterface;
use craft\helpers\Gql;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkQuery;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\gql\resolvers\SmartLinkResolver;
use lindemannrock\smartlinkmanager\gql\types\SmartLinkType as GqlSmartLinkType;
use lindemannrock\smartlinkmanager\SmartLinkManager;

/**
 * Smart Link Field
 *
 * @since 1.0.0
 */
class SmartLinkField extends Field implements PreviewableFieldInterface
{
    /**
     * @var string|string[]|null The source keys that the field should be restricted to
     * @since 5.0.0
     */
    public string|array|null $sources = '*';

    /**
     * @var int|null The maximum number of relations this field can have
     * @since 5.0.0
     */
    public ?int $limit = null;

    /**
     * @var string Selection label shown in the element picker
     * @since 5.0.0
     */
    public string $selectionLabel = 'Add a smart link';

    /**
     * @var bool Whether to allow multiple selections
     * @since 5.0.0
     */
    public bool $allowMultiple = false;

    /**
     * @inheritdoc
     */
    public static function displayName(): string
    {
        return SmartLinkManager::$plugin->getSettings()->getDisplayName();
    }

    /**
     * @inheritdoc
     */
    public static function icon(): string
    {
        return '@lindemannrock/smartlinkmanager/icon-mask.svg';
    }

    /**
     * @inheritdoc
     */
    public static function elementType(): string
    {
        return SmartLink::class;
    }

    /**
     * @inheritdoc
     */
    public static function defaultSelectionLabel(): string
    {
        return Craft::t('smartlink-manager', 'Add a smart link');
    }

    /**
     * @inheritdoc
     */
    public static function valueType(): string
    {
        return SmartLinkQuery::class;
    }

    /**
     * @inheritdoc
     */
    public function getSettingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('smartlink-manager/_components/fields/SmartLinkField/settings', [
            'field' => $this,
        ]);
    }

    /**
     * @inheritdoc
     */
    public function getInputHtml(mixed $value, ?ElementInterface $element = null): string
    {
        if (!($value instanceof ElementQueryInterface)) {
            $value = $this->normalizeValue($value, $element);
        }

        $variables = $this->inputTemplateVariables($value, $element);

        return Craft::$app->getView()->renderTemplate('smartlink-manager/_components/fields/SmartLinkField/input', $variables);
    }

    /**
     * @inheritdoc
     */
    public function getTableAttributeHtml(mixed $value, ElementInterface $element): string
    {
        if (!($value instanceof ElementQueryInterface)) {
            $value = $this->normalizeValue($value, $element);
        }

        $smartLinks = $value->all();

        if (empty($smartLinks)) {
            return '';
        }

        if ($this->allowMultiple) {
            $html = '<ul class="bullets">';
            foreach ($smartLinks as $smartLink) {
                $html .= '<li>' . Craft::$app->getView()->renderTemplate('_elements/element', [
                    'element' => $smartLink,
                ]) . '</li>';
            }
            $html .= '</ul>';
            return $html;
        }

        return Craft::$app->getView()->renderTemplate('_elements/element', [
            'element' => $smartLinks[0],
        ]);
    }

    /**
     * @inheritdoc
     */
    public function normalizeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        if ($value instanceof ElementQueryInterface) {
            return $value;
        }

        $query = SmartLink::find()
            ->status(null);

        // Set the field context
        $query->fieldId = $this->id;

        if ($element && $element->id) {
            $query->ownerId = $element->id;
        } else {
            $query->id = false;
        }

        if (is_array($value)) {
            $query->id = array_values(array_filter($value));
            if (count($query->id) > 1 && count(array_filter($query->id, 'is_numeric')) === count($query->id)) {
                $query->fixedOrder();
            }
        } elseif ($value !== '' && $value !== null) {
            $query->id = [$value];
        } else {
            $query->id = false;
        }

        return $query;
    }

    /**
     * @inheritdoc
     */
    public function serializeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        if (!($value instanceof ElementQueryInterface)) {
            $value = $this->normalizeValue($value, $element);
        }

        return $value->ids();
    }

    /**
     * @inheritdoc
     */
    protected function inputTemplateVariables(mixed $value = null, ?ElementInterface $element = null): array
    {
        if (!($value instanceof ElementQueryInterface)) {
            $value = $this->normalizeValue($value, $element);
        }

        $variables = [
            'field' => $this,
            'id' => $this->getInputId(),
            'name' => $this->handle,
            'elements' => $value->all(),
            'elementType' => static::elementType(),
            'sources' => $this->sources,
            'limit' => $this->allowMultiple ? $this->limit : 1,
            'selectionLabel' => $this->selectionLabel ?: static::defaultSelectionLabel(),
        ];

        return $variables;
    }

    /**
     * @inheritdoc
     */
    public function getElementValidationRules(): array
    {
        $rules = parent::getElementValidationRules();

        if ($this->limit && $this->allowMultiple) {
            $rules[] = [
                'validateLimit',
            ];
        }

        return $rules;
    }

    /**
     * Validates that the number of selected elements doesn't exceed the limit
     *
     * @param ElementInterface $element
     */
    public function validateLimit(ElementInterface $element): void
    {
        $value = $element->getFieldValue($this->handle);

        if (!($value instanceof ElementQueryInterface)) {
            return;
        }

        $count = $value->count();

        if ($count > $this->limit) {
            if (method_exists($element, 'addError')) {
                $label = Craft::t(
                    'smartlink-manager',
                    $this->limit === 1 ? 'smart link' : 'smart links'
                );

                /** @var \craft\base\Element $element */
                $element->addError(
                    $this->handle,
                    Craft::t('smartlink-manager', 'You can only select up to {limit} {label}.', [
                        'limit' => $this->limit,
                        'label' => $label,
                    ])
                );
            }
        }
    }

    /**
     * @inheritdoc
     */
    public function getContentGqlType(): Type|array
    {
        return [
            'name' => $this->handle,
            'type' => $this->allowMultiple ? Type::listOf(GqlSmartLinkType::getType()) : GqlSmartLinkType::getType(),
            'description' => $this->instructions,
            'resolve' => function(
                ElementInterface $source,
                array $arguments = [],
                mixed $context = null,
                ?ResolveInfo $resolveInfo = null,
            ): mixed {
                return $this->resolveGqlValue($source);
            },
        ];
    }

    /**
     * @inheritdoc
     */
    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        if (!($value instanceof ElementQueryInterface)) {
            $value = $this->normalizeValue($value, $element);
        }

        $smartLinks = $value->limit(3)->all();

        if (empty($smartLinks)) {
            return '<span class="light">' . Craft::t('smartlink-manager', 'No smart links selected') . '</span>';
        }

        $html = '<div class="element small">';
        foreach ($smartLinks as $smartLink) {
            $html .= '<div class="chip"><span class="label">' . htmlspecialchars($smartLink->title ?? '', ENT_QUOTES, 'UTF-8') . '</span></div>';
        }

        $total = $value->count();
        if ($total > 3) {
            $html .= '<span class="light">+' . ($total - 3) . ' more</span>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Resolve selected smart links for entry/element GraphQL output.
     *
     * @param ElementInterface $element
     * @return array<int, array<string, mixed>>|array<string, mixed>|null
     */
    private function resolveGqlValue(ElementInterface $element): array|null
    {
        $value = $element->getFieldValue($this->handle);
        if (!($value instanceof ElementQueryInterface)) {
            $value = $this->normalizeValue($value, $element);
        }

        /** @var SmartLink[] $smartLinks */
        $smartLinks = $value->all();
        $allowedSites = array_column(Gql::getAllowedSites(), null, 'id');
        $rows = [];
        foreach ($smartLinks as $smartLink) {
            if (isset($allowedSites[$smartLink->siteId])) {
                $rows[] = SmartLinkResolver::toArray($smartLink);
            }
        }

        if ($this->allowMultiple) {
            return $rows;
        }

        return $rows[0] ?? null;
    }
}
