<?php

// src/Entity/CartItem.php

namespace App\Entity;


use ApiPlatform\Metadata\ApiResource;

use ApiPlatform\Metadata\Post;

use ApiPlatform\Metadata\Put;

use ApiPlatform\Metadata\Delete;
use Doctrine\DBAL\Types\Types;

use Doctrine\ORM\Mapping as ORM;

use Symfony\Component\Serializer\Annotation\Groups;

use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity]

#[ORM\Table(name: 'cart_items')]

#[ApiResource(

operations: [

new Post(

uriTemplate: '/cart/items',

security: "is_granted('ROLE_USER')",

denormalizationContext: ['groups' => ['cart_item:write']],

processor: 'App\State\AddToCartProcessor'

),

new Put(

uriTemplate: '/cart/items/{id}',

security: "is_granted('ROLE_USER') and object.getCart().getUser() == user",

denormalizationContext: ['groups' => ['cart_item:update']],

processor: 'App\State\UpdateCartItemProcessor'

),

new Delete(

uriTemplate: '/cart/items/{id}',

security: "is_granted('ROLE_USER') and object.getCart().getUser() == user"

)

],

normalizationContext: ['groups' => ['cart:read']]

)]

class CartItem

{

#[ORM\Id]

#[ORM\GeneratedValue]

#[ORM\Column(type: 'integer', options: ['unsigned' => true])]

#[Groups(['cart:read'])]

private ?int $id = null;


#[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'items')]

#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]

private ?Cart $cart = null;


#[ORM\ManyToOne(targetEntity: Product::class)]

#[ORM\JoinColumn(nullable: false)]

#[Groups(['cart:read', 'cart_item:write'])]

private ?Product $product = null;


#[ORM\Column(type: 'integer', options: ['unsigned' => true, 'default' => 1])]

#[Assert\Positive]

#[Groups(['cart:read', 'cart_item:write', 'cart_item:update'])]

private int $quantity = 1;


#[ORM\Column(type: 'decimal', precision: 10, scale: 2)]

#[Groups(['cart:read'])]

private ?string $unitPrice = null;


public function getId(): ?int { return $this->id; }

public function getCart(): ?Cart { return $this->cart; }

public function setCart(?Cart $cart): static { $this->cart = $cart; return $this; }

public function getProduct(): ?Product { return $this->product; }

public function setProduct(?Product $product): static

{

$this->product = $product;

if ($product) {

$this->unitPrice = $product->getPrice();

}

return $this;

}

public function getQuantity(): int { return $this->quantity; }

public function setQuantity(int $quantity): static { $this->quantity = $quantity; return $this; }

public function getUnitPrice(): ?string { return $this->unitPrice; }

public function setUnitPrice(string $unitPrice): static { $this->unitPrice = $unitPrice; return $this; }


#[Groups(['cart:read'])]

public function getTotalPrice(): string

{

return bcmul($this->unitPrice ?? '0', (string) $this->quantity, 2);

}
}