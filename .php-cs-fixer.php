<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;
use PhpCsFixerCustomFixers\Fixer\ReadonlyPromotedPropertiesFixer;

// php-cs-fixer runs from the phar, so vendor/autoload.php must not be loaded: only autoload the custom fixers
spl_autoload_register(static function (string $class): void {
    $prefix = 'PhpCsFixerCustomFixers\\';

    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/vendor/kubawerlos/php-cs-fixer-custom-fixers/src/'
            . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

$finder = Finder::create()
    ->in(['src', 'test', 'integrations', 'examples', 'benchmarks']);

$config = new Config('jc-profile-cs-fixer');
$config->setParallelConfig(ParallelConfigFactory::detect());

return $config
    ->setFinder($finder)
    ->setRiskyAllowed(true)
    ->registerCustomFixers(new PhpCsFixerCustomFixers\Fixers())
    ->setRules([
        '@PSR12' => true,
        'blank_line_before_statement' => [
            'statements' => [
                'for',
                'foreach',
                'if',
                'switch',
                'return',
            ],
        ],
        'class_attributes_separation' => [
            'elements' => [
                'method' => 'one',
            ],
        ],
        'global_namespace_import' => [
            'import_classes' => true,
            'import_constants' => null,
            'import_functions' => null,
        ],
        'no_unused_imports' => true,
        // Same grouping as the mago formatter (`separate-use-types`)
        'ordered_imports' => [
            'sort_algorithm' => 'alpha',
            'imports_order' => ['class', 'function', 'const'],
        ],
        'phpdoc_align' => ['align' => 'vertical'],
        'phpdoc_trim' => true,
        'static_lambda' => true,
        'trailing_comma_in_multiline' => [
            'elements' => [
                'arguments',
                'arrays',
                'match',
                'parameters',
            ],
        ],
        'yoda_style' => [
            'equal' => true,
            'identical' => true,
        ],
        'no_empty_phpdoc' => true,
        'no_superfluous_phpdoc_tags' => [
            'allow_mixed' => true,
            'allow_unused_params' => false,
        ],
        'phpdoc_no_empty_return' => true,
        'phpdoc_scalar' => true,
        'no_empty_statement' => true,
        // Doctrine Annotations resolves the class names in `@var` at runtime, they must stay fully qualified
        'fully_qualified_strict_types' => false,
        'modifier_keywords' => [
            'elements' => ['const', 'method', 'property'],
        ],
        ReadonlyPromotedPropertiesFixer::name() => true,
        'single_quote' => true,
        'function_declaration' => [
            'closure_function_spacing' => 'one',
            'closure_fn_spacing' => 'none',
        ],
        'class_definition' => false,
        'php_unit_method_casing' => ['case' => 'camel_case'],
        'php_unit_test_annotation' => ['style' => 'prefix'],
    ]);
