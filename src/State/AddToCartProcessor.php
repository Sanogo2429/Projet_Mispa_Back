<?php

// src/State/AddToCartProcessor.php

namespace App\State;


use ApiPlatform\Metadata\Operation;

use ApiPlatform\State\ProcessorInterface;

use App\Entity\Cart;

use App\Entity\CartItem;

use App\Repository\CartRepository;

use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bundle\SecurityBundle\Security;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;


final class AddToCartProcessor implements ProcessorInterface

{

public function __construct(

private CartRepository $cartRepository,

private EntityManagerInterface $entityManager,

private Security $security

) {}


public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CartItem

{

$user = $this->security->getUser();


// Récupérer ou créer le panier

$cart = $this->cartRepository->findOneBy(['user' => $user]);

if (!$cart) {

$cart = new Cart();

$cart->setUser($user);

}


// Vérifier si le produit est déjà dans le panier

$existingItem = null;

foreach ($cart->getItems() as $item) {

if ($item->getProduct()->getId() === $data->getProduct()->getId()) {

$existingItem = $item;

break;

}

}


if ($existingItem) {

// Mettre à jour la quantité

$existingItem->setQuantity($existingItem->getQuantity() + $data->getQuantity());

$this->entityManager->flush();

return $existingItem;

}


// Vérifier le stock

$product = $data->getProduct();

if ($product->getStockQuantity() < $data->getQuantity()) {

throw new BadRequestHttpException('Stock insuffisant');

}


// Ajouter le nouvel item

$data->setCart($cart);

$data->setUnitPrice($product->getPrice());

$cart->addItem($data);

$cart->setUpdatedAt(new \DateTime());


$this->entityManager->persist($cart);

$this->entityManager->flush();


return $data;

}

}