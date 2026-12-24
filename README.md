# Rapidez Statamic Semantic Search

Manage the settings of [rapidez/semantic-search](https://github.com/rapidez/semantic-search) in Statamic with a "Semantic search" global set.

## Requirements

- [rapidez/semantic-search](https://github.com/rapidez/semantic-search)
- [rapidez/statamic](https://github.com/rapidez/statamic)

## Installation

```bash
composer require rapidez/statamic-semantic-search
php artisan rapidez:statamic-semantic-search:install
```

The install command creates the `semantic_search` global set for all sites.

## Configuration

The fields have the same names as the keys in `config/rapidez/semantic-search.php`. An empty field uses the value of the origin site, then the value of the config file.

- **Search** tab: changes apply immediately.
- **Index** tab: changes apply after a full reindex.

After you change `decompound_source_attributes`, generate the word list again:

```bash
php artisan rapidez:semantic-search:decompound-words
php artisan rapidez:index --types=products
```

The site is matched to the Magento store with the `magento_store_id` site attribute, or with the store code as site handle.

### Blueprint

To change the fields or translate the labels, publish the blueprint:

```bash
php artisan vendor:publish --tag=rapidez-statamic-semantic-search-blueprint
```

## License

GNU General Public License v3. Please see [License File](LICENSE) for more information.
