<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Support;

use DOMDocument;
use DOMXPath;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\FieldDefinitionNode;
use GraphQL\Language\AST\NodeList;
use GraphQL\Language\Parser;
use Magento\Framework\Component\ComponentRegistrar;

trait ModuleFiles
{
    /**
     * @param string $moduleName
     * @return string
     */
    private function moduleDir(string $moduleName = 'MageOS_TurnstileGraphQl'): string
    {
        if ($moduleName === 'MageOS_TurnstileGraphQl') {
            return dirname(__DIR__, 3);
        }
        $dir = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, $moduleName);
        $this->assertNotNull($dir, $moduleName . ' is not registered');
        return $dir;
    }

    /**
     * @param string $moduleName
     * @return DOMXPath
     */
    private function graphQlDi(string $moduleName = 'MageOS_TurnstileGraphQl'): DOMXPath
    {
        $document = new DOMDocument();
        $this->assertTrue($document->load($this->moduleDir($moduleName) . '/etc/graphql/di.xml'));
        return new DOMXPath($document);
    }

    /**
     * @param string $moduleName
     * @return DocumentNode
     */
    private function schema(string $moduleName = 'MageOS_TurnstileGraphQl'): DocumentNode
    {
        $source = file_get_contents($this->moduleDir($moduleName) . '/etc/schema.graphqls');
        $this->assertIsString($source);
        return Parser::parse($source);
    }

    /**
     * @param DocumentNode $schema
     * @param string $typeName
     * @return array
     */
    private function enumValues(DocumentNode $schema, string $typeName): array
    {
        $values = [];
        foreach ($schema->definitions as $definition) {
            if (isset($definition->values) && $definition->name->value === $typeName) {
                foreach ($definition->values as $value) {
                    $values[] = $value->name->value;
                }
            }
        }
        return $values;
    }

    /**
     * @param DocumentNode $schema
     * @param string $typeName
     * @return FieldDefinitionNode[]
     */
    private function fields(DocumentNode $schema, string $typeName): array
    {
        $fields = [];
        foreach ($schema->definitions as $definition) {
            if (isset($definition->fields)
                && $definition->fields instanceof NodeList
                && $definition->name->value === $typeName
            ) {
                foreach ($definition->fields as $field) {
                    $fields[$field->name->value] = $field;
                }
            }
        }
        return $fields;
    }

    /**
     * Items of an array argument of a type in a graphql-area di.xml.
     *
     * @param DOMXPath $xpath
     * @param string $type
     * @param string $argument
     * @return array<string, string>
     */
    private function arrayArgument(DOMXPath $xpath, string $type, string $argument): array
    {
        $items = [];
        $query = sprintf('/config/type[@name="%s"]/arguments/argument[@name="%s"]/item', $type, $argument);
        foreach ($xpath->query($query) as $item) {
            $items[$item->getAttribute('name')] = trim($item->textContent);
        }
        return $items;
    }
}
