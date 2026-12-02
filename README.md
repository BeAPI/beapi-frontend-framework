# Be API FrontEnd Framework

[![Be API Github Banner](.github/banner-github.png)](https://beapi.fr)

[![Maintenance](https://img.shields.io/badge/Maintained%3F-yes-green.svg)](https://GitHub.com/Naereen/StrapDown.js/graphs/commit-activity)

## Qu’est-ce que BFF ?

**Be API Frontend Framework** *(ou BFF)* est un boilerplate de thème WordPress conçu pour vous aider à lancer votre propre thème WordPress avec des outils modernes.

## Prérequis

### PHP et WordPress

- PHP **8.4** ou supérieur
- WordPress **6.3** ou supérieur

### Composer

Composer est nécessaire pour autoloader toutes vos classes depuis le dossier `inc`.

Utilisez le package `beapi/composer-scaffold-theme`, qui l’ajoute automatiquement au fichier `composer.json`.
Vous pouvez aussi l’ajouter vous-même ainsi :

```composer.json
    "autoload": {
        "psr-4": {
            "BEA\\Theme\\Framework\\": "content/themes/framework/inc/"
        }
    }
```

### Autoload

L’autoload repose sur PSR-4 et est géré par Composer.

### Node.js

Vous avez besoin de [la dernière version stable de Node.js](https://nodejs.org/).

## Installation

Téléchargez la dernière release de BFF [ici](https://github.com/BeAPI/beapi-frontend-framework/releases) et extrayez l’archive zip dans le dossier `themes` de WordPress.

```bash
|____wp-admin
|____wp-content
| |____plugins
| |____themes
| | |____beapi-frontend-framework
| |____uploads
|____wp-includes
```

Vous pouvez bien sûr renommer `beapi-frontend-framework` pour définir le nom de votre thème WordPress.

Ensuite, rendez-vous dans le dossier du thème (dans l’exemple ci-dessous, je n’ai pas renommé `beapi-frontend-framework`) avec votre terminal préféré.

```bash
cd wp-content/themes/beapi-frontend-framework
```

Puis installez les dépendances Node avec Yarn.

```bash
yarn
```

Vous pouvez aussi utiliser NPM.

```bash
npm install
```

## Développement local avec wp-env

BFF inclut une configuration [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) (`.wp-env.json`) pour exécuter une instance WordPress locale avec Docker.

### Prérequis

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (ou un runtime Docker compatible)
- Node.js (voir [Prérequis](#nodejs))

### Installation de wp-env

Vous pouvez lancer wp-env sans installation globale via `npx @wordpress/env`, ou installer la CLI une fois et utiliser la commande `wp-env` :

```bash
# Installation globale (npm ou yarn)
npm install -g @wordpress/env
# ou
yarn global add @wordpress/env
```

Après l’installation, remplacez `npx @wordpress/env` par `wp-env` dans les commandes ci-dessous.

### Démarrage

Depuis la racine du thème :

```bash
yarn
npx @wordpress/env start
# ou, si wp-env est installé globalement :
wp-env start
```

Au premier démarrage, wp-env va :

- Démarrer WordPress (PHP 8.4)
- Monter ce thème depuis le répertoire courant
- Installer et activer l’extension [Advanced Custom Fields](https://wordpress.org/plugins/advanced-custom-fields/)

### URLs et identifiants

| | |
|---|---|
| Site | http://localhost:8888 |
| Admin | http://localhost:8888/wp-admin |
| Identifiant | `admin` |
| Mot de passe | `password` |

### Commandes courantes

```bash
# Démarrer l’environnement
npx @wordpress/env start   # ou : wp-env start

# Arrêter les conteneurs (les données sont conservées)
npx @wordpress/env stop    # ou : wp-env stop

# Supprimer conteneurs et volumes
npx @wordpress/env destroy # ou : wp-env destroy

# Exécuter WP-CLI dans l’environnement
npx @wordpress/env run cli wp plugin list
# ou : wp-env run cli wp plugin list

# Exécuter une commande dans le dossier du thème
npx @wordpress/env run cli --env-cwd=wp-content/themes/beapi-frontend-framework composer install
# ou : wp-env run cli --env-cwd=wp-content/themes/beapi-frontend-framework composer install
```

### Workflow de développement

Avec wp-env en cours d’exécution, lancez le watcher Webpack dans un second terminal :

```bash
yarn start
```

Les changements sur les assets PHP, SCSS et JavaScript sont pris en compte après rebuild Webpack. Les modifications PHP du thème sont appliquées immédiatement grâce au volume monté.

## Tests PHP

Les tests PHPUnit (`tests/php/`) sont des tests d’intégration : ils s’exécutent dans un WordPress réel fourni par wp-env, avec le thème actif et ACF chargé (`WP_UnitTestCase`, bibliothèque de tests de WordPress).

Ils utilisent un environnement dédié (`.wp-env.test.json`, port 8889, PHP 8.4), isolé de l’environnement de développement, et leurs propres tables (`wptests_`).

```bash
composer install
npm install

# Démarrer l’environnement de test (avec Xdebug pour la couverture)
npm run env:start-tests
# ou, sans couverture : npm run env:start-ci

# Lancer les tests
npm run test:php

# Lancer un seul fichier ou un seul test
npm run test:php -- tests/php/Services/AssetsTest.php
npm run test:php -- --filter test_theme_is_active

# Générer le rapport de couverture (coverage/index.html)
npm run test:php -- --coverage-html=coverage/ --coverage-text

# Arrêter l’environnement de test
npm run env:stop-tests
```

Les tests ne dépendent pas du dossier `dist/` : les fichiers attendus sont fournis par les fixtures de `tests/assets/` via les filtres `theme_file_path` / `theme_file_uri`.

En CI, le workflow `.github/workflows/tests-php.yml` lance la suite sur la version minimale de WordPress supportée et sur la dernière version stable.

## Configuration

Les fichiers de configuration se trouvent dans le dossier `config`.

### Webpack

Vous trouverez le fichier de paramètres Webpack communs dans `webpack.common.js`. Pour le mode développement, éditez `webpack.dev.js` ; pour la production, `webpack.prod.js`.
Les loaders sont dans `loaders.js` et les plugins Webpack dans `plugins.js`.

### Typographie (`theme.json`)

À partir de **BFF 5.5.1**, l’échelle typographique du socle (tailles fluid, familles, `fontFace`, line-heights) vit dans `src/theme-json/` (notamment `typography.json`). Le build régénère `theme.json` et `src/scss/01-abstract/_theme-json.scss` ; les mixins SCSS consomment les variables `$settings-*` générées.

Ne pas éditer à la main les fichiers générés. Sur un projet issu d’un BFF antérieur à **5.5.1** qui garde encore la typo en SCSS / propriétés CSS custom, conserver ce pipeline — ne pas migrer vers les fragments typo uniquement parce que le socle upstream a changé.

## Comment utiliser BFF ?

Après l’installation des dépendances, vous pouvez exécuter les commandes décrites ci-dessous.

### Démarrer avec Browser Sync

BFF est configuré pour fonctionner avec [Lando](https://lando.dev/). Si vous avez un fichier `.lando.yml` à la racine de votre projet, indiquez le chemin vers ce fichier dans `browsersync.config.js`.

```js
let fileContents = fs.readFileSync('../../../../.lando.yml', 'utf8')
```

Puis exécutez la commande suivante depuis le thème :

```bash
yarn start
```

BrowserSync proxifiera votre serveur Lando d’après le nom défini dans votre `.lando.yml`.

### Build

```bash
yarn build
```

### Rapport de bundle

Vous pouvez générer un rapport de bundle avec la commande suivante :

```bash
yarn bundle-report
```

## Core Web Vitals

### Ce que le thème fournit

- **Image LCP** : passez `'is_lcp' => true` dans les réglages de `get_the_image()` pour l’image principale au-dessus de la ligne de flottaison (hero, couverture). Cela retire `loading="lazy"` et ajoute `fetchpriority="high"`. Définissez `decoding` dans `$attributes` uniquement si une mesure le justifie (ex. WebPageTest). Une seule image par page. Par défaut `is_lcp => false` (opt-in).

```php
the_image( $image_id, [ 'alt' => '' ], [ 'size' => 'hero', 'is_lcp' => true ] );
```

- **ARI (Auto Responsive Images)** : sur les projets avec ARI, ne pas activer `is_lcp` sur les images déjà gérées par ARI (taille / `data-location` au bon format). ARI pilote la priorité et le lazy-load ; `is_lcp` sur la même image est redondant ou incompatible. Réserver `is_lcp` aux projets sans ARI, ou valider manuellement (page hero avec ARI, sans `is_lcp`).

- **Images décoratives (`alt=""`)** — même objectif, deux helpers selon la source :
  - **Médiathèque** (`the_image` / `get_the_image`) : passez `'alt' => ''` explicitement si l’image est décorative. Sinon WordPress reprend l’alt saisi dans le BO. Omettre la clé `alt` n’est pas équivalent à `alt=""`.
  - **Fichiers buildés** dans `dist/` (`the_theme_static_image` / `get_theme_static_image_markup`) : décoratif par défaut (`alt=""` si vous ne passez pas `alt`). Indiquez un texte d’alt si l’image porte du sens (ex. logo + nom du site). Ne pas utiliser `the_image` pour ces fichiers (pas d’ID attachment).
- **Images statiques du thème** (placeholders, illustrations dans `dist/`) : le helper statique ajoute aussi `width` et `height` via `dist/assets.json` (`imageDimensions`, généré au build) pour limiter le CLS, sans lecture disque répétée lorsque le manifeste est présent. Hors manifeste : une lecture par chemin et par requête.

```php
// Média (décoratif)
the_image( $image_id, [ 'alt' => '', 'class' => 'card__thumb' ], [ 'size' => 'card' ] );

// Asset dist/ (décoratif par défaut)
the_theme_static_image( 'dist/images/placeholder.svg', [ 'class' => 'card__image', 'loading' => 'lazy' ] );

// Asset dist/ (alt porteur de sens)
the_theme_static_image( 'dist/images/logo.svg', [ 'alt' => get_bloginfo( 'name' ), 'class' => 'header__logo' ] );
```

- **Preload des polices** : opt-in, uniquement pour les polices rendues au premier affichage. Indiquez le chemin **après build** (ex. polices Fontsource ou custom copiées dans `dist/fonts/`, en `.woff2`).

```php
add_filter( 'bea_theme_framework_preload_fonts', fn() => [ 'dist/fonts/my-font-regular.woff2' ] );
```

- **JS** : `Animation` s’appuie sur `IntersectionObserver` (pas de boucle au scroll). Utilisez `deferInitialization()` depuis `src/js/utils` pour exécuter du code non critique lorsque le navigateur est inactif (INP).

### Ce que chaque projet doit encore configurer

Cela dépend de l’hébergement, des extensions et du contenu ; ce n’est donc pas inclus dans le thème :

- Cache de page et réglages WP Rocket (suppression du CSS inutilisé, différer / retarder le JS et leurs exclusions, exclusions du lazyload pour l’image LCP, preconnect limités aux tiers chargés tôt).
- `robots.txt` (endpoints techniques et AJAX) et en-têtes `Cache-Control` pour les assets statiques.
- Réglages du plugin SEO : URLs canoniques sur pagination personnalisée, doublons de données structurées.
- Polices : sous-ensemble des fichiers aux graisses et glyphes réellement utilisés, suppression des fichiers inutiles (italiques, graisses supplémentaires).
- Intégrations tierces (vidéos, formulaires, webinars) : chargement à l’interaction ou à l’entrée dans le viewport.
- Assets des extensions : retirer les scripts et styles front (dequeue) sur les pages qui ne les utilisent pas.

## Éditeur WordPress (Gutenberg)

### Personnaliser les blocs

Le filtre `bff_editor_custom_settings` permet de personnaliser les styles et variations de blocs. Par exemple :

```php
add_filter( 'bff_editor_custom_settings', 'customize_editor_settings', 10, 1 );
function customize_editor_settings( $settings ) {
	// Désactiver tous les styles du bloc Séparateur
	$settings[ 'disableAllBlocksStyles' ] = [ 'core/separator' ];

	// Désactiver le style outline du bloc Bouton
	$settings[ 'disabledBlocksStyles' ]   = [ 'core/button' => [ 'outline' ] ];

	// Autoriser uniquement la variation YouTube du bloc Intégration
	$settings[ 'allowedBlocksVariations' ] = [ 'core/embed' => [ 'youtube' ] ];

	return $settings;
}
```

### Blocs de remontée

Le service `Content_Picking` (`inc/Services/Content_Picking.php`) configure les blocs de remontée dynamique (`beapi/dynamic-block`) et manuelle (`beapi/manual-block`) quand le plugin qui les fournit est actif. Par défaut, seuls les articles sont proposés, en grille, en liste ou en mega menu, avec la card `components/loops/crd-post.php`.

Le rendu passe par `components/gutenberg/content-picking-block.php`, qui charge `components/parts/content-picking-block/{post_type}-{mode}.php`, ou `{post_type}.php` si le mode n’a pas de template dédié. Pour les articles : `post.php` (grille), `post-list.php` (liste) et `post-megamenu.php` (mega menu, sans titre ni lien de bloc).

Dans le mode mega menu, la card reçoit `is_megamenu` : son titre sort en `<p role="heading" aria-level="N">` au lieu d’un `<hN>`, pour ne pas ajouter le menu au plan HTML de la page. Les lecteurs d’écran l’annoncent quand même comme un titre.

Niveaux de titre : le titre du bloc prend le niveau choisi dans l’éditeur, et les titres des cards le niveau suivant (jusqu’à `h6`). Sans titre de bloc, les cards prennent le niveau choisi. Cela permet d’imbriquer les blocs dans le plan de la page.

Toute la configuration des blocs est dans ce service. Pour ajouter un type de contenu :

1. Ajoutez-le dans `get_post_types()`.
2. Autorisez-le dans au moins un mode d’affichage de `get_display_modes()` (clé `postTypes`).
3. Créez ses templates : `components/parts/content-picking-block/{post_type}.php` (et `{post_type}-{mode}.php` si besoin) et sa card dans `components/loops/`.
