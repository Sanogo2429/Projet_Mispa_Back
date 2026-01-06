<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Rechercher des produits par nom ou description
     */
    public function searchByText(string $search): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.name LIKE :search OR p.description LIKE :search')
            ->setParameter('search', '%' . $search . '%')
            ->andWhere('p.isActive = true')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les produits en vedette
     */
    public function findFeatured(int $limit = 8): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isFeatured = true')
            ->andWhere('p.isActive = true')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les nouveaux produits
     */
    public function findNew(int $limit = 12): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isNew = true')
            ->andWhere('p.isActive = true')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les produits les plus vendus
     */
    public function findBestSellers(int $limit = 12): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isActive = true')
            ->orderBy('p.salesCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les produits en stock
     */
    public function findInStock(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.stockQuantity > 0')
            ->andWhere('p.stockStatus = :status')
            ->andWhere('p.isActive = true')
            ->setParameter('status', 'in_stock')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche avancée avec filtres
     */
    public function findWithFilters(
        ?string $search = null,
        ?int $categoryId = null,
        ?int $brandId = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        ?bool $inStock = null
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.isActive = true');

        if ($search) {
            $qb->andWhere('p.name LIKE :search OR p.description LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        if ($categoryId) {
            $qb->andWhere('p.category = :categoryId')
               ->setParameter('categoryId', $categoryId);
        }

        if ($brandId) {
            $qb->andWhere('p.brand = :brandId')
               ->setParameter('brandId', $brandId);
        }

        if ($minPrice) {
            $qb->andWhere('p.price >= :minPrice')
               ->setParameter('minPrice', $minPrice);
        }

        if ($maxPrice) {
            $qb->andWhere('p.price <= :maxPrice')
               ->setParameter('maxPrice', $maxPrice);
        }

        if ($inStock === true) {
            $qb->andWhere('p.stockQuantity > 0')
               ->andWhere('p.stockStatus = :status')
               ->setParameter('status', 'in_stock');
        }

        return $qb->getQuery()->getResult();
    }
}