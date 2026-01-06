<?php

// src/Entity/Order.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use App\Repository\OrderRepository; // Ajout indispensable
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: OrderRepository::class)] // Correction du lien Repository
#[ORM\Table(name: 'orders')]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Get(
            security: "is_granted('ROLE_ADMIN') or object.getUser() == user"
        ),
        new GetCollection(
            uriTemplate: '/my-orders',
            security: "is_granted('ROLE_USER')",
            provider: 'App\State\MyOrdersProvider'
        ),
        new Post(
            uriTemplate: '/checkout',
            security: "is_granted('ROLE_USER')",
            denormalizationContext: ['groups' => ['order:create']],
            processor: 'App\State\CheckoutProcessor'
        ),
        new Patch(
            security: "is_granted('ROLE_ADMIN')",
            denormalizationContext: ['groups' => ['order:admin:update']]
        )
    ],
    normalizationContext: ['groups' => ['order:read']],
    order: ['createdAt' => 'DESC']
)]
class Order
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    #[Groups(['order:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['order:read'])]
    private ?User $user = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Groups(['order:read'])]
    private ?string $orderNumber = null;

    #[ORM\Column(length: 20)]
    #[Groups(['order:read', 'order:admin:update'])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(length: 20)]
    #[Groups(['order:read', 'order:admin:update'])]
    private string $paymentStatus = 'pending';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['order:read'])]
    private ?string $subtotal = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['order:read'])]
    private ?string $taxAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['order:read'])]
    private ?string $shippingAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['order:read'])]
    private ?string $total = null;

    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist', 'remove'])]
    #[Groups(['order:read'])]
    private Collection $items;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(groups: ['order:create'])]
    #[Groups(['order:read', 'order:create'])]
    private ?string $shippingFirstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(groups: ['order:create'])]
    #[Groups(['order:read', 'order:create'])]
    private ?string $shippingLastName = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(groups: ['order:create'])]
    #[Groups(['order:read', 'order:create'])]
    private ?string $shippingStreet = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(groups: ['order:create'])]
    #[Groups(['order:read', 'order:create'])]
    private ?string $shippingCity = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(groups: ['order:create'])]
    #[Groups(['order:read', 'order:create'])]
    private ?string $shippingPostalCode = null;

    #[ORM\Column(length: 100)]
    #[Groups(['order:read', 'order:create'])]
    private string $shippingCountry = 'France';

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(groups: ['order:create'])]
    #[Groups(['order:read', 'order:create'])]
    private ?string $shippingPhone = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['order:read', 'order:create'])]
    private ?string $customerNotes = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['order:read', 'order:admin:update'])]
    private ?string $trackingNumber = null;

    #[ORM\Column(type: 'datetime_immutable', options: ['default' => 'CURRENT_TIMESTAMP'])]
    #[Groups(['order:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(Uuid::v4()->toRfc4122(), 0, 8));
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    public function getOrderNumber(): ?string { return $this->orderNumber; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function setPaymentStatus(string $paymentStatus): static { $this->paymentStatus = $paymentStatus; return $this; }
    public function getSubtotal(): ?string { return $this->subtotal; }
    public function setSubtotal(string $subtotal): static { $this->subtotal = $subtotal; return $this; }
    public function getTaxAmount(): ?string { return $this->taxAmount; }
    public function setTaxAmount(string $taxAmount): static { $this->taxAmount = $taxAmount; return $this; }
    public function getShippingAmount(): ?string { return $this->shippingAmount; }
    public function setShippingAmount(string $shippingAmount): static { $this->shippingAmount = $shippingAmount; return $this; }
    public function getTotal(): ?string { return $this->total; }
    public function setTotal(string $total): static { $this->total = $total; return $this; }
    public function getItems(): Collection { return $this->items; }

    public function addItem(OrderItem $item): static 
    { 
        if (!$this->items->contains($item)) { 
            $this->items->add($item); 
            $item->setOrder($this); 
        } 
        return $this; 
    }

    public function removeItem(OrderItem $item): static
    {
        if ($this->items->removeElement($item)) {
            if ($item->getOrder() === $this) {
                $item->setOrder(null);
            }
        }
        return $this;
    }

    public function getShippingFirstName(): ?string { return $this->shippingFirstName; }
    public function setShippingFirstName(string $v): static { $this->shippingFirstName = $v; return $this; }
    public function getShippingLastName(): ?string { return $this->shippingLastName; }
    public function setShippingLastName(string $v): static { $this->shippingLastName = $v; return $this; }
    public function getShippingStreet(): ?string { return $this->shippingStreet; }
    public function setShippingStreet(string $v): static { $this->shippingStreet = $v; return $this; }
    public function getShippingCity(): ?string { return $this->shippingCity; }
    public function setShippingCity(string $v): static { $this->shippingCity = $v; return $this; }
    public function getShippingPostalCode(): ?string { return $this->shippingPostalCode; }
    public function setShippingPostalCode(string $v): static { $this->shippingPostalCode = $v; return $this; }
    public function getShippingCountry(): string { return $this->shippingCountry; }
    public function setShippingCountry(string $v): static { $this->shippingCountry = $v; return $this; }
    public function getShippingPhone(): ?string { return $this->shippingPhone; }
    public function setShippingPhone(string $v): static { $this->shippingPhone = $v; return $this; }
    public function getCustomerNotes(): ?string { return $this->customerNotes; }
    public function setCustomerNotes(?string $v): static { $this->customerNotes = $v; return $this; }
    public function getTrackingNumber(): ?string { return $this->trackingNumber; }
    public function setTrackingNumber(?string $v): static { $this->trackingNumber = $v; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    #[Groups(['order:read'])]
    public function getItemsCount(): int
    {
        $count = 0;
        foreach ($this->items as $item) { $count += $item->getQuantity(); }
        return $count;
    }

    public function setOrderNumber(string $orderNumber): static
    {
        $this->orderNumber = $orderNumber;
        return $this;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}