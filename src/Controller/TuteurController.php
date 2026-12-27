<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider, Request $request): Response
    {
        $sort = $request->query->get('sort', 'nom'); 
        $dir = $request->query->get('dir', 'asc');
        $tuteurs = $provider->findAll() ;
        if($dir === 'desc') {
            
            usort($tuteurs, function ($a, $b) use ($sort) {
                return strcmp($b[$sort], $a[$sort]);
            });
        } else {
            usort($tuteurs, function ($a, $b) use ($sort) {
                return strcmp($a[$sort], $b[$sort]);
            });
        }
        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $tuteurs,
        ]);
    }
}
