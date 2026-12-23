<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController
{
    private const CIVILITES = ['M' => 'M.', 'Mme' => 'Mme'];
    private const SECTEURS = ['banque' => 'Banque / Assurance', 'industrie' => 'Industrie', 'sante' => 'Santé', 'numerique' => 'Services numériques', 'administration' => 'Administration'];
    private const COMPETENCES = [
        'web' => 'Développement web',
        'java' => 'Java',
        'devops' => 'DevOps',
        'cyber' => 'Cybersécurité',
        'data' => 'Data / IA',
    ];
    private const LANGUES = ['fr' => 'Français', 'en' => 'Anglais', 'es' => 'Espagnol', 'de' => 'Allemand', 'br' => 'Breton'];
    private function formulaire(array $valeurs = [], array $erreurs = []): string
    {
        $max = htmlspecialchars($valeurs['max_stagiaires'] ?? '');
        $dispo = htmlspecialchars($valeurs['disponibilite'] ?? '');
        $commentaire = htmlspecialchars($valeurs['commentaire'] ?? '');
        $nom = htmlspecialchars($valeurs['nom'] ?? '');
        $prenom = htmlspecialchars($valeurs['prenom'] ?? '');
        $email = htmlspecialchars($valeurs['email'] ?? '');
        $radios = '';
        $langues = '';
        foreach (self::LANGUES as $code => $libelle) {
            $choisi = in_array($code, $valeurs['langues'] ?? [], true) ? 'selected' : '';
            $langues .= '<option value="' . $code . '" ' . $choisi . '>' . $libelle . '</option>';
        }
        foreach (self::CIVILITES as $code => $libelle) {
            $coche = ($valeurs['civilite'] ?? '') === $code ? 'checked' : '';
            $radios .= '<label><input type="radio" name="civilite" value="' . $code . '" ' . $coche . '> ' . $libelle . '</label> ';
        }
        $options = '';
        foreach (self::SECTEURS as $code => $libelle) {
            $choisi = ($valeurs['secteur'] ?? '') === $code ? 'selected' : '';
            $options .= '<option value="' . $code . '" ' . $choisi . '>' . $libelle . '</option>';
        }
        $cases = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $coche = in_array($code, $valeurs['competences'] ?? [], true) ? 'checked' : '';
            $cases .= '<label><input type="checkbox" name="competences[]" value="' . $code . '" ' . $coche . '> ' . $libelle . '</label><br>';
        }
        $messages = '';
        if (count($erreurs) > 0) {
            $messages = '<ul style="color:red">';
            foreach ($erreurs as $erreur) {
                $messages .= '<li>' . $erreur . '</li>';
            }
            $messages .= '</ul>';
        }
        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head><meta charset="UTF-8"><title>Nouveau tuteur</title></head>
        <body>
        <h1>Inscription d'un tuteur</h1>
        $messages
        <form action="/tuteur/enregistrer" method="post">
        <label>Nom : <input type="text" name="nom" value="$nom" required></label><br>
        <label>Prénom : <input type="text" name="prenom" value="$prenom" required></label><br>
        <label>Email : <input type="email" name="email" value="$email" required></label><br>
        <p>Civilité : $radios</p>
        <label>Secteur : <select name="secteur">$options</select></label><br>
        <p>Domaines de compétence :</p>
        $cases
        <label>Langues parlées :<br><select name="langues[]" multiple size="5">$langues</select></label><br>
        <label>Nombre maximum de stagiaires : <input type="number" name="max_stagiaires" min="1" max="5" value="$max"></label><br>
        <label>Disponible à partir du : <input type="date" name="disponibilite" value="$dispo"></label><br>
        <label>Commentaire :<br><textarea name="commentaire" rows="4" cols="40">$commentaire</textarea></label><br>
        <button type="submit">Enregistrer</button>
        </form>
        </body>
        </html>
        HTML;
        return new Response($html);
    }

    #[Route('/tuteur/nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return new Response($this->formulaire());
    }
    #[Route('/tuteur/enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request)
    {
        $nom = trim($request->request->get('nom', ''));
        $prenom = trim($request->request->get('prenom', ''));
        $email = trim($request->request->get('email', ''));
        $civilite = $request->request->get('civilite', '');
        $secteur = $request->request->get('secteur', '');
        $competences = $request->request->all('competences');
        $max = (int) $request->request->get('max_stagiaires');
        $dispo = $request->request->get('disponibilite', '');
        $commentaire = $request->request->get('commentaire', '');
        $langues = $request->request->all('langues');
        var_dump($max);
        $erreurs = [];
        if ($nom === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if ($prenom === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L\'email n\'est pas valide.';
        }
        if ($civilite !== 'M' && $civilite !== 'Mme') {
            $erreurs[] = 'La civilité est invalide.';
        }
        if ($secteur !== 'banque' && $secteur !== 'industrie' && $secteur !== 'sante' && $secteur !== 'numerique' && $secteur !== 'administration') {
            $erreurs[] = 'Le secteur est invalide.';
        }
        $autorisees = ['web', 'java', 'devops', 'cyber', 'data'];
        if (count($competences) === 0) {
            $erreurs[] = 'Cochez au moins une compétence.';
        }
        if (count($erreurs) > 0) {
            $valeurs = ['nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'civilite' => $civilite, 'secteur' => $secteur, 'competences' => $competences];
            return new Response($this->formulaire($valeurs, $erreurs));
        }
        foreach ($competences as $competence) {
            if (!in_array($competence, $autorisees, true)) {
                $erreurs[] = 'Compétence invalide : ' . htmlspecialchars($competence);
            }
        }
        $nombre = (int) $max;
        if ($nombre < 1 || $nombre > 5) {
            $erreurs[] = 'Le nombre de stagiaires doit être un entier entre 1 et 5.';
        }
        // foreach ($competences as $competence) {
        //     $liste .= '<li>' . htmlspecialchars($competence) . '</li>';
        // }
        $civiliteLibelle = self::CIVILITES[$civilite];
        $secteurLibelle = self::SECTEURS[$secteur];
        $competencesLibelles = [];
        foreach ($competences as $code) {
        $competencesLibelles[] = self::COMPETENCES[$code];
        }
        $languesLibelles = [];
        foreach ($langues as $code) {
        $languesLibelles[] = self::LANGUES[$code] ?? $code;
        }
        $competencesTexte = implode(', ', $competencesLibelles);
        $languesTexte = implode(', ', $languesLibelles);
        // return new Response(
        //     '<html><body>'
        //         . 'Le tuteur ' . htmlspecialchars($prenom) . ' ' . htmlspecialchars($nom)
        //         . ' ' . htmlspecialchars($civilite) . ' ' . htmlspecialchars($secteur)
        //         . ' (' . htmlspecialchars($email) . ') a bien été enregistré'
        //         . '<ul>' . $liste . '</ul>'
        //         . '</body></html>'
        // );
        $html = '<html><body><h1>Récapitulatif</h1><table border="1" cellpadding="6">';
        $html .= '<tr><th>Nom</th><td>' . htmlspecialchars($nom) . '</td></tr>';
        $html .= '<tr><th>Prénom</th><td>' . htmlspecialchars($prenom) . '</td></tr>';
        $html .= '<tr><th>Email</th><td>' . htmlspecialchars($email) . '</td></tr>';
        $html .= '<tr><th>Secteur</th><td>' . htmlspecialchars($secteurLibelle) . '</td></tr>';
        $html .= '<tr><th>Compétences</th><td>' . htmlspecialchars($competencesTexte) . '</td></tr>';
        $html .= '<tr><th>Langues</th><td>' . htmlspecialchars($languesTexte) . '</td></tr>';
        $html .= '<tr><th>Stagiaires max</th><td>' . $nombre . '</td></tr>';
        $html .= '<tr><th>Disponible dès le</th><td>' . htmlspecialchars($dispo) . '</td></tr>';
        $html .= '<tr><th>Commentaire</th><td>' . htmlspecialchars($commentaire) . '</td></tr>';
        $html .= '<tr><th>Civilité</th><td>' . htmlspecialchars($civiliteLibelle) . '</td></tr>';
        $html .= '</table></body></html>';
        return new Response($html);

    }
    // `$request->request` contient les paramètres de l'URL (après le `?`) et correspond à `$_GET`, alors que `$request->request` contient les données du corps d'une requête POST (comme un formulaire) et correspond à `$_POST`.

    #[Route('/search_tuteur', methods: ['GET'])]
    public function rechercher(): Response
    {
        $cases = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $cases .= '<label><input type="checkbox" name="competences[]" value="' . $code . '"> ' . $libelle . '</label><br>';
        }
        $langues = '';
        foreach (self::LANGUES as $code => $libelle) {
            $langues .= '<option value="' . $code . '">' . $libelle . '</option>';
        }
        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head><meta charset="UTF-8"><title>Recherche de tuteurs</title></head>
        <body>
        <h1>Rechercher un tuteur</h1>
        <form action="/verify_tuteur" method="GET">
        <label>Nom : <input type="text" name="nom"></label><br>
        <p>Compétences :</p>
        $cases
        <label>Langues :<br><select name="langues[]" multiple size="5">$langues</select></label><br>
        <button type="submit">Rechercher</button>
        </form>
        </body>
        </html>
        HTML;
        return new Response($html);
    }
    #[Route('/verify_tuteur', methods: ['GET'])]
    public function verify(Request $request): Response
    {
        $nom = trim($request->request->get('nom', ''));
        $competences = $request->request->all('competences');
        $langues = $request->request->all('langues');
        $tuteurs = [
        ['nom' => 'Johnson', 'prenom' => 'Paul', 'competences' => ['java', 'devops'], 'langues' => ['fr', 'en']],
        ['nom' => 'Walberg', 'prenom' => 'Mark', 'competences' => ['web', 'cyber'], 'langues' => ['en']],
        ['nom' => 'Le Gall', 'prenom' => 'Maëlle', 'competences' => ['data', 'java', 'cyber'], 'langues' => ['fr', 'br', 'en']],
        ];
        $resultats = [];
        foreach ($tuteurs as $tuteur) {
        if ($nom !== '' && stripos($tuteur['nom'], $nom) === false) {
        continue;
        }
        if (count($competences) > 0 && count(array_diff($competences, $tuteur['competences'])) > 0) {
        continue;
        }
        if (count($langues) > 0 && count(array_intersect($langues, $tuteur['langues'])) === 0) {
        continue;
        }
        $resultats[] = $tuteur;
        }
        $html = '<html><body><h1>Résultats de la recherche</h1>';
        if (count($resultats) === 0) {
        $html .= '<p>Aucun tuteur ne correspond à votre recherche.</p>';
        } else {
        $html .= '<ul>';
        foreach ($resultats as $tuteur) {
        $html .= '<li>' . htmlspecialchars($tuteur['prenom']) . ' ' . htmlspecialchars($tuteur['nom']) . '</li>';
        }
        $html .= '</ul>';
        }
        $html .= '<p><a href="/search_tuteur">Nouvelle recherche</a></p></body></html>';
        return new Response($html);
    }
    }
