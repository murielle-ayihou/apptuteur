<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoeurController extends AbstractController
{
    // #[Route('/coeur', name: 'app_coeur')]
    // public function index(): Response
    // {
    //     return $this->render('coeur/index.html.twig', [
    //         'controller_name' => 'CoeurController',
    //     ]);
    // }
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em
    ): Response {
        // a) vérifier le jeton CSRF
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        // b) il faut un profil courant
        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            $this->addFlash('error', "Choisissez d'abord un profil");
            return $this->redirectToRoute('demo_connexion');
        }

        // c) charger le destinataire : absent ou inactif => 404
        $cible = $profilRepo->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        // d) pas de cœur à soi-même
        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas vous envoyer un cœur.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        // e) pas de doublon
        if ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('error', 'Vous avez déjà envoyé un cœur à ce profil.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        // f) créer et enregistrer le cœur
        $coeur = new Coeur();
        $coeur->setEmetteur($moi);
        $coeur->setDestinataire($cible);
        $em->persist($coeur);
        $em->flush();

        // g) match ou simple cœur ?
        if ($coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi])) {
            $this->addFlash('success', "C'est un match avec " . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé');
        }

        // h) retour à la fiche
        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

    //3.1.1: page mes coeurs
    #[Route('/mes-coeurs', name :'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $moi = $this->profilCourant($request, $profilRepo);
        if(!$moi){
            $this->addFlash('error', "Choississez d'abord un profil");
            return $this->redirectToRoute('demo_connexion');
        }
        $envoyes = $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']);
        $recus = $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']);
        $matchs = $coeurRepo->findMatchs($moi);
        return $this->render('coeur/mes_coeurs.html.twig', [
            'envoyes' => $envoyes,
            'recus' => $recus,
            'matchs' => $matchs,
        ]);

    }

    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em
    ): Response {
        // vérifier le jeton CSRF
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        // il faut un profil courant
        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            $this->addFlash('error', "Choisissez d'abord un profil");
            return $this->redirectToRoute('demo_connexion');
        }

        // charger le cœur : absent => 404
        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('Cœur introuvable');
        }

        // ce cœur doit avoir été envoyé par moi : sinon 403
        if ($coeur->getEmetteur()->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Ce cœur ne vous appartient pas');
        }

        // supprimer
        $em->remove($coeur);
        $em->flush();

        $this->addFlash('success', 'Cœur retiré.');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }

}
