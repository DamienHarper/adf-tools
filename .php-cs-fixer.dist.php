<?php
declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

return (new Config())
    ->setParallelConfig(ParallelConfigFactory::detect()) // @TODO 4.0 no need to call this manually :poop:
    ->setRiskyAllowed(true)
    ->setRules([
        '@PHP8x4Migration' => true,
        '@Symfony' => true,
        '@Symfony:risky' => true,
        '@PhpCsFixer' => true,
        '@PhpCsFixer:risky' => true,
        '@PHPUnit10x0Migration:risky' => true,
        'general_phpdoc_annotation_remove' => [
            'annotations' => [
                'expectedDeprecation',
                'expectedException',
                'expectedExceptionMessage',
                'expectedExceptionMessageRegExp',
            ],
        ],
        'ordered_interfaces' => true,
        'ordered_traits' => true,
        'phpdoc_to_param_type' => true,
        'phpdoc_to_property_type' => true,
        'phpdoc_to_return_type' => true,
        'regular_callable_call' => true,
        'simplified_if_return' => true,
        'get_class_to_class_keyword' => true,
        // the indentation shows the nesting of a document built with a chain of calls
        'method_chaining_indentation' => false,
        'mb_str_functions' => true,
        'modernize_strpos' => true,
        'no_useless_concat_operator' => false,
        'numeric_literal_separator' => true,
        'string_implicit_backslashes' => true, // https://github.com/PHP-CS-Fixer/PHP-CS-Fixer/pull/7786
        'php_unit_test_case_static_method_calls' => false,
        'php_unit_test_class_requires_covers' => false,
        'single_line_comment_style' => false,
        'phpdoc_to_comment' => false,
    ])
    ->setFinder(
        (new Finder())
            ->ignoreDotFiles(false)
            ->ignoreVCSIgnored(true)
            ->in(__DIR__.'/demo')
            ->in(__DIR__.'/src')
            ->in(__DIR__.'/tests')
    )
    ;
