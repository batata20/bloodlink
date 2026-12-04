<?php

/**
 * Contrôleur de base (atelier « Intégration Template », partie 2, étape 8).
 *
 * render() capture le HTML propre à une page dans $content, puis inclut
 * Views/back/layout.php, seul fichier qui décide de l'ordre d'assemblage
 * (head, sidebar, header, contenu, footer, scripts).
 */
abstract class Controller
{
    /** Exécute une vue et renvoie son HTML sans l'afficher. */
    protected function capture(string $fichier, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $fichier;
        return (string) ob_get_clean();
    }

    /**
     * Affiche une vue du Back Office dans le layout commun.
     *
     * @param string $vue   chemin sans .php depuis Views/back/ (ex. 'utilisateurs/_form_utilisateur')
     * @param array  $data  variables mises à disposition de la vue
     * @param string $titre titre de l'onglet et de la barre du haut
     */
    public function renderBack(string $vue, array $data = [], string $titre = 'BloodLink Admin'): void
    {
        $content = $this->capture(__DIR__ . '/../Views/back/' . $vue . '.php', $data);
        require __DIR__ . '/../Views/back/layout.php';
    }
}
