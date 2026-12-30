<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Entity;

use Chamilo\CoreBundle\Repository\SisGuardianRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'sis_guardian')]
#[ORM\UniqueConstraint(name: 'uniq_sis_guardian_pair', columns: ['guardian_user_id', 'student_user_id'])]
#[ORM\Entity(repositoryClass: SisGuardianRepository::class)]
class SisGuardian
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'guardian_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $guardian;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'student_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $student;

    #[ORM\Column(name: 'relationship_type', type: 'string', length: 64)]
    private string $relationshipType = 'parent';

    #[ORM\Column(name: 'is_payer', type: 'boolean')]
    private bool $payer = false;

    #[ORM\Column(name: 'payer_share', type: 'float', nullable: true)]
    private ?float $payerShare = null;

    #[ORM\Column(name: 'created_at', type: 'datetime')]
    private DateTime $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime')]
    private DateTime $updatedAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'updated_by', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $updatedBy = null;

    public function __construct()
    {
        $now = new DateTime();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGuardian(): User
    {
        return $this->guardian;
    }

    public function setGuardian(User $guardian): self
    {
        $this->guardian = $guardian;

        return $this;
    }

    public function getStudent(): User
    {
        return $this->student;
    }

    public function setStudent(User $student): self
    {
        $this->student = $student;

        return $this;
    }

    public function getRelationshipType(): string
    {
        return $this->relationshipType;
    }

    public function setRelationshipType(string $relationshipType): self
    {
        $this->relationshipType = $relationshipType;

        return $this;
    }

    public function isPayer(): bool
    {
        return $this->payer;
    }

    public function setPayer(bool $payer): self
    {
        $this->payer = $payer;

        return $this;
    }

    public function getPayerShare(): ?float
    {
        return $this->payerShare;
    }

    public function setPayerShare(?float $payerShare): self
    {
        $this->payerShare = $payerShare;

        return $this;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTime $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?User $updatedBy): self
    {
        $this->updatedBy = $updatedBy;

        return $this;
    }

    public function touch(?User $actor): void
    {
        $this->updatedAt = new DateTime();
        $this->updatedBy = $actor;
        if (null === $this->createdBy) {
            $this->createdBy = $actor;
        }
    }
}
