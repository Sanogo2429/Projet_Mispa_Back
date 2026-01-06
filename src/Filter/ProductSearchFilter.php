<?php

// src/Filter/ProductSearchFilter.php

namespace App\Filter;


use ApiPlatform\Doctrine\Orm\Filter\AbstractFilter;

use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;

use ApiPlatform\Metadata\Operation;

use Doctrine\ORM\QueryBuilder;


final class ProductSearchFilter extends AbstractFilter

{

protected function filterProperty(

string $property,

$value,

QueryBuilder $queryBuilder,

QueryNameGeneratorInterface $queryNameGenerator,

string $resourceClass,

?Operation $operation = null,

array $context = []

): void {

if ($property !== 'search') {

return;

}


$alias = $queryBuilder->getRootAliases()[0];
$parameterName = $queryNameGenerator->generateParameterName('search');


$queryBuilder

->andWhere(sprintf(

'%s.name LIKE :%s OR %s.description LIKE :%s OR %s.shortDescription LIKE :%s',

$alias, $parameterName,

$alias, $parameterName,

$alias, $parameterName

))

->setParameter($parameterName, '%' . $value . '%');

}


public function getDescription(string $resourceClass): array

{

return [

'search' => [

'property' => null,

'type' => 'string',

'required' => false,

'description' => 'Recherche dans le nom et la description',

],

];

}
}   