<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/ArticleC.php';

$ctrl = new ArticleC();

$cat  = (int) ($_GET['cat'] ?? 0) ?: null;
$q    = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$tri  = ($_GET['tri'] ?? '') === 'commentes' ? 'commentes' : 'recents';
$page = max(1, (int) ($_GET['page'] ?? 1));

$total    = $ctrl->compterArticles($cat, $q);
$nbPages  = max(1, (int) ceil($total / ArticleC::PAR_PAGE));
$page     = min($page, $nbPages);
$articles = $ctrl->articlesPublics($cat, $q, $tri, $page, ArticleC::PAR_PAGE);
$categories = $ctrl->optionsCategories();

// Paramètres conservés dans les liens de pagination (valeurs vides ignorées).
$filtres = array_filter(['cat' => $cat, 'q' => $q, 'tri' => $tri === 'commentes' ? $tri : null], function ($v) {
    return $v !== null && $v !== '';
});

$titre = 'Actualités | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <h1>Actualités</h1>
        <form class="filters" method="GET" action="actualites.php">
            <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Rechercher un article…" aria-label="Rechercher">
            <select name="cat" aria-label="Catégorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tri" aria-label="Tri">
                <option value="recents" <?= $tri === 'recents' ? 'selected' : '' ?>>Les plus récents</option>
                <option value="commentes" <?= $tri === 'commentes' ? 'selected' : '' ?>>Les plus commentés</option>
            </select>
            <button class="btn btn-secondary" type="submit">Filtrer</button>
        </form>

        <p class="muted"><?= (int) $total ?> article<?= $total > 1 ? 's' : '' ?></p>
        <div class="grid">
            <?php foreach ($articles as $a) { require __DIR__ . '/partials/carte_article.php'; } ?>
        </div>
        <?php if (!$articles): ?><p>Aucun article ne correspond à votre recherche.</p><?php endif; ?>

        <?php if ($nbPages > 1): ?>
        <nav class="filters" aria-label="Pagination">
            <?php for ($i = 1; $i <= $nbPages; $i++): ?>
                <a class="btn <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>"
                   href="actualites.php?<?= e(http_build_query($filtres + ['page' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
