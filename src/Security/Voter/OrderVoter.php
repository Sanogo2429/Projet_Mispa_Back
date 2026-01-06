<?php

// src/Security/Voter/OrderVoter.php

namespace App\Security\Voter;


use App\Entity\Order;

use App\Entity\User;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

use Symfony\Component\Security\Core\Authorization\Voter\Voter;


class OrderVoter extends Voter

{

public const VIEW = 'ORDER_VIEW';

public const EDIT = 'ORDER_EDIT';

public const CANCEL = 'ORDER_CANCEL';


protected function supports(string $attribute, mixed $subject): bool

{

return in_array($attribute, [self::VIEW, self::EDIT, self::CANCEL])

&& $subject instanceof Order;

}


protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool

{

$user = $token->getUser();

if (!$user instanceof User) {

return false;

}


/** @var Order $order */

$order = $subject;


// Les admins peuvent tout faire

if (in_array('ROLE_ADMIN', $user->getRoles())) {

return true;

}


return match($attribute) {

self::VIEW => $this->canView($order, $user),

self::EDIT => $this->canEdit($order, $user),

self::CANCEL => $this->canCancel($order, $user),

default => false,

};

}


private function canView(Order $order, User $user): bool

{

return $order->getUser() === $user;

}


private function canEdit(Order $order, User $user): bool

{

// Seul l'admin peut modifier

return false;

}


private function canCancel(Order $order, User $user): bool

{

// Le client peut annuler uniquement si la commande est en attente

return $order->getUser() === $user

&& $order->getStatus() === Order::STATUS_PENDING;

}

}