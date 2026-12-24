<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Integration;

use Craft;
use craft\base\Element;
use craft\elements\Entry;
use craft\errors\GqlException;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\GqlSchema;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use lindemannrock\smartlinkmanager\fields\SmartLinkField;
use lindemannrock\smartlinkmanager\tests\TestCase;

/**
 * Pins SmartLink field GraphQL output for entries/elements.
 *
 * @since 5.30.0
 */
final class SmartLinkFieldGraphqlTest extends TestCase
{
    private ?GqlSchema $previousSchema = null;

    protected function setUp(): void
    {
        parent::setUp();
        try {
            $this->previousSchema = Craft::$app->getGql()->getActiveSchema();
        } catch (GqlException) {
            // Console tests normally start without a schema.
        }
        $primary = Craft::$app->getSites()->getPrimarySite();
        Craft::$app->getGql()->setActiveSchema(new GqlSchema(['scope' => ["sites.$primary->uid:read"]]));
    }

    protected function tearDown(): void
    {
        Craft::$app->getGql()->setActiveSchema($this->previousSchema);
        parent::tearDown();
    }

    public function testSavedSelectionsUseActualTargetSitesAndKeepTheirOrderAcrossSchemas(): void
    {
        if (($_SERVER['SMARTLINK_MANAGER_TEST_PROJECT_ROOT'] ?? null) !== Craft::getAlias('@root')) {
            self::markTestSkipped('Project configuration changes require the disposable Craft fixture.');
        }

        $app = Craft::$app;
        $sites = $app->getSites();
        $current = $sites->getCurrentSite();
        [$primary, $other] = array_values($sites->getAllSites());
        $first = $this->seedSmartLink();
        $second = $this->seedSmartLink(['enabled' => false]);
        $ids = [$second->id, $first->id];
        $name = 'selection' . bin2hex(random_bytes(5));
        $single = new SmartLinkField(['name' => 'One', 'handle' => $name . 'One']);
        $multiple = new SmartLinkField(['name' => 'Many', 'handle' => $name . 'Many', 'allowMultiple' => true]);
        $type = new EntryType(['name' => $name, 'handle' => $name, 'hasTitleField' => true]);
        $section = new Section(['name' => $name, 'handle' => $name, 'type' => Section::TYPE_CHANNEL]);
        $schemas = [];

        try {
            self::assertTrue($app->getFields()->saveField($single));
            self::assertTrue($app->getFields()->saveField($multiple));
            $layout = new FieldLayout(['type' => Entry::class]);
            $tab = new FieldLayoutTab(['name' => 'Content']);
            $tab->setLayout($layout);
            $tab->setElements([new EntryTitleField(), new CustomField($single), new CustomField($multiple)]);
            $layout->setTabs([$tab]);
            $type->setFieldLayout($layout);
            self::assertTrue($app->getEntries()->saveEntryType($type));
            $section->setEntryTypes([$type]);
            $section->setSiteSettings([new Section_SiteSettings(['siteId' => $primary->id, 'enabledByDefault' => true])]);
            self::assertTrue($app->getEntries()->saveSection($section));
            $entry = new Entry([
                'sectionId' => $section->id,
                'typeId' => $type->id,
                'siteId' => $primary->id,
                'authorId' => 1,
                'title' => 'Selections',
            ]);
            self::assertTrue($app->getElements()->saveElement($entry), json_encode($entry->getErrors()));
            $this->trackElementForCleanup($entry->id);
            $entry->setFieldValue($single->handle, [$first->id]);
            $entry->setFieldValue($multiple->handle, $ids);
            self::assertTrue($app->getElements()->saveElement($entry), json_encode($entry->getErrors()));
            // Rebuild the schema with the newly saved entry layout.
            $app->getGql()->flushCaches();

            $sites->setCurrentSite($other);
            $query = <<<GRAPHQL
{
  entry(id: $entry->id, site: "$primary->handle") {
    id
    ... on {$entry->getGqlTypeName()} {
      one: $single->handle { id siteId }
      many: $multiple->handle { id siteId }
    }
  }
}
GRAPHQL;
            $scope = ["sections.$section->uid:read", "sites.$primary->uid:read"];
            foreach ([false, true] as $allowed) {
                if ($allowed) {
                    $scope[] = "sites.$other->uid:read";
                }
                $schema = new GqlSchema(['name' => $name . count($schemas), 'scope' => $scope]);
                $schemas[] = $schema;
                self::assertTrue($app->getGql()->saveSchema($schema));
                $result = $app->getGql()->executeQuery($schema, $query);
                self::assertArrayNotHasKey('errors', $result, json_encode($result));
                $rows = array_map(static fn(int $id): array => ['id' => $id, 'siteId' => $other->id], $ids);
                self::assertSame([
                    'id' => (string)$entry->id,
                    'one' => $allowed ? $rows[1] : null,
                    'many' => $allowed ? $rows : [],
                ], $result['data']['entry']);
            }
            $saved = Entry::find()->id($entry->id)->siteId($primary->id)->one();
            self::assertSame([$first->id], $saved->getFieldValue($single->handle)->ids());
            self::assertSame($ids, $saved->getFieldValue($multiple->handle)->ids());
            self::assertTrue($this->smartLinks->deleteSmartLink($first));
            self::assertTrue($app->getElements()->restoreElement($first));
            $reopened = Entry::find()->id($entry->id)->siteId($primary->id)->one();
            self::assertSame([$first->id], $reopened->getFieldValue($single->handle)->ids());
            self::assertSame($ids, $reopened->getFieldValue($multiple->handle)->ids());
            foreach ($ids as $id) {
                self::assertSame(0, $this->fetchHitsFromDb($id));
                self::assertSame(0, $this->countRows('{{%smartlinkmanager_analytics}}', ['linkId' => $id]));
            }
        } finally {
            $app->getGql()->flushCaches();
            $sites->setCurrentSite($current);
            foreach ($schemas as $schema) {
                if ($schema->id) {
                    $app->getGql()->deleteSchemaById($schema->id);
                }
            }
            if ($section->id) {
                $app->getEntries()->deleteSection($section);
            }
            if ($type->id) {
                $app->getEntries()->deleteEntryType($type);
            }
            foreach ([$single, $multiple] as $field) {
                if ($field->id) {
                    $app->getFields()->deleteField($field);
                }
            }
        }
    }

    public function testFieldGraphqlResolvesSingleSmartLinkObject(): void
    {
        $smartLink = $this->seedSmartLink([
            'title' => 'Field GraphQL SmartLink',
            'slug' => str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'field-one')),
            'fallbackUrl' => 'https://example.com/field-one',
        ]);
        $field = new SmartLinkField([
            'handle' => 'smartLink',
            'allowMultiple' => false,
        ]);
        $element = $this->fieldElement([$smartLink->id]);

        $definition = $field->getContentGqlType();
        self::assertIsArray($definition);
        self::assertSame('smartLink', $definition['name']);
        self::assertSame('SmartLinkManagerSmartLink', $definition['type']->name);
        self::assertIsCallable($definition['resolve']);

        $resolved = $definition['resolve']($element);

        self::assertIsArray($resolved);
        self::assertSame($smartLink->id, $resolved['id']);
        self::assertSame($smartLink->slug, $resolved['slug']);
        self::assertSame('https://example.com/field-one', $resolved['fallbackUrl']);
        self::assertArrayHasKey('url', $resolved);
        self::assertArrayHasKey('qrCodeUrl', $resolved);
        self::assertNull($definition['resolve']($this->fieldElement([])));
    }

    public function testFieldGraphqlResolvesMultipleSmartLinkObjects(): void
    {
        $first = $this->seedSmartLink([
            'slug' => str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'field-first')),
            'fallbackUrl' => 'https://example.com/field-first',
        ]);
        $second = $this->seedSmartLink([
            'slug' => str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'field-second')),
            'fallbackUrl' => 'https://example.com/field-second',
        ]);
        $field = new SmartLinkField([
            'handle' => 'smartLinks',
            'allowMultiple' => true,
        ]);
        $third = $this->seedSmartLink();
        $expectedIds = [$second->id, $first->id, $third->id];
        $element = $this->fieldElement($expectedIds);

        $definition = $field->getContentGqlType();
        self::assertIsArray($definition);
        self::assertSame('smartLinks', $definition['name']);
        self::assertSame('SmartLinkManagerSmartLink', $definition['type']->getWrappedType()->name);

        $resolved = $definition['resolve']($element);

        self::assertIsArray($resolved);
        self::assertCount(3, $resolved);
        self::assertSame($expectedIds, array_column($resolved, 'id'));
    }

    /**
     * @param array<int|null> $ids
     */
    private function fieldElement(array $ids): SmartLinkFieldGraphqlTestElement
    {
        $element = new SmartLinkFieldGraphqlTestElement();
        $element->id = 123456;
        $element->siteId = Craft::$app->getSites()->getPrimarySite()->id;
        $element->selectedSmartLinkIds = array_values(array_filter($ids));

        return $element;
    }
}

/**
 * Minimal saved-element stand-in for exercising SmartLinkField GraphQL output.
 *
 * @internal
 */
final class SmartLinkFieldGraphqlTestElement extends Element
{
    /**
     * @var array<int>
     */
    public array $selectedSmartLinkIds = [];

    public static function displayName(): string
    {
        return 'SmartLink field GraphQL test element';
    }

    public function getFieldValue(string $fieldHandle): mixed
    {
        return $this->selectedSmartLinkIds;
    }
}
