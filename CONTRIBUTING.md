Contributing
============

`adf-tools` is an open source project. Contributions made by the community are welcome. Send us your ideas, code reviews, pull requests and feature requests to help us improve this project.

## Running Tests

Do not forget to provide unit tests when contributing to this project.
Run them with `composer test`.

The tests also run the examples of the documentation (`README.md`, `docs/`, `skills/`), and compare what they write with
the code block after them. [docs/reference.md](docs/reference.md) is generated: run `composer docs:reference` after
changing a node, a mark or an enum.

## Online Demo

The [demo](https://damienharper.github.io/adf-tools/) is in `demo/`: build it with `composer demo:build`, and open it with
`composer demo:serve`.

## Code Quality

Before submitting a pull request, please run the following checks locally:

```bash
composer cs-fix      # fix code style (PHP CS Fixer)
composer phpstan     # static analysis
# or run everything at once:
composer qa
```
