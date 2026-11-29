<?php /** Bouton Supprimer d'une ligne de la liste (variable : $ligne). Tâche : delete user. */ ?>
                        <form class="inline-form" method="POST" action="supprimer_utilisateur.php"
                              data-confirm="Attention : la suppression de ce compte est définitive. Continuer ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
                        </form>
