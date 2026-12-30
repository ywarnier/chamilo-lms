<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Entity;

use Chamilo\CoreBundle\Repository\SisPersonRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'sis_person')]
#[ORM\UniqueConstraint(name: 'uniq_sis_person_user', columns: ['user_id'])]
#[ORM\Entity(repositoryClass: SisPersonRepository::class)]
class SisPerson
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'is_student', type: 'boolean')]
    private bool $student = false;

    #[ORM\Column(name: 'is_staff', type: 'boolean')]
    private bool $staff = false;

    #[ORM\Column(name: 'is_guardian', type: 'boolean')]
    private bool $guardian = false;

    #[ORM\Column(name: 'student_number', type: 'string', length: 64, nullable: true)]
    private ?string $studentNumber = null;

    #[ORM\Column(name: 'staff_number', type: 'string', length: 64, nullable: true)]
    private ?string $staffNumber = null;

    #[ORM\Column(name: 'job_title', type: 'string', length: 255, nullable: true)]
    private ?string $jobTitle = null;

    #[ORM\Column(name: 'contract_type', type: 'string', length: 64, nullable: true)]
    private ?string $contractType = null;

    #[ORM\Column(name: 'national_register_number', type: 'string', length: 11, nullable: true)]
    private ?string $nationalRegisterNumber = null;

    #[ORM\Column(name: 'cfwb_id', type: 'string', length: 64, nullable: true)]
    private ?string $cfwbId = null;

    #[ORM\ManyToOne(targetEntity: SisOrganisation::class)]
    #[ORM\JoinColumn(name: 'organisation_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?SisOrganisation $organisation = null;

    #[ORM\Column(name: 'enrolled_at', type: 'date', nullable: true)]
    private ?DateTime $enrolledAt = null;

    #[ORM\Column(name: 'left_at', type: 'date', nullable: true)]
    private ?DateTime $leftAt = null;

    #[ORM\Column(name: 'pupil_status', type: 'string', length: 16, nullable: true)]
    private ?string $pupilStatus = null;

    #[ORM\Column(name: 'education_level', type: 'string', length: 32, nullable: true)]
    private ?string $educationLevel = null;

    #[ORM\Column(name: 'implantation', type: 'string', length: 255, nullable: true)]
    private ?string $implantation = null;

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

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function isStudent(): bool
    {
        return $this->student;
    }

    public function setStudent(bool $student): self
    {
        $this->student = $student;

        return $this;
    }

    public function isStaff(): bool
    {
        return $this->staff;
    }

    public function setStaff(bool $staff): self
    {
        $this->staff = $staff;

        return $this;
    }

    public function isGuardian(): bool
    {
        return $this->guardian;
    }

    public function setGuardian(bool $guardian): self
    {
        $this->guardian = $guardian;

        return $this;
    }

    public function getStudentNumber(): ?string
    {
        return $this->studentNumber;
    }

    public function setStudentNumber(?string $studentNumber): self
    {
        $this->studentNumber = $studentNumber;

        return $this;
    }

    public function getStaffNumber(): ?string
    {
        return $this->staffNumber;
    }

    public function setStaffNumber(?string $staffNumber): self
    {
        $this->staffNumber = $staffNumber;

        return $this;
    }

    public function getJobTitle(): ?string
    {
        return $this->jobTitle;
    }

    public function setJobTitle(?string $jobTitle): self
    {
        $this->jobTitle = $jobTitle;

        return $this;
    }

    public function getContractType(): ?string
    {
        return $this->contractType;
    }

    public function setContractType(?string $contractType): self
    {
        $this->contractType = $contractType;

        return $this;
    }

    public function getNationalRegisterNumber(): ?string
    {
        return $this->nationalRegisterNumber;
    }

    public function setNationalRegisterNumber(?string $nationalRegisterNumber): self
    {
        $this->nationalRegisterNumber = $nationalRegisterNumber;

        return $this;
    }

    public function getCfwbId(): ?string
    {
        return $this->cfwbId;
    }

    public function setCfwbId(?string $cfwbId): self
    {
        $this->cfwbId = $cfwbId;

        return $this;
    }

    public function getOrganisation(): ?SisOrganisation
    {
        return $this->organisation;
    }

    public function setOrganisation(?SisOrganisation $organisation): self
    {
        $this->organisation = $organisation;

        return $this;
    }

    public function getEnrolledAt(): ?DateTime
    {
        return $this->enrolledAt;
    }

    public function setEnrolledAt(?DateTime $enrolledAt): self
    {
        $this->enrolledAt = $enrolledAt;

        return $this;
    }

    public function getLeftAt(): ?DateTime
    {
        return $this->leftAt;
    }

    public function setLeftAt(?DateTime $leftAt): self
    {
        $this->leftAt = $leftAt;

        return $this;
    }

    public function getPupilStatus(): ?string
    {
        return $this->pupilStatus;
    }

    public function setPupilStatus(?string $pupilStatus): self
    {
        $this->pupilStatus = $pupilStatus;

        return $this;
    }

    public function getEducationLevel(): ?string
    {
        return $this->educationLevel;
    }

    public function setEducationLevel(?string $educationLevel): self
    {
        $this->educationLevel = $educationLevel;

        return $this;
    }

    public function getImplantation(): ?string
    {
        return $this->implantation;
    }

    public function setImplantation(?string $implantation): self
    {
        $this->implantation = $implantation;

        return $this;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTime $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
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
