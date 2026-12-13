<?php

namespace App\Controller;

use App\Entity\Service;
use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/services')]
final class ServiceCatalogueController extends AbstractController
{
    private const CATEGORIES = [
        'cartes' => 'Cartes bancaires',
        'chequiers' => 'Chéquiers',
        'credits' => 'Crédits',
        'epargne' => 'Épargne',
        'autres' => 'Autres',
    ];

    private const TRIS = ['nom', 'frais_asc', 'frais_desc'];

    #[Route('', name: 'app_service_index', methods: ['GET'])]
    public function index(Request $request, ServiceRepository $repository): Response
    {
        $q = trim($request->query->getString('q'));

        // Les filtres sont validés : toute valeur hors des listes autorisées est ignorée
        $categorie = $request->query->getString('categorie');
        $categorie = array_key_exists($categorie, self::CATEGORIES) ? $categorie : null;

        $tri = $request->query->getString('tri');
        $tri = in_array($tri, self::TRIS, true) ? $tri : 'nom';

        return $this->render('service_catalogue/index.html.twig', [
            'services' => $repository->findCatalogue($q ?: null, $categorie, $tri),
            'categories' => self::CATEGORIES,
            'q' => $q,
            'categorie' => $categorie,
            'tri' => $tri,
        ]);
    }

    #[Route('/{id}', name: 'app_service_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Service $service): Response
    {
        // Un service désactivé n'existe pas pour le public, même en tapant son adresse
        if (!$service->isDisponible()) {
            throw $this->createNotFoundException();
        }

        return $this->render('service_catalogue/show.html.twig', [
            'service' => $service,
            'categories' => self::CATEGORIES,
        ]);
    }
}
