# adf-tools [![Tweet](https://img.shields.io/twitter/url/http/shields.io.svg?style=social)](https://twitter.com/intent/tweet?text=Atlassian%20Document%20Format%20PHP%20Tools.&url=https://github.com/DamienHarper/adf-tools&hashtags=adf-tools)

[![Latest Stable Version](https://poser.pugx.org/damienharper/adf-tools/v/stable)](https://packagist.org/packages/damienharper/adf-tools)
[![Latest Unstable Version](https://poser.pugx.org/damienharper/adf-tools/v/unstable)](https://packagist.org/packages/damienharper/adf-tools)
[![adf-tools CI](https://github.com/DamienHarper/adf-tools/actions/workflows/ci-2.x.yml/badge.svg)](https://github.com/DamienHarper/adf-tools/actions/workflows/ci-2.x.yml)
[![codecov](https://codecov.io/gh/DamienHarper/adf-tools/branch/main/graph/badge.svg)](https://app.codecov.io/gh/DamienHarper/adf-tools/branch/main)
[![License](https://poser.pugx.org/damienharper/adf-tools/license)](https://packagist.org/packages/damienharper/adf-tools)
[![Total Downloads](https://poser.pugx.org/damienharper/adf-tools/downloads)](https://packagist.org/packages/damienharper/adf-tools)
[![Monthly Downloads](https://poser.pugx.org/damienharper/adf-tools/d/monthly)](https://packagist.org/packages/damienharper/adf-tools)
[![Daily Downloads](https://poser.pugx.org/damienharper/adf-tools/d/daily)](https://packagist.org/packages/damienharper/adf-tools)

Atlassian Document Format PHP Tools

The purpose of `adf-tools` is to provide an easy way to build, import, parse and export documents based on Atlassian Document
Format (ADF), the format of the rich texts of Jira Cloud and Confluence Cloud.

```php
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->paragraph()
        ->text('Hello ')
        ->strong('world')
        ->text('!')
    ->end()
;

$json = $document->toJson();                          // for the API of Jira or Confluence
$html = new HtmlExporter()->export($document);        // <div class="adf-container"><p>Hello <strong>world</strong>!</p></div>
$markdown = new MarkdownExporter()->export($document); // Hello **world**!

$document = Document::fromJson($json);
$document = new MarkdownImporter()->import('Hello **world**!'); // HtmlImporter for HTML
```

**[Try it online](https://damienharper.github.io/adf-tools/)**: paste a document of Jira or Confluence, see its HTML, its Markdown and
the PHP code that builds it. The library runs in your browser, the document is not sent anywhere.

## Documentation
- [Getting started](docs/getting-started.md)
- [Building a document](docs/building.md)
- [Importing Markdown and HTML](docs/importing.md)
- [Loading a document](docs/loading.md)
- [Searching and transforming](docs/transforming.md)
- [Templates](docs/templates.md)
- [Comparing two versions](docs/comparing.md)
- [Splitting by section](docs/splitting.md), for a search index or a language model
- [Exporting a document](docs/exporting.md): HTML, Markdown, plain text
- [Nodes and marks](docs/reference.md)
- [Upgrading from 1.x to 2.0](docs/upgrade/v2.md)

This is the documentation of 2.x; the one of 1.x is on its [branch](https://github.com/DamienHarper/adf-tools/blob/1.x/doc/index.md).
The format itself is described by Atlassian: [structure](https://developer.atlassian.com/cloud/jira/platform/apis/document/structure/)
and [JSON schema](https://unpkg.com/@atlaskit/adf-schema/dist/json-schema/v1/full.json).

### Using Symfony?

[adf-bundle](https://github.com/DamienHarper/adf-bundle) brings the library to Symfony: Twig filters, a Doctrine type, and a
form field written in Markdown with a live preview.

### Using an AI coding agent?

The package ships an [Agent Skill](https://agentskills.io) describing its API, in `vendor/damienharper/adf-tools/skills/`
once installed: [skills/adf-tools/SKILL.md](skills/adf-tools/SKILL.md).


## Version Information
| Version | Status                      | Requirements | Badges                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
|:--------|:----------------------------|:-------------|:------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| 2.x     | Active development :rocket: | PHP >= 8.4   | [![adf-tools 2.x CI](https://github.com/DamienHarper/adf-tools/actions/workflows/ci-2.x.yml/badge.svg)](https://github.com/DamienHarper/adf-tools/actions/workflows/ci-2.x.yml) <br/>[![codecov](https://codecov.io/gh/DamienHarper/adf-tools/branch/main/graph/badge.svg)](https://app.codecov.io/gh/DamienHarper/adf-tools/branch/main) |
| 1.x     | Bug and security fixes      | PHP >= 8.1   | [![adf-tools 1.x CI](https://github.com/DamienHarper/adf-tools/actions/workflows/ci-1.x.yml/badge.svg?branch=1.x)](https://github.com/DamienHarper/adf-tools/actions/workflows/ci-1.x.yml) <br/>[![codecov](https://codecov.io/gh/DamienHarper/adf-tools/branch/1.x/graph/badge.svg)](https://app.codecov.io/gh/DamienHarper/adf-tools/branch/1.x) |

Changelog is available [here](https://github.com/DamienHarper/adf-tools/releases) and what to check when updating to 2.0 [here](docs/upgrade/v2.md).


## Contributing
`adf-tools` is an open source project. Contributions made by the community are welcome.
Send us your ideas, code reviews, pull requests and feature requests to help us improve this project.

Do not forget to provide unit tests when contributing to this project.
See [CONTRIBUTING.md](CONTRIBUTING.md) for the commands.


## Credits
- Thanks to [all contributors](https://github.com/DamienHarper/adf-tools/graphs/contributors)
- Special thanks to [JetBrains](https://www.jetbrains.com/?from=adf-tools) for their *Licenses for Open Source Development*


## License
`adf-tools` is free to use and is licensed under the [MIT license](http://www.opensource.org/licenses/mit-license.php)
