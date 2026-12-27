<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MainController extends AbstractController
{
    #[Route('/index')]
    public function index(): Response
    {
        return new Response(
            '<html><body>Votre première page</body></html>'
        );
    }
    // #[Route('/bonjour/{nom}',  defaults: ['nom' =>
    // 'Inconnu'], requirements: ['nom' => '[A-Za-z]+'], methods: ['GET'])]
    #[Route('/bonjour/{nom}', name: 'bonjour',  defaults: ['nom' =>
    'Inconnu'],)]
    public function indexbis(String $nom): Response
    {
        $request = Request::createFromGlobals();
        $nom = $request->query->get('nom', $nom);
        // return new Response(
        //     '<html><body>Bonjour ' . $nom . '</body></html>'
        // );
        return $this->render('main/bonjour.html.twig', [
            'nom' => $nom,
        ]);
    }
    public function indexter(int $nombre): Response
    {
        $request = Request::createFromGlobals();
        $nombre = $request->query->get('nombre', $nombre);
        return new Response(
            '<html><body>Bonjour ' . $nombre . '</body></html>'
        );
    }
}
