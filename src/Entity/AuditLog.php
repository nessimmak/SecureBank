<?php

namespace App\Entity;

use App\Repository\AuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une ligne du journal d'audit.
 * L'objet est en lecture seule : il n'a aucun setter, une entrée ne peut jamais être modifiée.
 */
#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
#[ORM\Index(name: 'idx_audit_created_at', columns: ['created_at'])]
class AuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 50)]
    private string $action;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $acteur = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ip = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $details = null;

    public function __construct(string $action, ?string $acteur, ?string $ip, ?string $details)
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->action = $action;
        $this->acteur = $acteur;
        $this->ip = $ip;
        $this->details = $details;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getActeur(): ?string
    {
        return $this->acteur;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function getDetails(): ?string
    {
        return $this->details;
    }
}
