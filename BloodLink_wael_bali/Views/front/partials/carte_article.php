<?php /** Carte d'un article (variable : $a, ligne fournie par ArticleC::articlesPublics / derniersArticles). */ ?>
<?php $nbCom = (int) ($a['nb_commentaires'] ?? 0); ?>
                <article class="card need-card">
                    <span class="badge badge-user"><?= e($a['category']) ?></span>
                    <h3><a href="<?= e(front('article.php?id=' . (int) $a['id'])) ?>"><?= e($a['title']) ?></a></h3>
                    <p class="muted"><?= e($a['excerpt']) ?>…</p>
                    <p class="muted">
                        <?= e(dateFr($a['created_at'] ?? null)) ?>
                        · <?= (int) $a['lecture'] ?> min de lecture
                        · <?= $nbCom ?> commentaire<?= $nbCom > 1 ? 's' : '' ?>
                    </p>
                    <a class="btn btn-secondary" href="<?= e(front('article.php?id=' . (int) $a['id'])) ?>">Lire la suite</a>
                </article>
