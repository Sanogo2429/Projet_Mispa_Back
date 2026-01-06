<?php

// src/Entity/Review.php

namespace App\Entity;


use ApiPlatform\Metadata\ApiResource;

use ApiPlatform\Metadata\ApiFilter;

use ApiPlatform\Metadata\Get;

use ApiPlatform\Metadata\GetCollection;

use ApiPlatform\Metadata\Post;

use ApiPlatform\Metadata\Patch;

use ApiPlatform\Metadata\Delete;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;

use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use Doctrine\DBAL\Types\Types;

use Doctrine\ORM\Mapping as ORM;

use Symfony\Component\Serializer\Annotation\Groups;

use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity]

#[ORM\Table(name: 'reviews')]

#[ApiResource(

operations: [

new GetCollection(),

new Get(),

new Post(

security: "is_granted('ROLE_USER')",

denormalizationContext: ['groups' => ['review:create']],

processor: 'App\State\CreateReviewProcessor'

),

new Patch(

security: "is_granted('ROLE_ADMIN')",

denormalizationContext: ['groups' => ['review:admin:update']]

),

new Delete(

security: "is_granted('ROLE_ADMIN') or object.getUser() == user"

)

],

normalizationContext: ['groups' => ['review:read']],

order: ['createdAt' => 'DESC']

)]

#[ApiFilter(SearchFilter::class, properties: ['product.id' => 'exact', 'service.id' => 'exact', 'status' => 'exact'])]

#[ApiFilter(RangeFilter::class, properties: ['rating'])]

class Review

{

public const STATUS_PENDING = 'pending';

public const STATUS_APPROVED = 'approved';

public const STATUS_REJECTED = 'rejected';


#[ORM\Id]

#[ORM\GeneratedValue]

#[ORM\Column(type: 'integer', options: ['unsigned' => true])]

#[Groups(['review:read'])]

private ?int $id = null;


#[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reviews')]

#[ORM\JoinColumn(nullable: false)]

#[Groups(['review:read'])]

private ?User $user = null;


#[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'reviews')]

#[ORM\JoinColumn(onDelete: 'CASCADE')]
#[Groups(['review:read', 'review:create'])]

private ?Product $product = null;


#[ORM\ManyToOne(targetEntity: Service::class)]

#[ORM\JoinColumn(onDelete: 'CASCADE')]

#[Groups(['review:read', 'review:create'])]

private ?Service $service = null;


#[ORM\Column(type: 'smallint', options: ['unsigned' => true])]

#[Assert\NotBlank]

#[Assert\Range(min: 1, max: 5)]

#[Groups(['review:read', 'review:create'])]

private ?int $rating = null;


#[ORM\Column(length: 255, nullable: true)]

#[Groups(['review:read', 'review:create'])]

private ?string $title = null;


#[ORM\Column(type: 'text')]

#[Assert\NotBlank]

#[Assert\Length(min: 10, max: 5000)]

#[Groups(['review:read', 'review:create'])]

private ?string $content = null;


#[ORM\Column(type: 'text', nullable: true)]

#[Groups(['review:read', 'review:create'])]

private ?string $pros = null;


#[ORM\Column(type: 'text', nullable: true)]

#[Groups(['review:read', 'review:create'])]

private ?string $cons = null;


#[ORM\Column(type: 'boolean', nullable: true)]

#[Groups(['review:read', 'review:create'])]

private ?bool $wouldRecommend = null;


#[ORM\Column(length: 20)]

#[Groups(['review:read', 'review:admin:update'])]

private string $status = self::STATUS_PENDING;


#[ORM\Column(type: 'integer', options: ['unsigned' => true, 'default' => 0])]

#[Groups(['review:read'])]

private int $helpfulCount = 0;


#[ORM\Column(type: 'boolean', options: ['default' => false])]

#[Groups(['review:read'])]

private bool $verifiedPurchase = false;


#[ORM\Column(type: 'text', nullable: true)]

#[Groups(['review:read'])]

private ?string $sellerResponse = null;


#[ORM\Column(type: 'datetime_immutable', options: ['default' => 'CURRENT_TIMESTAMP'])]

#[Groups(['review:read'])]

private ?\DateTimeImmutable $createdAt = null;


public function __construct() { $this->createdAt = new \DateTimeImmutable(); }


// Getters et Setters

public function getId(): ?int { return $this->id; }

public function getUser(): ?User { return $this->user; }

public function setUser(?User $user): static { $this->user = $user; return $this; }

public function getProduct(): ?Product { return $this->product; }

public function setProduct(?Product $product): static { $this->product = $product; return $this; }

public function getService(): ?Service { return $this->service; }

public function setService(?Service $service): static { $this->service = $service; return $this; }

public function getRating(): ?int { return $this->rating; }

public function setRating(int $rating): static { $this->rating = $rating; return $this; }

public function getTitle(): ?string { return $this->title; }

public function setTitle(?string $v): static { $this->title = $v; return $this; }

public function getContent(): ?string { return $this->content; }

public function setContent(string $v): static { $this->content = $v; return $this; }

public function getPros(): ?string { return $this->pros; }

public function setPros(?string $v): static { $this->pros = $v; return $this; }

public function getCons(): ?string { return $this->cons; }

public function setCons(?string $v): static { $this->cons = $v; return $this; }

public function getWouldRecommend(): ?bool { return $this->wouldRecommend; }

public function setWouldRecommend(?bool $v): static { $this->wouldRecommend = $v; return $this; }

public function getStatus(): string { return $this->status; }

public function setStatus(string $v): static { $this->status = $v; return $this; }

public function getHelpfulCount(): int { return $this->helpfulCount; }

public function isVerifiedPurchase(): bool { return $this->verifiedPurchase; }

public function setVerifiedPurchase(bool $v): static { $this->verifiedPurchase = $v; return $this; }

public function getSellerResponse(): ?string { return $this->sellerResponse; }

public function setSellerResponse(?string $v): static { $this->sellerResponse = $v; return $this; }

public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }


#[Groups(['review:read'])]

public function getAuthorName(): string

{

return $this->user ? $this->user->getFirstName() . ' ' . substr($this->user->getLastName(), 0, 1) . '.' : 'Anonyme';

}

public function isWouldRecommend(): ?bool
{
    return $this->wouldRecommend;
}

public function setHelpfulCount(int $helpfulCount): static
{
    $this->helpfulCount = $helpfulCount;

    return $this;
}

public function setCreatedAt(\DateTimeImmutable $createdAt): static
{
    $this->createdAt = $createdAt;

    return $this;
}

}