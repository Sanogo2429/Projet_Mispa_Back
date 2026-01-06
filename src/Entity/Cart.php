<?php

// src/Entity/Cart.php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Repository\CartRepository; // Ajout de l'import du Repository
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: CartRepository::class)] // Correction ici : lien vers le Repository
#[ORM\Table(name: 'carts')]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/cart',
            security: "is_granted('ROLE_USER')",
            provider: 'App\State\CartProvider'
        ),
        new Delete(
            uriTemplate: '/cart',
            security: "is_granted('ROLE_USER')",
            processor: 'App\State\CartClearProcessor'
        )
    ],
    normalizationContext: ['groups' => ['cart:read']]
)]
class Cart
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', options: ['unsigned' => true])]
    #[Groups(['cart:read'])]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'cart', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\OneToMany(mappedBy: 'cart', targetEntity: CartItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['cart:read'])]
    private Collection $items;

    #[ORM\Column(type: 'datetime_immutable', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTime $updatedAt = null;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User 
    { 
        return $this->user; 
    }

    public function setUser(?User $user): static 
    { 
        $this->user = $user; 
        return $this; 
    }

    public function getItems(): Collection 
    { 
        return $this->items; 
    }

    public function addItem(CartItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCart($this);
        }
        return $this;
    }

    public function removeItem(CartItem $item): static
    {
        if ($this->items->removeElement($item)) {
            if ($item->getCart() === $this) {
                $item->setCart(null);
            }
        }
        return $this;
    }

    public function clear(): static
    {
        $this->items->clear();
        return $this;
    }

    #[Groups(['cart:read'])]
    public function getSubtotal(): string
    {
        $total = '0.00';
        foreach ($this->items as $item) {
            $total = bcadd($total, $item->getTotalPrice(), 2);
        }
        return $total;
    }

    #[Groups(['cart:read'])]
    public function getItemsCount(): int
    {
        $count = 0;
        foreach ($this->items as $item) {
            $count += $item->getQuantity();
        }
        return $count;
    }

    public function getCreatedAt(): ?\DateTimeImmutable 
    { 
        return $this->createdAt; 
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTime 
    { 
        return $this->updatedAt; 
    }

    public function setUpdatedAt(\DateTime $updatedAt): static 
    { 
        $this->updatedAt = $updatedAt; 
        return $this; 
    }
}