# Image Plugin Tests

Run from the project root:

```bash
php vendor/bin/pest plugins/renatio/image/tests -c plugins/renatio/image/phpunit.xml
```

- **ImageManipulationTest** - filters run on real images, sources (paths, URLs, attachments), watermark, optimization
- **ImageCacheTest** - cached file names, saving and clearing
- **ImageOptimizerTest** - optimizer chain built from the settings
- **PluginRegistrationTest** - filters work in a Twig template
