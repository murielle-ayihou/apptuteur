<?php

namespace App\Controller;
use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CoeurRepository;

final class ProfilController extends AbstractController
{
    // #[Route('/profils', name: 'profil_index',  methods: ['GET'])]
    // public function index(ProfilRepository $repo): Response
    // {
    //     return $this->render('profil/index.html.twig', [
    //         'profils' => $repo->findBy(['actif' => true], ['pseudo' => 'ASC']),
    //     ]);
    // }
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = trim($request->query->get('ville', ''));
        $pseudo = trim($request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }

    #[Route('/profils/{id<\d+>}', name:'profil_show',  methods: ['GET'])]
    public function show(int $id,Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo) : Response
    {
        $profil = $repo->find($id);
        if(!$profil){
            throw $this->createNotFoundException('Profil non trouvé');
        }
        $moi = $this->profilCourant($request, $repo);
         $envoye = false;
        $recu = false;
        if ($moi) {
            $envoye = $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]) !== null;
            $recu = $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]) !== null;
        }
        $match = $envoye && $recu;
        return $this->render('profil/show.html.twig', ['profil' => $profil, 'moi' => $moi, 'envoye' => $envoye, 'recu' => $recu, 'match' => $match,]);
    }
    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_nouveau', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs = [
                'pseudo' => trim((string) $request->request->get('pseudo')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance')),
                'ville' => trim((string) $request->request->get('ville')),
                'description' => trim((string) $request->request->get('description')),
            ];

            // vérifier côté serveur
            if ($valeurs['pseudo'] === '' || strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Le pseudo est obligatoire (50 caractères maximum).';
            } elseif ($repo->findOneBy(['pseudo' => $valeurs['pseudo']])) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }

            if ($valeurs['ville'] === '' || strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville est obligatoire (100 caractères maximum).';
            }

            if ($valeurs['description'] === '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
            if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } elseif ($date > new \DateTimeImmutable('-18 years')) {
                $erreurs[] = 'Il faut avoir au moins 18 ans.';
            }

            // 4. En cas d'erreur : on réaffiche le formulaire rempli
            if ($erreurs === []) {
                $profil = new Profil();
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($date);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->persist($profil);
                $em->flush();

                $this->addFlash('success', 'Profil créé.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
        ]);
    }

    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        // Étape 1 : charger le profil
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        // Étape 2 : valeurs actuelles du profil (pour préremplir en GET)
        $valeurs = [
            'pseudo' => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville' => $profil->getVille(),
            'description' => $profil->getDescription(),
        ];
        $erreurs = [];

        // Étape 3 : formulaire envoyé
        if ($request->isMethod('POST')) {

            if (!$this->isCsrfTokenValid('profil_modifier_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $pseudo = trim($request->request->get('pseudo', ''));
            $dateNaissance = trim($request->request->get('dateNaissance', ''));
            $ville = trim($request->request->get('ville', ''));
            $description = trim($request->request->get('description', ''));

            $valeurs = [
                'pseudo' => $pseudo,
                'dateNaissance' => $dateNaissance,
                'ville' => $ville,
                'description' => $description,
            ];

            if ($pseudo === '' || strlen($pseudo) > 50) {
                $erreurs[] = 'Pseudo obligatoire, 50 caractères maximum.';
            }

            $autre = $repo->findOneBy(['pseudo' => $pseudo]);
            if ($autre && $autre->getId() !== $profil->getId()) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }

            if ($ville === '' || strlen($ville) > 100) {
                $erreurs[] = 'Ville obligatoire, 100 caractères maximum.';
            }
            if ($description === '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateNaissance);
            if ($date === false || $date->format('Y-m-d') !== $dateNaissance) {
                $erreurs[] = 'Date de naissance invalide.';
            } elseif ($date > new \DateTimeImmutable('-18 years')) {
                $erreurs[] = 'Il faut avoir au moins 18 ans.';
            }

            // Étape 4 : pas d'erreur, on modifie l'objet chargé
            if (count($erreurs) === 0) {
                $profil->setPseudo($pseudo);
                $profil->setDateNaissance($date);
                $profil->setVille($ville);
                $profil->setDescription($description);

                $em->flush();

                $this->addFlash('success', 'Profil modifié.');
                return $this->redirectToRoute('profil_show', ['id' => $id]);
            }
        }

        // Afficher le formulaire (en GET, ou s'il y a des erreurs)
        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier le profil',
                'valeurs' => $valeurs,
                'erreurs' => $erreurs,
                'action' => 'profil_modifier',
                'parametres' => ['id' => $id],
                'token_id' => 'profil_modifier_' . $id,
            ]);
    }
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
{
    $moi = $this->profilCourant($request, $repo);
    if (!$moi) {
        $this->addFlash('error', "Choisissez d'abord un profil");
        return $this->redirectToRoute('demo_connexion');
    }

    // les critères du formulaire
    $ville = trim($request->query->get('ville', ''));
    $ageMinTexte = trim($request->query->get('ageMin', ''));
    $ageMaxTexte = trim($request->query->get('ageMax', ''));

    // un âge devient un entier seulement s'il est fait de chiffres
    $ageMin = ctype_digit($ageMinTexte) ? (int) $ageMinTexte : null;
    $ageMax = ctype_digit($ageMaxTexte) ? (int) $ageMaxTexte : null;

    $profils = [];
    $erreur = null;

    if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
        $erreur = "L'âge minimum ne peut pas dépasser l'âge maximum.";
    } else {
        // les identifiants à exclure : moi + ceux à qui j'ai déjà envoyé un cœur
        $exclus = [$moi->getId()];
        foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
            $exclus[] = $coeur->getDestinataire()->getId();
        }

        $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
    }

    return $this->render('profil/decouvrir.html.twig', [
        'profils' => $profils,
        'ville' => $ville,
        'ageMin' => $ageMinTexte,
        'ageMax' => $ageMaxTexte,
        'erreur' => $erreur,
    ]);
}
}
