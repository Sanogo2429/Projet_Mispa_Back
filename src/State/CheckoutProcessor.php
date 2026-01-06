<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\CartRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class CheckoutProcessor implements ProcessorInterface
{
    public function __construct(
        private CartRepository $cartRepository,
        private EntityManagerInterface $entityManager,
        private Security $security
    ) {}

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = []
    ): Order {
        $user = $this->security->getUser();
        $cart = $this->cartRepository->findOneBy(['user' => $user]);

        if (!$cart || $cart->getItems()->isEmpty()) {
            throw new BadRequestHttpException('Le panier est vide');
        }

        $subtotal = '0.00';

        foreach ($cart->getItems() as $cartItem) {
            $product = $cartItem->getProduct();

            if ($product->getStockQuantity() < $cartItem->getQuantity()) {
                throw new BadRequestHttpException(
                    sprintf('Stock insuffisant pour %s', $product->getName())
                );
            }

            $orderItem = new OrderItem();
            $orderItem->setProduct($product);
            $orderItem->setProductName($product->getName());
            $orderItem->setProductSku($product->getSku());
            $orderItem->setProductImageUrl($product->getMainImageUrl());
            $orderItem->setQuantity($cartItem->getQuantity());
            $orderItem->setUnitPrice($product->getPrice());
            $orderItem->setTotalPrice($cartItem->getTotalPrice());

            $data->addItem($orderItem);

            $subtotal = bcadd($subtotal, $cartItem->getTotalPrice(), 2);

            $product->setStockQuantity(
                $product->getStockQuantity() - $cartItem->getQuantity()
            );
        }

        $taxAmount = bcmul($subtotal, '0.20', 2);
        $shippingAmount = bccomp($subtotal, '50', 2) >= 0 ? '0.00' : '4.90';
        $total = bcadd(bcadd($subtotal, $taxAmount, 2), $shippingAmount, 2);

        $data->setUser($user);
        $data->setSubtotal($subtotal);
        $data->setTaxAmount($taxAmount);
        $data->setShippingAmount($shippingAmount);
        $data->setTotal($total);
        $data->setStatus(Order::STATUS_CONFIRMED);

        $cart->clear();

        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
