<?php

// src/Validator/UniqueReviewValidator.php

namespace App\Validator;


use App\Repository\ReviewRepository;

use Symfony\Bundle\SecurityBundle\Security;

use Symfony\Component\Validator\Constraint;

use Symfony\Component\Validator\ConstraintValidator;


class UniqueReviewValidator extends ConstraintValidator

{

public function __construct(

private ReviewRepository $reviewRepository,

private Security $security

) {}


public function validate(mixed $value, Constraint $constraint): void

{

$user = $this->security->getUser();

if (!$user) return;


$review = $this->context->getObject();


// Vérifier si l'utilisateur a déjà laissé un avis

$existing = $this->reviewRepository->findOneBy([

'user' => $user,

'product' => $review->getProduct(),

]);


if ($existing && $existing->getId() !== $review->getId()) {

$this->context->buildViolation($constraint->message)

->addViolation();

}

}
}