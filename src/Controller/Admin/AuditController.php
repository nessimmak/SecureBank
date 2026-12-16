<?php

namespace App\Controller\Admin;

use App\Repository\AuditLogRepository;
use App\Service\AuditLogger;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/journal')]
final class AuditController extends AbstractController
{
    private const PAR_PAGE = 20;

    #[Route(name: 'app_admin_audit_index', methods: ['GET'])]
    public function index(Request $request, AuditLogRepository $repository): Response
    {
        // Le filtre est validé : toute valeur hors de la liste des actions connues est ignorée
        $action = $request->query->getString('action');
        $action = array_key_exists($action, AuditLogger::ACTIONS) ? $action : null;
        $page = max(1, (int) $request->query->get('page', 1));

        $logs = $repository->search($action, $page, self::PAR_PAGE);
        $total = count($logs);

        return $this->render('admin/audit/index.html.twig', [
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'nbPages' => max(1, (int) ceil($total / self::PAR_PAGE)),
            'action' => $action,
            'actions' => AuditLogger::ACTIONS,
        ]);
    }
}
