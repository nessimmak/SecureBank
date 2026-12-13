<?php

namespace App\Entity;

use App\Repository\CompteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CompteRepository::class)]
class Compte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;


    #[ORM\Column(length: 20, unique: true)]
    private ?string $rib = null;

    #[ORM\Column(length: 20)]
    private ?string $type = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 3)]
    private ?string $solde = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateCreation = null;

    #[ORM\Column(length: 20)]
    private ?string $statut = null;

    #[ORM\ManyToOne(inversedBy: 'comptes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $client = null;

    /**
     * @var Collection<int, Transaction>
     */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'compteSource')]
    private Collection $transactionsEmises;

    /**
     * @var Collection<int, Transaction>
     */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'compteDestination')]
    private Collection $transactionsRecues;

    public function __construct()
    {
        $this->transactionsEmises = new ArrayCollection();
        $this->transactionsRecues = new ArrayCollection();
        $this->dateCreation = new \DateTimeImmutable();
        $this->statut = 'actif';
        $this->solde = '0.000';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRib(): ?string
    {
        return $this->rib;
    }

    public function setRib(string $rib): static
    {
        $this->rib = $rib;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getSolde(): ?string
    {
        return $this->solde;
    }

    public function setSolde(string $solde): static
    {
        $this->solde = $solde;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getClient(): ?User
    {
        return $this->client;
    }

    public function setClient(?User $client): static
    {
        $this->client = $client;

        return $this;
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function getTransactionsEmises(): Collection
    {
        return $this->transactionsEmises;
    }

    public function addTransactionsEmise(Transaction $transactionsEmise): static
    {
        if (!$this->transactionsEmises->contains($transactionsEmise)) {
            $this->transactionsEmises->add($transactionsEmise);
            $transactionsEmise->setCompteSource($this);
        }

        return $this;
    }

    public function removeTransactionsEmise(Transaction $transactionsEmise): static
    {
        if ($this->transactionsEmises->removeElement($transactionsEmise)) {
            // set the owning side to null (unless already changed)
            if ($transactionsEmise->getCompteSource() === $this) {
                $transactionsEmise->setCompteSource(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function getTransactionsRecues(): Collection
    {
        return $this->transactionsRecues;
    }

    public function addTransactionsRecue(Transaction $transactionsRecue): static
    {
        if (!$this->transactionsRecues->contains($transactionsRecue)) {
            $this->transactionsRecues->add($transactionsRecue);
            $transactionsRecue->setCompteDestination($this);
        }

        return $this;
    }

    public function removeTransactionsRecue(Transaction $transactionsRecue): static
    {
        if ($this->transactionsRecues->removeElement($transactionsRecue)) {
            // set the owning side to null (unless already changed)
            if ($transactionsRecue->getCompteDestination() === $this) {
                $transactionsRecue->setCompteDestination(null);
            }
        }

        return $this;
    }
}
