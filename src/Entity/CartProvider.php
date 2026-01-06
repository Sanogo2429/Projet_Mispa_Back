<?php

// src/State/CartProvider.php

namespace App\State;


use ApiPlatform\Metadata\Operation;

use ApiPlatform\State\ProviderInterface;

use App\Entity\Cart;

use App\Repository\CartRepository;

use Symfony\Bundle\SecurityBundle\Security;


final class CartProvider implements ProviderInterface

{ 

public function __construct(

private CartRepository $cartRepository,

private Security $security

) {}


public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?Cart

{

$user = $this->security->getUser();

if (!$user) {

return null;

}


$cart = $this->cartRepository->findOneBy(['user' => $user]);


if (!$cart) {

$cart = new Cart();

$cart->setUser($user);

$this->cartRepository->save($cart, true);

}


return $cart;

}
}