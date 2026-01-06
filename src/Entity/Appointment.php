<?php

// src/Entity/Appointment.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use App\Repository\AppointmentRepository; // AJOUT : Import du Repository
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: AppointmentRepository::class)] // CORRECTION : Lien vers le Repository
#[ORM\Table(name: 'appointments')]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN') or (object.getUser() != null and object.getUser() == user)"),
        new GetCollection(
            uriTemplate: '/my-appointments',
            security: "is_granted('ROLE_USER')",
            provider: 'App\State\MyAppointmentsProvider'
        ),
        new Post(
            denormalizationContext: ['groups' => ['appointment:create']],
            processor: 'App\State\CreateAppointmentProcessor'
        ),
        new Patch(
            security: "is_granted('ROLE_ADMIN')",
            denormalizationContext: ['groups' => ['appointment:admin:update']]
        )
    ],
    normalizationContext: ['groups' => ['appointment:read']],
    order: ['appointmentDate' => 'ASC', 'startTime' => 'ASC']
)]
class Appointment
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    #[Groups(['appointment:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Service::class, inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?Service $service = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Groups(['appointment:read'])]
    private ?string $appointmentNumber = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?string $clientFirstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?string $clientLastName = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?string $clientEmail = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?string $clientPhone = null;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank]
    #[Assert\GreaterThanOrEqual('today')]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?\DateTimeInterface $appointmentDate = null;

    #[ORM\Column(type: 'time')]
    #[Assert\NotBlank]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?\DateTimeInterface $startTime = null;

    #[ORM\Column(type: 'time')]
    #[Groups(['appointment:read'])]
    private ?\DateTimeInterface $endTime = null;

    #[ORM\Column(length: 20)]
    #[Groups(['appointment:read', 'appointment:admin:update'])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['appointment:read'])]
    private ?string $price = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['appointment:read', 'appointment:create'])]
    private ?string $clientNotes = null;

    #[ORM\Column(type: 'datetime_immutable', options: ['default' => 'CURRENT_TIMESTAMP'])]
    #[Groups(['appointment:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->appointmentNumber = 'RDV-' . date('Ymd') . '-' . strtoupper(substr(Uuid::v4()->toRfc4122(), 0, 6));
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    public function getService(): ?Service { return $this->service; }
    public function setService(?Service $service): static 
    { 
        $this->service = $service; 
        if ($service) { 
            $this->price = $service->getPrice(); 
        } 
        return $this; 
    }
    public function getAppointmentNumber(): ?string { return $this->appointmentNumber; }
    public function getClientFirstName(): ?string { return $this->clientFirstName; }
    public function setClientFirstName(string $v): static { $this->clientFirstName = $v; return $this; }
    public function getClientLastName(): ?string { return $this->clientLastName; }
    public function setClientLastName(string $v): static { $this->clientLastName = $v; return $this; }
    public function getClientEmail(): ?string { return $this->clientEmail; }
    public function setClientEmail(string $v): static { $this->clientEmail = $v; return $this; }
    public function getClientPhone(): ?string { return $this->clientPhone; }
    public function setClientPhone(string $v): static { $this->clientPhone = $v; return $this; }
    public function getAppointmentDate(): ?\DateTimeInterface { return $this->appointmentDate; }
    public function setAppointmentDate(\DateTimeInterface $v): static { $this->appointmentDate = $v; return $this; }
    public function getStartTime(): ?\DateTimeInterface { return $this->startTime; }
    public function setStartTime(\DateTimeInterface $v): static { $this->startTime = $v; return $this; }
    public function getEndTime(): ?\DateTimeInterface { return $this->endTime; }
    public function setEndTime(\DateTimeInterface $v): static { $this->endTime = $v; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }
    public function getPrice(): ?string { return $this->price; }
    public function setPrice(string $v): static { $this->price = $v; return $this; }
    public function getClientNotes(): ?string { return $this->clientNotes; }
    public function setClientNotes(?string $v): static { $this->clientNotes = $v; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    #[Groups(['appointment:read'])]
    public function getClientFullName(): string { return $this->clientFirstName . ' ' . $this->clientLastName; }

    public function setAppointmentNumber(string $appointmentNumber): static
    {
        $this->appointmentNumber = $appointmentNumber;
        return $this;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}