<?php /** Bouton Bannir / Débannir d'une ligne de la liste (variables : $ligne, $actif). Tâche : ban user. */ ?>
                        <form class="inline-form" method="POST" action="statut_utilisateur.php"
                              <?= $actif ? 'data-confirm="Bannir ce compte ? Son titulaire ne pourra plus se connecter."' : '' ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                            <input type="hidden" name="actif" value="<?= $actif ? '0' : '1' ?>">
                            <button class="btn btn-sm" type="submit"><?= $actif ? 'Bannir' : 'Débannir' ?></button>
                        </form>
