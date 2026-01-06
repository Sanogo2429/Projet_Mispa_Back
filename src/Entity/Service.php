<?php

// src/Entity/Service.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use App\Repository\ServiceRepository; // Ajout indispensable
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ServiceRepository::class)] // Correction ici
#[ORM\Table(name: 'services')]
#[ApiResource(
    normalizationContext: ['groups' => ['service:read']],
    denormalizationContext: ['groups' => ['service:write']]
)]
#[ApiFilter(BooleanFilter::class, properties: ['isActive', 'isFeatured'])]
#[ApiFilter(SearchFilter::class, properties: ['name' => 'partial', 'category' => 'exact'])]
class Service
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    #[Groups(['service:read', 'appointment:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['service:read', 'service:write', 'appointment:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['service:read', 'service:write'])]
    private ?string $slug = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['service:read', 'service:write'])]
    private ?string $shortDescription = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Groups(['service:read', 'service:write'])]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[Groups(['service:read', 'service:write', 'appointment:read'])]
    private ?string $price = null;

    #[ORM\Column(type: 'integer', options: ['unsigned' => true, 'default' => 60])]
    #[Assert\Positive]
    #[Groups(['service:read', 'service:write'])]
    private int $durationMinutes = 60;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['service:read', 'service:write'])]
    private ?string $imageUrl = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['service:read', 'service:write'])]
    private ?string $category = null;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    #[Groups(['service:read', 'service:write'])]
    private bool $isActive = true;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups(['service:read', 'service:write'])]
    private bool $isFeatured = false;

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2, options: ['default' => '0.00'])]
    #[Groups(['service:read'])]
    private string $ratingAverage = '0.00';

    #[ORM\Column(type: 'integer', options: ['unsigned' => true, 'default' => 0])]
    #[Groups(['service:read'])]
    private int $ratingCount = 0;

    #[ORM\OneToMany(mappedBy: 'service', targetEntity: Appointment::class)]
    private Collection $appointments;

    public function __construct() 
    { 
        $this->appointments = new ArrayCollection(); 
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $slug): static { $this->slug = $slug; return $this; }
    public function getShortDescription(): ?string { return $this->shortDescription; }
    public function setShortDescription(?string $v): static { $this->shortDescription = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getPrice(): ?string { return $this->price; }
    public function setPrice(string $price): static { $this->price = $price; return $this; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function setDurationMinutes(int $v): static { $this->durationMinutes = $v; return $this; }
    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function setImageUrl(?string $v): static { $this->imageUrl = $v; return $this; }
    public function getCategory(): ?string { return $this->category; }
    public function setCategory(?string $v): static { $this->category = $v; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }
    public function isFeatured(): bool { return $this->isFeatured; }
    public function setIsFeatured(bool $v): static { $this->isFeatured = $v; return $this; }
    public function getRatingAverage(): string { return $this->ratingAverage; }
    public function getRatingCount(): int { return $this->ratingCount; }
    public function getAppointments(): Collection { return $this->appointments; }

    #[Groups(['service:read'])]
    public function getFormattedDuration(): string
    {
        $hours = intdiv($this->durationMinutes, 60);
        $mins = $this->durationMinutes % 60;
        if ($hours > 0 && $mins > 0) return sprintf('%dh%02d', $hours, $mins);
        if ($hours > 0) return sprintf('%dh', $hours);
        return sprintf('%d min', $mins);
    }

    public function setRatingAverage(string $ratingAverage): static
    {
        $this->ratingAverage = $ratingAverage;
        return $this;
    }

    public function setRatingCount(int $ratingCount): static
    {
        $this->ratingCount = $ratingCount;
        return $this;
    }

    public function addAppointment(Appointment $appointment): static
    {
        if (!$this->appointments->contains($appointment)) {
            $this->appointments->add($appointment);
            $appointment->setService($this);
        }
        return $this;
    }

    public function removeAppointment(Appointment $appointment): static
    {
        if ($this->appointments->removeElement($appointment)) {
            if ($appointment->getService() === $this) {
                $appointment->setService(null);
            }
        }
        return $this;
    }
}