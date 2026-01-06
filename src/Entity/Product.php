<?php

// src/Entity/Product.php

namespace App\Entity;


use ApiPlatform\Metadata\ApiResource;

use ApiPlatform\Metadata\ApiFilter;

use ApiPlatform\Metadata\Get;

use ApiPlatform\Metadata\GetCollection;

use ApiPlatform\Metadata\Post;

use ApiPlatform\Metadata\Put;

use ApiPlatform\Metadata\Delete;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;

use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;

use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;

use Doctrine\Common\Collections\ArrayCollection;

use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;

use Doctrine\ORM\Mapping as ORM;

use Symfony\Component\Serializer\Annotation\Groups;

use Symfony\Component\Validator\Constraints as Assert;
// Dans src/Entity/Product.php, ajoutez :

use App\Filter\ProductSearchFilter;


#[ApiFilter(ProductSearchFilter::class)]




#[ORM\Entity]

#[ORM\Table(name: 'products')]

#[ApiResource(

operations: [

new GetCollection(),

new Get(),

new Post(security: "is_granted('ROLE_ADMIN')"),

new Put(security: "is_granted('ROLE_ADMIN')"),

new Delete(security: "is_granted('ROLE_ADMIN')")

],

normalizationContext: ['groups' => ['product:read']],

denormalizationContext: ['groups' => ['product:write']],

paginationItemsPerPage: 12

)]

#[ApiFilter(SearchFilter::class, properties: [

'name' => 'partial',

'slug' => 'exact',

'sku' => 'exact',

'category.slug' => 'exact',

'brand.slug' => 'exact'

])]

#[ApiFilter(RangeFilter::class, properties: ['price', 'stockQuantity'])]

#[ApiFilter(BooleanFilter::class, properties: ['isActive', 'isFeatured', 'isNew'])]

#[ApiFilter(OrderFilter::class, properties: ['price', 'createdAt', 'name', 'salesCount'])]

class Product

{

#[ORM\Id]

#[ORM\GeneratedValue]

#[ORM\Column(type: 'integer', options: ['unsigned' => true])]

#[Groups(['product:read', 'cart:read', 'order:read'])]

private ?int $id = null;


#[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'products')]

#[ORM\JoinColumn(nullable: false)]

#[Groups(['product:read', 'product:write'])]

private ?Category $category = null;


#[ORM\ManyToOne(targetEntity: Brand::class)]

#[ORM\JoinColumn(onDelete: 'SET NULL')]

#[Groups(['product:read', 'product:write'])]

private ?Brand $brand = null;


#[ORM\Column(length: 255)]

#[Assert\NotBlank]

#[Groups(['product:read', 'product:write', 'cart:read', 'order:read'])]

private ?string $name = null;


#[ORM\Column(length: 280, unique: true)]

#[Assert\NotBlank]

#[Groups(['product:read', 'product:write'])]

private ?string $slug = null;


#[ORM\Column(length: 100, unique: true)]

#[Assert\NotBlank]

#[Groups(['product:read', 'product:write', 'order:read'])]

private ?string $sku = null;


#[ORM\Column(length: 500, nullable: true)]

#[Groups(['product:read', 'product:write'])]

private ?string $shortDescription = null;


#[ORM\Column(type: 'text')]

#[Assert\NotBlank]

#[Groups(['product:read', 'product:write'])]

private ?string $description = null;


#[ORM\Column(type: 'decimal', precision: 10, scale: 2)]

#[Assert\NotBlank]

#[Assert\Positive]

#[Groups(['product:read', 'product:write', 'cart:read', 'order:read'])]

private ?string $price = null;


#[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]

#[Groups(['product:read', 'product:write'])]

private ?string $compareAtPrice = null;


#[ORM\Column(type: 'integer', options: ['default' => 0])]

#[Assert\PositiveOrZero]

#[Groups(['product:read', 'product:write'])]

private int $stockQuantity = 0;


#[ORM\Column(length: 20, options: ['default' => 'in_stock'])]

#[Groups(['product:read', 'product:write'])]

private string $stockStatus = 'in_stock';


#[ORM\Column(type: 'decimal', precision: 8, scale: 3, nullable: true)]

#[Groups(['product:read', 'product:write'])]

private ?string $weight = null;


#[ORM\Column(length: 500, nullable: true)]

#[Groups(['product:read', 'product:write', 'cart:read'])]

private ?string $mainImageUrl = null;


#[ORM\Column(type: 'json', nullable: true)]

#[Groups(['product:read', 'product:write'])]

private ?array $galleryImages = null;


#[ORM\Column(type: 'boolean', options: ['default' => true])]

#[Groups(['product:read', 'product:write'])]

private bool $isActive = true;


#[ORM\Column(type: 'boolean', options: ['default' => false])]

#[Groups(['product:read', 'product:write'])]

private bool $isFeatured = false;


#[ORM\Column(type: 'boolean', options: ['default' => false])]

#[Groups(['product:read', 'product:write'])]

private bool $isNew = false;


#[ORM\Column(type: 'integer', options: ['unsigned' => true, 'default' => 0])]

#[Groups(['product:read'])]

private int $salesCount = 0;


#[ORM\Column(type: 'decimal', precision: 3, scale: 2, options: ['default' => '0.00'])]

#[Groups(['product:read'])]

private string $ratingAverage = '0.00';


#[ORM\Column(type: 'integer', options: ['unsigned' => true, 'default' => 0])]

#[Groups(['product:read'])]

private int $ratingCount = 0;


#[ORM\Column(type: 'datetime_immutable', options: ['default' => 'CURRENT_TIMESTAMP'])]

#[Groups(['product:read'])]

private ?\DateTimeImmutable $createdAt = null;


#[ORM\OneToMany(mappedBy: 'product', targetEntity: Review::class)]

private Collection $reviews;


public function __construct()

{

$this->reviews = new ArrayCollection();

$this->createdAt = new \DateTimeImmutable();

}


// Getters et Setters

public function getId(): ?int { return $this->id; }

public function getCategory(): ?Category { return $this->category; }

public function setCategory(?Category $category): static { $this->category = $category; return $this; }

public function getBrand(): ?Brand { return $this->brand; }

public function setBrand(?Brand $brand): static { $this->brand = $brand; return $this; }

public function getName(): ?string { return $this->name; }

public function setName(string $name): static { $this->name = $name; return $this; }

public function getSlug(): ?string { return $this->slug; }

public function setSlug(string $slug): static { $this->slug = $slug; return $this; }

public function getSku(): ?string { return $this->sku; }

public function setSku(string $sku): static { $this->sku = $sku; return $this; }

public function getShortDescription(): ?string { return $this->shortDescription; }

public function setShortDescription(?string $shortDescription): static { $this->shortDescription = $shortDescription; return $this; }

public function getDescription(): ?string { return $this->description; }

public function setDescription(string $description): static { $this->description = $description; return $this; }

public function getPrice(): ?string { return $this->price; }

public function setPrice(string $price): static { $this->price = $price; return $this; }

public function getCompareAtPrice(): ?string { return $this->compareAtPrice; }

public function setCompareAtPrice(?string $compareAtPrice): static { $this->compareAtPrice = $compareAtPrice; return $this; }

public function getStockQuantity(): int { return $this->stockQuantity; }

public function setStockQuantity(int $stockQuantity): static { $this->stockQuantity = $stockQuantity; return $this; }

public function getStockStatus(): string { return $this->stockStatus; }

public function setStockStatus(string $stockStatus): static { $this->stockStatus = $stockStatus; return $this; }

public function getWeight(): ?string { return $this->weight; }
public function setWeight(?string $weight): static { $this->weight = $weight; return $this; }

public function getMainImageUrl(): ?string { return $this->mainImageUrl; }

public function setMainImageUrl(?string $mainImageUrl): static { $this->mainImageUrl = $mainImageUrl; return $this; }

public function getGalleryImages(): ?array { return $this->galleryImages; }

public function setGalleryImages(?array $galleryImages): static { $this->galleryImages = $galleryImages; return $this; }

public function isActive(): bool { return $this->isActive; }

public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

public function isFeatured(): bool { return $this->isFeatured; }

public function setIsFeatured(bool $isFeatured): static { $this->isFeatured = $isFeatured; return $this; }

public function isNew(): bool { return $this->isNew; }

public function setIsNew(bool $isNew): static { $this->isNew = $isNew; return $this; }

public function getSalesCount(): int { return $this->salesCount; }

public function getRatingAverage(): string { return $this->ratingAverage; }

public function getRatingCount(): int { return $this->ratingCount; }

public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

public function getReviews(): Collection { return $this->reviews; }


#[Groups(['product:read'])]

public function isInStock(): bool { return $this->stockQuantity > 0 && $this->stockStatus === 'in_stock'; }


#[Groups(['product:read'])]

public function getDiscountPercentage(): ?int

{

if ($this->compareAtPrice && $this->compareAtPrice > $this->price) {

return (int) round((1 - $this->price / $this->compareAtPrice) * 100);

}

return null;

}

public function setSalesCount(int $salesCount): static
{
    $this->salesCount = $salesCount;

    return $this;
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

public function setCreatedAt(\DateTimeImmutable $createdAt): static
{
    $this->createdAt = $createdAt;

    return $this;
}

public function addReview(Review $review): static
{
    if (!$this->reviews->contains($review)) {
        $this->reviews->add($review);
        $review->setProduct($this);
    }

    return $this;
}

public function removeReview(Review $review): static
{
    if ($this->reviews->removeElement($review)) {
        // set the owning side to null (unless already changed)
        if ($review->getProduct() === $this) {
            $review->setProduct(null);
        }
    }

    return $this;
}

}