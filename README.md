# Action Covid Long – Les Oubliés du Covid

Site associatif de l'association ACL : Laravel 13 + Statamic 6 Solo (flat-file, sans base de données), Blade, Tailwind CSS 4, Alpine.js.

- Cahier des charges : [`SPEC.md`](SPEC.md)
- Documentation technique (installation, déploiement, sauvegardes, restauration) : [`docs/technique.md`](docs/technique.md)
- Guide pour l'administratrice : [`docs/guide-administration.md`](docs/guide-administration.md)
- Consignes de développement et avancement : [`CLAUDE.md`](CLAUDE.md)

```bash
dphp composer install && npm ci && npm run build
dphp php artisan test
./scripts/smoke-test-deploy.sh   # avant toute mise en production
```
