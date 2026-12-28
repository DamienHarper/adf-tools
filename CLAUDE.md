# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

`adf-tools` (namespace `DH\Adf`) builds, imports, parses, transforms and exports documents in the Atlassian Document
Format (ADF), the JSON format of the rich texts of Jira and Confluence. Active development targets **2.x** on `main`
(PHP ≥ 8.4, no runtime dependency, PHPUnit 13). `1.x` (PHP ≥ 8.1) receives fixes: open their pull requests against the
`1.x` branch.

The reference for the format is the JSON schema Atlassian publishes on npm (`@atlaskit/adf-schema`), copied in
`tests/Schema/adf-schema.json`: check a node, an attribute or an allowed child against it, never from memory.

## Commands

### Run tests locally
```bash
composer test                              # all tests, no coverage
composer test:coverage                     # with Xdebug coverage
vendor/bin/phpunit --filter=LoadTest       # single test class
composer schema:update                     # copy the latest ADF schema into tests/Schema, then run the tests
```

### Code quality
```bash
composer cs-fix      # fix style (php-cs-fixer)
composer cs-check    # dry-run style check
composer phpstan     # static analysis (level max)
composer rector      # automated refactorings (rector-check: dry run)
composer qa          # rector + cs-fix + phpstan
```

### Agent commands (token-efficient, silent output)
When running as an AI agent, use these variants instead: they suppress progress bars and verbose output while still
surfacing errors.
```bash
composer agent-cs-fix      # php-cs-fixer --quiet
composer agent-phpstan     # phpstan --no-progress
composer agent-rector      # rector --no-progress-bar
composer agent-test        # phpunit --no-progress
composer agent-qa          # agent-rector + agent-cs-fix + agent-phpstan
```

### Docker matrix (Makefile)
```bash
make tests php=8.5                 # PHPUnit in Docker (PHP 8.4, 8.5, 8.6)
make tests args='--filter=LoadTest'
make qa                            # rector + cs-fix + phpstan in Docker
make help                          # all targets and options
```

### Git worktrees (Makefile)
Parallel work happens in worktrees under `.claude/worktrees/<name>/` (git-ignored), each with its own `vendor/` and
`tools/`. The `wt-*` targets run the `composer agent-*` scripts with the host PHP; `wt=<name>` can be omitted when
`make` runs from inside the worktree.
```bash
make wt-create branch=feature/my-feature   # new branch from the freshly fetched origin/HEAD, then install
make wt-qa wt=feature-my-feature           # composer agent-qa
make wt-test wt=feature-my-feature args='--filter=LoadTest'
make wt-clean wt=feature-my-feature confirm=yes   # refused while the worktree has uncommitted changes
```

### GitHub Actions
In `.github/workflows/`, every action is pinned to a full commit SHA with its version in a comment (`@<sha> # v7.0.1`),
updated by Dependabot after a cooldown of 7 days (security fixes too: GitHub raises no alert for a SHA, update the pin by
hand when one is announced): never a tag nor a branch. The job "Build & Tests" is the check required by the protection
of `main`: keep its name.

## Architecture

- `Node\Element` (type, attributes, JSON) is the base of `Node\Node` (parent, marks, local ID) and `Node\MarkNode`.
  `Node\BlockNode` has a content, `Node\InlineNode` lives in a text. Final classes in `Node\Block`, `Node\Child` (only in a
  given parent), `Node\Inline` and `Node\Mark`.
- A node declares `TYPE`, `ALLOWED_CONTENT`, `ALLOWED_MARKS`, `attributes()` (every attribute of the schema, null when missing)
  and `create()` (from typed `Attributes`). `Node\Schema` maps the types to the classes. `tests/Schema/SchemaTest` compares
  all of it with the ADF schema: a new node or attribute of the schema makes it fail, and says what to add.
- **Loading** (`Document::load()`, `Document::fromJson()`) is lenient: what this library does not know, or finds invalid, is
  kept as `UnknownNode`, `UnknownMark` or extra attributes, and serialized as it was. `strict: true` throws instead.
  **Building** (`append()`, `mark()`, constructors) always checks.
- **Searching and transforming** (`find()`, `transform()`, `replace()` on `BlockNode`) change the tree in place and check
  the schema for what they add only: a loaded node stays where it was. An `UnknownNode` goes anywhere. `clone` is deep;
  the marks, which never change, are shared.
- `Template\Template` replaces the `{{ name }}` of a document in a single `transform()`, so that a value is never read as a
  template.
- `Diff\Differ` compares two documents: `Sequence` matches the blocks which are the same, a similarity of their words pairs
  the others, then `Sequence` matches the words. Its result has `ChangeMark`s, which are not in the ADF schema: the exporters
  know them.
- `Splitter\SectionSplitter` cuts a document at its headings, then the long sections between their blocks, items or rows.
- `Importer\HtmlReader` turns the elements of an HTML page into nodes; `MarkdownImporter` converts to HTML with
  `league/commonmark` (suggested, not required) and uses it too. `Flow` collects the texts in paragraphs, `Fitter` adapts
  the blocks the schema does not allow somewhere. An imported document is always valid, and what the exporters write is read
  back: `tests/Importer/ImporterFuzzTest.php` checks both on random contents (`ADF_FUZZ=500`, `ADF_FUZZ_SEED`), run it after
  any change there.
- `Enum\` holds the closed lists of values; arguments accept the enum or its value, getters return the enum.
- `Builder\` holds one trait per node, used by the nodes it is allowed in. They return the child (`Paragraph<static>`), and
  `end()` its parent: the generics keep the type of the parents, checked by PHPStan in `tests/Types/`.
- `Exporter\AbstractExporter` walks through a document, applies the custom renderers and the marks; an exporter implements
  `renderNode()` and `renderMark()`. `AbstractTextExporter` adds the layout in lines (blocks, lists, tables) shared by
  `MarkdownExporter` and `PlainTextExporter`.
- `MarkdownExporter` picks the syntax of a mark from the characters around it (`canDelimit()`), and falls back to HTML
  tags. `tests/Exporter/MarkdownFuzzTest.php` reads random documents back with `league/commonmark` and compares them with
  the HTML export: run it with `ADF_FUZZ=5000 vendor/bin/phpunit --filter=MarkdownFuzz` after changing the escaping
  (`ADF_FUZZ_SEED` replays one).

## Documentation

- `docs/` is written by hand, except the blocks of `docs/reference.md` between `<!-- reference:… -->` and
  `<!-- /reference -->`: run `composer docs:reference` after changing a node, a mark, an enum or their descriptions.
- `tests/Docs/DocsExamplesTest.php` runs every PHP example of `README.md`, `docs/` and `skills/`; the examples of a page
  share their variables and their imports, and an example with `echo` is compared with the code block after it. Start an
  example of 1.x with `// 1.x`. A new page has to be added to the lists of `tests/Docs/`.
- `skills/adf-tools/SKILL.md` is for the coding agents of the applications: keep it in step with the docs.

## Online demo (`demo/`)

https://damienharper.github.io/adf-tools/ runs `src/` in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) (PHP 8.4,
32-bit integers), without server nor npm. It is not part of the package.
```bash
composer demo:build                        # demo/dist: downloads php-wasm, checked against its hash
composer demo:serve                        # http://localhost:8000
node demo/check.mjs [path of Chrome]       # compares the results in the browser with the ones of the PHP that built the demo
```
- `demo/src/Converter.php` gives the page all it shows; `CodeGenerator` writes the PHP code of a document from the signatures
  of the builders. `tests/Demo/CodeGeneratorTest.php` runs this code for every node and mark of the schema.
- `HtmlFormatter` indents the HTML the page shows; `HtmlExporter` writes it on one line.
- `demo/public/` is the page: no framework, no build, a strict `Content-Security-Policy`. The HTML of a document only goes in
  the sandboxed frame.
- `.github/workflows/demo.yml` builds and checks it on pull requests, and publishes it on GitHub Pages from `main`.
- To update php-wasm, change the URLs and the hashes in `demo/build.php`; the name of its `.wasm` file changes too.

## Security

A document comes from the users of Jira or Confluence: its values are untrusted. An exporter escapes every value it
writes and checks URLs and colors against an allowlist (`tests/Exporter/HtmlSafetyTest.php`).

## Testing conventions

- Tests mirror `src/` under `tests/`.
- Every test class: `/** @internal */`, `#[Small]`, `final class …Test extends TestCase`, assertions through
  `$this->assert…()`.

## Tooling details

- **php-cs-fixer**, **phpstan**, and **rector** each have their own isolated Composer project under `tools/`. Never run
  them directly via `vendor/bin/`: use the `composer` scripts or the `tools/` paths.
- PHPStan runs at level max on `src/` and `tests/Types/` with 100% type coverage.
- `composer.lock` is git-ignored; the Docker targets delete it before installing.
